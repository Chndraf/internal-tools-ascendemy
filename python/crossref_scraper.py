"""Crossref scraper non-interaktif untuk integrasi aplikasi.

Menerima payload JSON dari stdin atau argumen --input dan menulis satu respons JSON
ke stdout. Log operasional ditulis ke stderr agar stdout selalu valid JSON.
"""

from __future__ import annotations

import argparse
import html
import json
import random
import re
import sys
import time
import urllib.parse
from datetime import date, datetime
from typing import Any

import requests
from bs4 import BeautifulSoup
from requests.adapters import HTTPAdapter
from urllib3.util.retry import Retry

try:
    import fitz
except ImportError:  # PyMuPDF bersifat opsional saat mode PDF tidak dipakai.
    fitz = None

CROSSREF_URL = "https://api.crossref.org/works"
UNPAYWALL_URL = "https://api.unpaywall.org/v2/{doi}"
MAX_TARGET_ARTICLES = 20
MAX_PDF_BYTES = 40 * 1024 * 1024
EMAIL_REGEX = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}")

HEADERS = {
    "User-Agent": "ASCENDEMY-Academic-Scraper/1.0 (mailto:admin@example.com)",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    "Accept-Language": "en-US,en;q=0.9,id;q=0.8",
}

BLOCKED_EMAIL_PREFIXES = (
    "admin@", "archive@", "contact@", "customer@", "editor@", "help@", "info@",
    "journal@", "journals@", "library@", "mail@", "marketing@", "no-reply@",
    "noreply@", "orders@", "postmaster@", "privacy@", "publication@", "publications@",
    "publishing@", "repository@", "sales@", "service@", "submission@", "support@", "webmaster@",
)
BLOCKED_EMAIL_DOMAINS = (
    "aacrjournals.org", "cambridge.org", "elsevier.com", "example.com", "intechopen.com",
    "nature.com", "oup.com", "sciencedirect.com", "springer.com", "test.com", "wiley.com",
)

COUNTRY_KEYWORDS = (
    ("united arab emirates", "United Arab Emirates"), ("united kingdom", "United Kingdom"),
    ("united states", "United States"), ("south africa", "South Africa"),
    ("south korea", "South Korea"), ("new zealand", "New Zealand"),
    ("saudi arabia", "Saudi Arabia"), ("hong kong", "Hong Kong"),
    ("indonesia", "Indonesia"), ("jakarta", "Indonesia"), ("bandung", "Indonesia"),
    ("surabaya", "Indonesia"), ("yogyakarta", "Indonesia"), ("singapore", "Singapore"),
    ("malaysia", "Malaysia"), ("thailand", "Thailand"), ("philippines", "Philippines"),
    ("vietnam", "Vietnam"), ("china", "China"), ("beijing", "China"), ("shanghai", "China"),
    ("taiwan", "Taiwan"), ("japan", "Japan"), ("tokyo", "Japan"), ("seoul", "South Korea"),
    ("india", "India"), ("germany", "Germany"), ("france", "France"), ("italy", "Italy"),
    ("spain", "Spain"), ("portugal", "Portugal"), ("netherlands", "Netherlands"),
    ("belgium", "Belgium"), ("switzerland", "Switzerland"), ("austria", "Austria"),
    ("sweden", "Sweden"), ("denmark", "Denmark"), ("norway", "Norway"),
    ("finland", "Finland"), ("ireland", "Ireland"), ("poland", "Poland"), ("turkey", "Turkey"),
    ("canada", "Canada"), ("australia", "Australia"), ("brazil", "Brazil"), ("mexico", "Mexico"),
    ("argentina", "Argentina"),
)
COUNTRY_BY_EMAIL_SUFFIX = {
    ".ac.id": "Indonesia", ".co.id": "Indonesia", ".go.id": "Indonesia", ".id": "Indonesia",
    ".ac.uk": "United Kingdom", ".uk": "United Kingdom", ".edu.au": "Australia", ".au": "Australia",
    ".ac.jp": "Japan", ".jp": "Japan", ".ac.kr": "South Korea", ".kr": "South Korea",
    ".edu.cn": "China", ".cn": "China", ".ca": "Canada", ".de": "Germany", ".fr": "France",
    ".it": "Italy", ".es": "Spain", ".nl": "Netherlands", ".be": "Belgium", ".br": "Brazil",
    ".edu": "United States", ".gov": "United States", ".us": "United States",
}


class InputError(ValueError):
    """Payload tidak valid dan aman untuk ditampilkan kepada pengguna."""


def log(message: str) -> None:
    print(message, file=sys.stderr, flush=True)


def unique_in_order(values: list[str]) -> list[str]:
    seen: set[str] = set()
    return [value for value in values if value and not (value in seen or seen.add(value))]


def parse_date(value: Any, field: str) -> date | None:
    if value in (None, ""):
        return None
    if not isinstance(value, str):
        raise InputError(f"{field} harus menggunakan format YYYY-MM-DD.")
    try:
        return datetime.strptime(value, "%Y-%m-%d").date()
    except ValueError as error:
        raise InputError(f"{field} tidak valid. Gunakan format YYYY-MM-DD.") from error


def validate_payload(payload: Any) -> dict[str, Any]:
    if not isinstance(payload, dict):
        raise InputError("Payload harus berupa objek JSON.")

    keyword = str(payload.get("keyword", "")).strip()
    if not keyword:
        raise InputError("keyword wajib diisi.")
    if len(keyword) > 200:
        raise InputError("keyword maksimal 200 karakter.")

    try:
        target = int(payload.get("target_articles", 5))
    except (TypeError, ValueError) as error:
        raise InputError("target_articles harus berupa angka.") from error
    if not 1 <= target <= MAX_TARGET_ARTICLES:
        raise InputError(f"target_articles harus antara 1 dan {MAX_TARGET_ARTICLES}.")

    start_date = parse_date(payload.get("start_date"), "start_date")
    end_date = parse_date(payload.get("end_date"), "end_date")
    if start_date and end_date and start_date > end_date:
        raise InputError("start_date tidak boleh melebihi end_date.")

    unpaywall_email = str(payload.get("unpaywall_email", "")).strip()
    if unpaywall_email and not EMAIL_REGEX.fullmatch(unpaywall_email):
        raise InputError("unpaywall_email tidak valid.")

    return {
        "keyword": keyword,
        "target_articles": target,
        "start_date": start_date,
        "end_date": end_date,
        "include_without_email": bool(payload.get("include_without_email", False)),
        "unpaywall_email": unpaywall_email,
        "scan_pdf": bool(payload.get("scan_pdf", True)),
    }


def create_session() -> requests.Session:
    retry = Retry(total=3, connect=3, read=3, backoff_factor=1.25,
                  status_forcelist=(429, 500, 502, 503, 504), allowed_methods=("GET",))
    session = requests.Session()
    session.mount("https://", HTTPAdapter(max_retries=retry))
    return session


def clean_emails(raw_values: list[str]) -> list[str]:
    emails: list[str] = []
    for raw_value in raw_values:
        text = html.unescape(urllib.parse.unquote(str(raw_value)))
        text = re.sub(r"\s*(?:\[at\]|\(at\)|\{at\})\s*", "@", text, flags=re.I)
        text = re.sub(r"\s*(?:\[dot\]|\(dot\)|\{dot\})\s*", ".", text, flags=re.I)
        for match in EMAIL_REGEX.findall(text):
            email = match.strip(" \t\r\n.,;:()[]{}<>\"'").lower()
            local_part, domain = email.rsplit("@", 1)
            if (email.startswith(BLOCKED_EMAIL_PREFIXES)
                    or any(domain == blocked or domain.endswith("." + blocked) for blocked in BLOCKED_EMAIL_DOMAINS)
                    or local_part.startswith(("editor.", "editor_", "support.", "support_", "noreply.", "no-reply."))):
                continue
            emails.append(email)
    return unique_in_order(emails)


def publication_date(item: dict[str, Any]) -> tuple[str, date | None]:
    for field in ("published-online", "published-print", "published", "issued", "created"):
        parts = item.get(field, {}).get("date-parts", [[]])[0]
        if not parts:
            continue
        try:
            parsed = date(int(parts[0]), int(parts[1]) if len(parts) > 1 else 1, int(parts[2]) if len(parts) > 2 else 1)
            return (parsed.isoformat() if len(parts) >= 3 else parsed.strftime("%Y-%m") if len(parts) == 2 else str(parsed.year), parsed)
        except (TypeError, ValueError):
            continue
    return "-", None


def countries_from_affiliations(affiliations: list[dict[str, Any]]) -> list[str]:
    countries: list[str] = []
    for affiliation in affiliations:
        text = str(affiliation.get("name", "")).lower()
        for token, country in COUNTRY_KEYWORDS:
            if token in text:
                countries.append(country)
                break
    return unique_in_order(countries)


def countries_from_emails(emails: list[str]) -> list[str]:
    countries: list[str] = []
    for email in emails:
        domain = email.rsplit("@", 1)[-1]
        for suffix, country in sorted(COUNTRY_BY_EMAIL_SUFFIX.items(), key=lambda item: len(item[0]), reverse=True):
            if domain.endswith(suffix):
                countries.append(country)
                break
    return unique_in_order(countries)


def extract_html_emails(session: requests.Session, url: str) -> list[str]:
    if not url.startswith("http"):
        return []
    try:
        response = session.get(url, headers=HEADERS, timeout=12, allow_redirects=True)
        if response.status_code != 200 or "pdf" in response.headers.get("Content-Type", "").lower():
            return []
        soup = BeautifulSoup(response.text, "html.parser")
        candidates = [tag.get("content", "") for tag in soup.find_all("meta") if "email" in " ".join(str(tag.get(attr, "")) for attr in ("name", "property", "itemprop")).lower()]
        candidates.extend(tag.get("href", "")[7:].split("?", 1)[0] for tag in soup.find_all("a", href=True) if tag.get("href", "").lower().startswith("mailto:"))
        for tag in soup(["script", "style", "noscript"]):
            tag.decompose()
        candidates.append(soup.get_text(" ", strip=False))
        return clean_emails(candidates)
    except requests.RequestException:
        return []


def extract_pdf_emails(session: requests.Session, url: str) -> list[str]:
    if fitz is None or not url.startswith("http"):
        return []
    try:
        with session.get(url, headers=HEADERS, timeout=25, stream=True, allow_redirects=True) as response:
            content_type = response.headers.get("Content-Type", "").lower()
            if response.status_code != 200 or ("pdf" not in content_type and not url.split("?", 1)[0].lower().endswith(".pdf")):
                return []
            content = bytearray()
            for chunk in response.iter_content(chunk_size=64 * 1024):
                content.extend(chunk)
                if len(content) > MAX_PDF_BYTES:
                    return []
        if not content.startswith(b"%PDF"):
            return []
        document = fitz.open(stream=bytes(content), filetype="pdf")
        try:
            return clean_emails([page.get_text() for page in document])
        finally:
            document.close()
    except (requests.RequestException, RuntimeError, ValueError):
        return []


def unpaywall_urls(session: requests.Session, doi: str, contact_email: str) -> tuple[list[str], list[str]]:
    if not contact_email:
        return [], []
    try:
        response = session.get(UNPAYWALL_URL.format(doi=urllib.parse.quote(doi, safe="/")), params={"email": contact_email}, timeout=10)
        if response.status_code != 200:
            return [], []
        locations = [response.json().get("best_oa_location")] + response.json().get("oa_locations", [])
    except (requests.RequestException, ValueError):
        return [], []
    pdf_urls = [item.get("url_for_pdf", "") for item in locations if isinstance(item, dict)]
    landing_urls = [item.get("url_for_landing_page", "") for item in locations if isinstance(item, dict)]
    return unique_in_order(pdf_urls), unique_in_order(landing_urls)


def article_from_crossref(session: requests.Session, item: dict[str, Any], options: dict[str, Any]) -> dict[str, Any] | None:
    doi = str(item.get("DOI", "")).strip().lower()
    if not doi:
        return None
    display_date, published_at = publication_date(item)
    if (options["start_date"] and (published_at is None or published_at < options["start_date"])) or (options["end_date"] and (published_at is None or published_at > options["end_date"])):
        return None

    authors, affiliations, candidates = [], [], []
    for author in item.get("author", []):
        name = " ".join(part for part in (str(author.get("given", "")).strip(), str(author.get("family", "")).strip()) if part) or str(author.get("name", "")).strip()
        if name:
            authors.append(name)
        candidates.append(str(author.get("email", "")))
        author_affiliations = author.get("affiliation", [])
        if isinstance(author_affiliations, dict):
            author_affiliations = [author_affiliations]
        affiliations.extend(author_affiliations)
        candidates.extend(str(affiliation.get("name", "")) for affiliation in author_affiliations if isinstance(affiliation, dict))

    doi_url = str(item.get("URL", "")).strip() or f"https://doi.org/{doi}"
    html_urls = [doi_url]
    pdf_urls = [link.get("URL", "") for link in item.get("link", []) if isinstance(link, dict) and ("pdf" in str(link.get("content-type", "")).lower() or str(link.get("URL", "")).split("?", 1)[0].lower().endswith(".pdf"))]
    unpaywall_pdfs, unpaywall_pages = unpaywall_urls(session, doi, options["unpaywall_email"])
    html_urls.extend(unpaywall_pages)
    pdf_urls.extend(unpaywall_pdfs)

    for url in unique_in_order(html_urls):
        candidates.extend(extract_html_emails(session, url))
    if options["scan_pdf"]:
        for url in unique_in_order(pdf_urls):
            candidates.extend(extract_pdf_emails(session, url))

    emails = clean_emails(candidates)
    countries = countries_from_affiliations(affiliations) or countries_from_emails(emails)
    return {
        "title": (item.get("title") or ["Tidak ada judul"])[0].strip(),
        "authors": unique_in_order(authors),
        "countries": countries,
        "emails": emails,
        "doi": doi,
        "publication_date": display_date,
        "source_url": doi_url,
        "source_provider": "crossref",
    }


def scrape(payload: dict[str, Any]) -> dict[str, Any]:
    options = validate_payload(payload)
    session = create_session()
    results, seen_dois = [], set()
    checked = 0
    offset = 0
    batch_size = min(20, options["target_articles"] * 2)
    max_checks = max(options["target_articles"] * 10, 20)

    try:
        while len(results) < options["target_articles"] and checked < max_checks:
            params: dict[str, Any] = {"query": options["keyword"], "rows": batch_size, "offset": offset, "sort": "relevance"}
            filters = []
            if options["start_date"]:
                filters.append(f"from-pub-date:{options['start_date'].isoformat()}")
            if options["end_date"]:
                filters.append(f"until-pub-date:{options['end_date'].isoformat()}")
            if filters:
                params["filter"] = ",".join(filters)
            response = session.get(CROSSREF_URL, params=params, headers=HEADERS, timeout=20)
            response.raise_for_status()
            items = response.json().get("message", {}).get("items", [])
            if not items:
                break
            for item in items:
                doi = str(item.get("DOI", "")).strip().lower()
                if not doi or doi in seen_dois:
                    continue
                seen_dois.add(doi)
                checked += 1
                log(f"Memeriksa {checked}/{max_checks}: {doi}")
                article = article_from_crossref(session, item, options)
                if article and (article["emails"] or options["include_without_email"]):
                    results.append(article)
                if len(results) >= options["target_articles"] or checked >= max_checks:
                    break
                time.sleep(random.uniform(0.25, 0.6))
            offset += batch_size
            time.sleep(random.uniform(0.5, 1.0))
    finally:
        session.close()

    return {
        "status": "completed",
        "provider": "crossref",
        "keyword": options["keyword"],
        "checked_articles": checked,
        "found_articles": len(results),
        "results": results,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Crossref scraper untuk integrasi Laravel.")
    parser.add_argument("--input", help="Path payload JSON. Jika kosong, payload dibaca dari stdin.")
    args = parser.parse_args()
    try:
        raw_payload = open(args.input, encoding="utf-8").read() if args.input else sys.stdin.read()
        response = scrape(json.loads(raw_payload))
        print(json.dumps(response, ensure_ascii=False))
        return 0
    except (InputError, json.JSONDecodeError) as error:
        print(json.dumps({"status": "failed", "error": str(error)}, ensure_ascii=False))
        return 2
    except requests.RequestException as error:
        print(json.dumps({"status": "failed", "error": "Gagal menghubungi sumber data eksternal."}, ensure_ascii=False))
        log(str(error))
        return 1
    except Exception as error:  # Error detail hanya ke stderr untuk keamanan.
        print(json.dumps({"status": "failed", "error": "Scraper mengalami kesalahan internal."}, ensure_ascii=False))
        log(repr(error))
        return 1


if __name__ == "__main__":
    raise SystemExit(main())

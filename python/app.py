"""FastAPI service internal untuk live scraping Crossref."""

from __future__ import annotations

import os
import secrets
from typing import Any

from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from crossref_scraper import InputError, scrape

app = FastAPI(title="Ascendemy Scraper Service", version="1.0.0")
SERVICE_TOKEN = os.getenv("SCRAPER_SERVICE_TOKEN", "")


class ScrapeRequest(BaseModel):
    provider: str = Field(default="crossref")
    keyword: str
    target_articles: int = Field(default=5, ge=1, le=20)
    start_date: str | None = None
    end_date: str | None = None
    include_without_email: bool = False
    unpaywall_email: str = ""
    scan_pdf: bool = True


def authorize(token: str | None) -> None:
    if not SERVICE_TOKEN or not token or not secrets.compare_digest(token, SERVICE_TOKEN):
        raise HTTPException(status_code=401, detail="Unauthorized scraper request.")


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.post("/scrape")
def run_scrape(request: ScrapeRequest, x_scraper_token: str | None = Header(default=None)) -> dict[str, Any]:
    authorize(x_scraper_token)

    if request.provider != "crossref":
        raise HTTPException(status_code=422, detail="Provider belum didukung.")

    try:
        return scrape(request.model_dump())
    except InputError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error

@extends('layouts.app')

@section('title', 'Email Extractor Jurnal - OmniTools')

@section('content')
<!-- Hero Section -->
<section class="py-12 md:py-16 px-4 md:px-10 max-w-7xl mx-auto text-center flex flex-col items-center">
    <h1 class="text-3xl md:text-5xl font-headline-xl text-on-surface mb-6 max-w-4xl">
        Temukan Email Jurnal Berdasarkan Negara &amp; Keyword dengan Mudah
    </h1>
    <p class="text-base md:text-lg text-on-surface-variant mb-10 max-w-2xl">
        Ekstrak ratusan alamat email dari database jurnal tervalidasi secara instan. Tingkatkan efisiensi riset dan penjangkauan akademis Anda dengan akurasi tinggi.
    </p>
    {{-- <div class="flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
        <a href="#main"><button class="bg-primary text-on-primary px-8 py-4 rounded-lg hover:bg-primary-container transition-all shadow-md hover:-translate-y-0.5 w-full sm:w-auto flex items-center justify-center gap-2">
            <span class="material-symbols-outlined" data-icon="search">search</span>
            Cari Email Sekarang
        </button></a>
        <button class="border-2 border-outline-variant text-primary px-8 py-4 rounded-lg hover:border-primary hover:bg-surface-container-low transition-colors w-full sm:w-auto">
            Pelajari Lebih Lanjut
        </button>
    </div> --}}
</section>

<!-- Interactive Demo / Main Tool Area -->
<section id="main" class="py-16 px-4 md:px-10 bg-surface-container-lowest">
    <div class="max-w-4xl mx-auto">
        <div class="bg-surface rounded-xl shadow-lg p-6 md:p-10 border border-surface-variant overflow-hidden">
            <div class="flex items-center justify-between mb-4 pb-4 border-b border-surface-variant">
                <h2 class="text-2xl font-headline-md text-on-surface">Mulai Ekstraksi</h2>
            </div>
            
            <!-- Tab Switcher -->
            <div class="flex justify-center mb-8">
                <div class="inline-flex items-center bg-surface-container-low border border-surface-variant rounded-full p-1 shadow-sm">
                    <button type="button" onclick="switchTab('keyword')" id="btn-keyword" class="px-5 py-1.5 rounded-full bg-primary text-on-primary font-label-md text-label-md transition-colors">
                        Keyword
                    </button>
                    <button type="button" onclick="switchTab('url')" id="btn-url" class="px-5 py-1.5 rounded-full text-on-surface-variant font-label-md text-label-md transition-colors">
                        URL
                    </button>
                    <button type="button" onclick="switchTab('live')" id="btn-live" class="px-5 py-1.5 rounded-full text-on-surface-variant font-label-md text-label-md transition-colors">
                        Live Scraping
                    </button>
                </div>
            </div>

            <!-- Forms Container (Slider) -->
            <div class="relative w-full overflow-hidden">
                <div id="form-slider" class="w-full">
                    
                    <!-- FORM 1: KEYWORD -->
                    <div id="form-keyword-panel" class="w-full px-1">
                        <form id="form-keyword" onsubmit="extractData(event, 'keyword')">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                                <!-- Dropdown Country -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider">Pilih Negara</label>
                                    <div class="relative">
                                        <select id="country-select" class="w-full appearance-none bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all pr-10 cursor-pointer">
                                            <option value="all">Semua Negara</option>
                                            @foreach($countries as $country)
                                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                                            @endforeach
                                        </select>
                                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none" data-icon="expand_more">expand_more</span>
                                    </div>
                                </div>
                                <!-- Dropdown Keyword -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider">Pilih Keyword Jurnal</label>
                                    <div class="relative">
                                        <select id="keyword-select" class="w-full appearance-none bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all pr-10 cursor-pointer">
                                            <option value="all">Semua Keyword</option>
                                            @foreach($keywords as $keyword)
                                                <option value="{{ $keyword->id }}">{{ $keyword->name }}</option>
                                            @endforeach
                                        </select>
                                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none" data-icon="expand_more">expand_more</span>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="w-full bg-secondary text-on-secondary py-4 rounded-lg hover:bg-secondary-container transition-colors shadow-sm flex items-center justify-center gap-2 mb-4">
                                <span class="material-symbols-outlined" data-icon="manage_search">manage_search</span>
                                Extract Emails
                            </button>
                        </form>
                    </div>

                    <!-- FORM 2: URL -->
                    <div id="form-url-panel" class="hidden w-full px-1">
                        <form id="form-url" onsubmit="extractData(event, 'url')">
                            <div class="flex flex-col gap-2 mb-8">
                                <label class="font-label-sm text-label-sm text-on-surface-variant font-bold uppercase tracking-wider">URL ENDPOINT</label>
                                <div class="relative">
                                    <input id="url-input" class="w-full bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-body-md text-on-surface outline-none transition-all cursor-text" placeholder="https://example.com/journal..." type="url" required/>
                                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none" data-icon="link">link</span>
                                </div>
                            </div>
                            <!-- Styled Button from User -->
                            <button type="submit" class="relative overflow-hidden w-full bg-secondary text-on-secondary font-label-md text-label-md py-4 rounded-lg hover:bg-secondary-container transition-all duration-300 shadow-[0_8px_20px_-4px_rgba(75,65,225,0.4)] hover:shadow-[0_12px_24px_-4px_rgba(75,65,225,0.5)] hover:-translate-y-0.5 flex items-center justify-center gap-2 mb-4 group">
                                <div class="absolute inset-0 w-full h-full bg-linear-to-r from-transparent via-white/10 to-transparent -translate-x-full animate-shimmer pointer-events-none"></div>
                                <span class="material-symbols-outlined transition-transform duration-300 group-hover:scale-110" data-icon="manage_search">manage_search</span>
                                <span class="tracking-wide">Extract Emails</span>
                            </button>
                        </form>
                    </div>

                    <!-- FORM 3: LIVE SCRAPING -->
                    <div id="form-live-panel" class="hidden w-full px-1">
                        <form id="form-live" onsubmit="startLiveScraping(event)">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider" for="live-keyword">Keyword Jurnal</label>
                                    <input id="live-keyword" class="w-full bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all" placeholder="Contoh: machine learning" maxlength="200" required>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider" for="live-target">Target Artikel</label>
                                    <input id="live-target" class="w-full bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all" type="number" min="1" max="20" value="5" required>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider" for="live-start-date">Tanggal Mulai</label>
                                    <input id="live-start-date" class="w-full bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all" type="date">
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label class="text-xs text-on-surface-variant font-bold uppercase tracking-wider" for="live-end-date">Tanggal Akhir</label>
                                    <input id="live-end-date" class="w-full bg-surface-container-low border border-transparent focus:border-primary focus:bg-surface rounded-lg px-4 py-3 text-on-surface outline-none transition-all" type="date">
                                </div>
                            </div>
                            <div class="flex flex-col gap-3 mb-6 text-sm text-on-surface-variant">
                                <label class="flex items-center gap-2"><input id="live-scan-pdf" type="checkbox" checked> Pindai PDF Open Access publik</label>
                                <label class="flex items-center gap-2"><input id="live-include-without-email" type="checkbox"> Sertakan artikel tanpa email</label>
                                <p>Provider: Crossref. Maksimal 20 artikel per proses.</p>
                            </div>
                            <button type="submit" class="w-full bg-secondary text-on-secondary py-4 rounded-lg hover:bg-secondary-container transition-colors shadow-sm flex items-center justify-center gap-2 mb-4">
                                <span class="material-symbols-outlined" data-icon="travel_explore">travel_explore</span>
                                Mulai Live Scraping
                            </button>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Global Loading Indicator -->
            <div id="loading-indicator" class="hidden text-center py-6">
                <span class="material-symbols-outlined animate-spin text-primary text-3xl">autorenew</span>
                <p class="text-on-surface-variant mt-2 text-sm">Sedang mengekstrak data...</p>
            </div>

            <!-- Global Results Area -->
            <div id="results-area" class="hidden bg-surface-container-lowest rounded-lg border border-surface-variant p-4 mt-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-label-md text-label-md text-on-surface" id="results-title">Hasil Ekstraksi</h3>
                    <button id="export-csv-button" onclick="exportToCSV()" class="text-secondary hover:text-secondary-fixed-dim font-label-sm text-label-sm flex items-center gap-1 transition-colors cursor-pointer hover:text-primary">
                        <span class="material-symbols-outlined text-[18px]" data-icon="download">download</span>
                        Export to CSV
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-surface-variant text-on-surface-variant text-xs">
                                <th class="py-2 px-3 font-medium">Email</th>
                                <th class="py-2 px-3 font-medium">Judul</th>
                                <th class="py-2 px-3 font-medium">Negara</th>
                                <th class="py-2 px-3 font-medium">Keyword</th>
                                <th class="py-2 px-3 font-medium text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="results-tbody" class="text-sm text-on-surface">
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Features Section -->
<section id="cara-kerja" class="py-20 px-4 md:px-10 max-w-7xl mx-auto" id="fitur">
    <div class="text-center mb-16">
        <h2 class="text-3xl font-headline-lg text-on-surface mb-4">Cara Kerja</h2>
        <p class="text-base text-on-surface-variant max-w-2xl mx-auto">Dapatkan ribuan email jurnal tervalidasi hanya dalam tiga langkah mudah.</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="bg-surface p-8 rounded-xl shadow-sm border border-surface-container hover:shadow-md transition-shadow">
            <div class="w-12 h-12 bg-primary-fixed rounded-lg flex items-center justify-center mb-6">
                <span class="material-symbols-outlined text-primary" data-icon="filter_list">filter_list</span>
            </div>
            <h3 class="text-xl font-headline-md text-on-surface mb-3">1. Pilih Metode</h3>
            <p class="text-sm text-on-surface-variant">Anda dapat memilih menggunakan keyword dari database yang kami sediakan atau menggunakan URL yang ada anda dari internet</p>
        </div>
        <div class="bg-surface p-8 rounded-xl shadow-sm border border-surface-container hover:shadow-md transition-shadow">
            <div class="w-12 h-12 bg-secondary-fixed rounded-lg flex items-center justify-center mb-6">
                <span class="material-symbols-outlined text-secondary" data-icon="auto_fix_high">auto_fix_high</span>
            </div>
            <h3 class="text-xl font-headline-md text-on-surface mb-3">2. Auto-Extract</h3>
            <p class="text-sm text-on-surface-variant">Sistem kami secara otomatis memfilter dan mengekstrak email dengan kriteria yang anda butuhkan.</p>
        </div>
        <div class="bg-surface p-8 rounded-xl shadow-sm border border-surface-container hover:shadow-md transition-shadow">
            <div class="w-12 h-12 bg-tertiary-fixed rounded-lg flex items-center justify-center mb-6">
                <span class="material-symbols-outlined text-tertiary" data-icon="download">download</span>
            </div>
            <h3 class="text-xl font-headline-md text-on-surface mb-3">3. Download </h3>
            <p class="text-sm text-on-surface-variant">Simpan hasil ekstraksi dalam format CSV yang siap digunakan untuk riset atau kebutuhan lain anda.</p>
        </div>
    </div>
</section>

<!-- CTA Section -->
{{-- <section class="bg-primary py-20 px-4 md:px-10 text-center relative overflow-hidden">
    <div class="max-w-3xl mx-auto relative z-10">
        <h2 class="text-3xl font-headline-lg text-on-primary mb-6">
            Mulai kumpulkan email jurnal Anda sekarang
        </h2>
        <p class="text-lg text-primary-fixed-dim mb-10">
            Bergabunglah dengan ribuan peneliti yang telah menghemat ratusan jam pencarian manual.
        </p>
        <button class="bg-surface text-primary px-8 py-4 rounded-lg hover:bg-surface-container-low transition-colors shadow-lg">
            Buat Akun Gratis
        </button>
    </div>
</section> --}}

<script>
    let currentTab = 'keyword';
    let extractedEmails = [];

    // Switch Tab Function
    function switchTab(tab) {
        currentTab = tab;
        const buttons = {
            keyword: document.getElementById('btn-keyword'),
            url: document.getElementById('btn-url'),
            live: document.getElementById('btn-live'),
        };
        const panels = {
            keyword: document.getElementById('form-keyword-panel'),
            url: document.getElementById('form-url-panel'),
            live: document.getElementById('form-live-panel'),
        };

        Object.entries(buttons).forEach(([name, button]) => {
            button.classList.toggle('bg-primary', name === tab);
            button.classList.toggle('text-on-primary', name === tab);
            button.classList.toggle('text-on-surface-variant', name !== tab);
        });

        Object.entries(panels).forEach(([name, panel]) => {
            panel.classList.toggle('hidden', name !== tab);
        });

        document.getElementById('results-area').classList.add('hidden');
    }

    // Extract Data Function
    async function extractData(event, type) {
        event.preventDefault();

        const loadingIndicator = document.getElementById('loading-indicator');
        const resultsArea = document.getElementById('results-area');
        const resultsTbody = document.getElementById('results-tbody');

        // Show loading
        loadingIndicator.classList.remove('hidden');
        resultsArea.classList.add('hidden');
        resultsTbody.innerHTML = '';

        try {
            let url = '{{ route("email-extractor") }}';
            let formData = new FormData();

            if (type === 'keyword') {
                const country = document.getElementById('country-select').value;
                const keyword = document.getElementById('keyword-select').value;

                formData.append('type', 'keyword');
                formData.append('country', country);
                formData.append('keyword', keyword);
            } else {
                const urlInput = document.getElementById('url-input').value;
                formData.append('type', 'url');
                formData.append('url_endpoint', urlInput);
            }

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            const data = await response.json();

            // Debug: Log complete response
            console.log('=== FULL RESPONSE ===');
            console.log(data);
            console.log('=== DATA ARRAY ===');
            console.log(data.data);
            console.log('=== FIRST ITEM ===');
            console.log(data.data[0]);
            console.log('=== FIRST ITEM DETAILS ===');
            console.log('Email:', data.data[0].email);
            console.log('Title:', data.data[0].title);
            console.log('Country Object:', data.data[0].country);
            console.log('Country Name:', data.data[0].country ? data.data[0].country.name : 'NULL');
            console.log('Keyword Object:', data.data[0].keyword);
            console.log('Keyword Name:', data.data[0].keyword ? data.data[0].keyword.name : 'NULL');

            // Hide loading
            loadingIndicator.classList.add('hidden');

            // Process results
            if (type === 'keyword') {
                // Pagination response from database with full data
                extractedEmails = data.data;
                console.log('=== EXTRACTED EMAILS (keyword mode) ===');
                console.log('Total items:', extractedEmails.length);
                console.log('First extracted item:', extractedEmails[0]);
            } else {
                // Array response from URL scraping (only emails)
                extractedEmails = (data.data || []).map(email => ({
                    email: email,
                    title: '-',
                    country: { name: '-' },
                    keyword: { name: '-' }
                }));
                console.log('=== EXTRACTED EMAILS (URL mode) ===');
                console.log(extractedEmails);
            }

            if (extractedEmails.length > 0) {
                displayResults(extractedEmails, type);
            } else {
                resultsTbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-on-surface-variant">Tidak ada email ditemukan</td></tr>';
                resultsArea.classList.remove('hidden');
            }

        } catch (error) {
            console.error('Error:', error);
            loadingIndicator.classList.add('hidden');
            resultsTbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-error">Terjadi kesalahan: ' + error.message + '</td></tr>';
            resultsArea.classList.remove('hidden');
        }
    }

    async function startLiveScraping(event) {
        event.preventDefault();

        const loadingIndicator = document.getElementById('loading-indicator');
        const resultsArea = document.getElementById('results-area');
        const resultsTbody = document.getElementById('results-tbody');
        const resultsTitle = document.getElementById('results-title');
        const exportButton = document.getElementById('export-csv-button');

        loadingIndicator.classList.remove('hidden');
        resultsArea.classList.remove('hidden');
        exportButton.classList.add('hidden');
        resultsTitle.textContent = 'Menyiapkan live scraping...';
        resultsTbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-on-surface-variant">Pekerjaan sedang dimasukkan ke antrean.</td></tr>';

        try {
            const response = await fetch('{{ route("live-scraping.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    keyword: document.getElementById('live-keyword').value.trim(),
                    target_articles: Number(document.getElementById('live-target').value),
                    start_date: document.getElementById('live-start-date').value || null,
                    end_date: document.getElementById('live-end-date').value || null,
                    include_without_email: document.getElementById('live-include-without-email').checked,
                    scan_pdf: document.getElementById('live-scan-pdf').checked,
                }),
            });
            const job = await response.json();

            if (!response.ok) {
                throw new Error(job.message || 'Gagal membuat pekerjaan live scraping.');
            }

            await pollLiveScrapeJob(job.status_url);
        } catch (error) {
            resultsTitle.textContent = 'Live Scraping Gagal';
            resultsTbody.innerHTML = `<tr><td colspan="5" class="text-center py-6 text-error">${error.message}</td></tr>`;
        } finally {
            loadingIndicator.classList.add('hidden');
        }
    }

    async function pollLiveScrapeJob(statusUrl) {
        const resultsTbody = document.getElementById('results-tbody');
        const resultsTitle = document.getElementById('results-title');
        const exportButton = document.getElementById('export-csv-button');

        while (true) {
            const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            const job = await response.json();

            if (!response.ok) {
                throw new Error('Gagal membaca status live scraping.');
            }

            if (job.status === 'completed') {
                extractedEmails = job.results.map((result) => ({
                    email: result.email || '-',
                    title: result.title || '-',
                    country_name: result.country || '-',
                    keyword_name: job.keyword,
                }));
                displayResults(extractedEmails, 'live');
                resultsTitle.textContent = `Live Scraping Selesai (${job.results.length} email ditemukan)`;
                exportButton.classList.remove('hidden');
                exportButton.onclick = () => window.location.assign(`${statusUrl}/export`);
                return;
            }

            if (job.status === 'failed' || job.status === 'cancelled') {
                throw new Error(job.error_message || 'Live scraping tidak dapat diselesaikan.');
            }

            resultsTitle.textContent = job.status === 'processing'
                ? 'Live scraping sedang berjalan...'
                : 'Live scraping menunggu antrean...';
            resultsTbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-on-surface-variant">Proses dapat memerlukan waktu beberapa menit saat memindai halaman dan PDF publik.</td></tr>';
            await new Promise((resolve) => setTimeout(resolve, 3000));
        }
    }

    // Display Results Function
    function displayResults(data, type) {
        const resultsTbody = document.getElementById('results-tbody');
        const resultsArea = document.getElementById('results-area');
        const resultsTitle = document.getElementById('results-title');

        resultsTbody.innerHTML = '';
        resultsTitle.textContent = `Hasil Ekstraksi (${data.length} data)`;

        console.log('displayResults called with:', data.length, 'items');
        console.log('First item structure:', data[0]);

        data.forEach((item) => {
            const email = String(item.email || '-');
            const title = String(item.title || '-');
            const country = String(item.country_name || item.country?.name || '-');
            const keyword = String(item.keyword_name || item.keyword?.name || '-');
            const row = document.createElement('tr');

            row.className = 'border-b border-surface-variant hover:bg-surface-container-low transition-colors';

            [email, title, country, keyword].forEach((value) => {
                const cell = document.createElement('td');
                cell.className = 'py-3 px-3';
                cell.textContent = value;
                row.appendChild(cell);
            });

            const actionCell = document.createElement('td');
            const copyButton = document.createElement('button');
            const copyIcon = document.createElement('span');

            actionCell.className = 'py-3 px-3 text-center';
            copyButton.type = 'button';
            copyButton.className = 'text-secondary hover:text-primary transition-colors';
            copyButton.title = 'Copy Email';
            copyButton.setAttribute('aria-label', `Salin email ${email}`);
            copyButton.addEventListener('click', () => copyEmail(email));

            copyIcon.className = 'material-symbols-outlined text-[20px]';
            copyIcon.dataset.icon = 'content_copy';
            copyIcon.textContent = 'content_copy';

            copyButton.appendChild(copyIcon);
            actionCell.appendChild(copyButton);
            row.appendChild(actionCell);
            resultsTbody.appendChild(row);
        });

        resultsArea.classList.remove('hidden');
        console.log('Results displayed successfully');
    }

    // Copy Email Function
    function copyEmail(email) {
        navigator.clipboard.writeText(email).then(() => {
            alert('Email berhasil disalin: ' + email);
        }).catch(err => {
            console.error('Gagal menyalin:', err);
        });
    }

    // Export to CSV Function
    function exportToCSV() {
        if (extractedEmails.length === 0) {
            alert('Tidak ada data untuk diekspor');
            return;
        }

        let csvContent = "data:text/csv;charset=utf-8,";
        csvContent += "Email,Judul,Negara,Keyword\n";
        
        extractedEmails.forEach(item => {
            const email = (item.email || '-').replace(/"/g, '""');
            const title = (item.title || '-').replace(/"/g, '""');
            const country = item.country ? item.country.name.replace(/"/g, '""') : '-';
            const keyword = item.keyword ? item.keyword.name.replace(/"/g, '""') : '-';
            
            csvContent += `"${email}","${title}","${country}","${keyword}"\n`;
        });

        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "extracted_emails_" + Date.now() + ".csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>

@endsection
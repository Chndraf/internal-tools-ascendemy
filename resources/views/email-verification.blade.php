@extends('layouts.app')

@section('title', 'Email Verification Checker - OmniTools')

@section('content')
<!-- Hero Section -->
<section class="py-12 md:py-16 px-4 md:px-10 max-w-7xl mx-auto text-center flex flex-col items-center">
    <h1 class="text-3xl md:text-5xl font-headline-xl text-on-surface mb-6 max-w-4xl">
        Email Verification Checker
    </h1>
    <p class="text-base md:text-lg text-on-surface-variant mb-10 max-w-2xl">
        Verifikasi apakah email masih aktif atau tidak. Bersihkan database email hasil scraping dengan teknologi multi-layer validation.
    </p>
</section>

<!-- Interactive Demo / Main Tool Area -->
<section class="py-16 px-4 md:px-10 bg-surface-container-lowest">
    <div class="max-w-6xl mx-auto">
        <!-- Mode Selector -->
        <div class="flex justify-center mb-8 gap-4">
            <button 
                id="single-mode-btn"
                class="px-6 py-3 rounded-full font-medium transition-all duration-200 bg-primary text-on-primary"
                onclick="switchMode('single')"
            >
                Single Email
            </button>
            <button 
                id="bulk-mode-btn"
                class="px-6 py-3 rounded-full font-medium transition-all duration-200 bg-surface-container text-on-surface border border-outline"
                onclick="switchMode('bulk')"
            >
                Bulk Verification
            </button>
        </div>

        <div class="bg-surface rounded-xl shadow-lg p-6 md:p-10 border border-surface-variant overflow-hidden">
            <!-- Single Email Mode -->
            <div id="single-mode" class="mode-content">
                <div class="flex items-center justify-between mb-8 pb-4 border-b border-surface-variant">
                    <h2 class="text-2xl font-headline-md text-on-surface">Verifikasi Email Tunggal</h2>
                    <span class="bg-primary-fixed text-on-primary-fixed border border-primary px-4 py-2 rounded-full text-sm font-semibold">7 Layer Check</span>
                </div>

                <form id="single-verify-form" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-on-surface mb-2">
                            Email Address <span class="text-error">*</span>
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            id="single-email-input"
                            class="w-full px-4 py-3 bg-surface-container border border-outline rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-on-surface placeholder-on-surface-variant transition-all"
                            placeholder="example@domain.com"
                            required
                        >
                        <p class="text-xs text-on-surface-variant mt-1">Masukkan satu email untuk verifikasi mendalam</p>
                    </div>

                    <div class="flex justify-center">
                        <button 
                            type="submit"
                            class="bg-primary hover:bg-primary-dark text-on-primary px-8 py-3 rounded-full font-medium transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Verifikasi Email
                        </button>
                    </div>
                </form>
            </div>

            <!-- Bulk Email Mode -->
            <div id="bulk-mode" class="mode-content hidden">
                <div class="flex items-center justify-between mb-8 pb-4 border-b border-surface-variant">
                    <h2 class="text-2xl font-headline-md text-on-surface">Verifikasi Email Massal</h2>
                    <span class="bg-secondary-fixed text-secondary border border-secondary px-4 py-2 rounded-full text-sm font-semibold">Max 50 Emails</span>
                </div>

                <form id="bulk-verify-form" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-on-surface mb-2">
                            Email List <span class="text-error">*</span>
                        </label>
                        <textarea 
                            name="emails" 
                            id="bulk-emails-input"
                            rows="10"
                            class="w-full px-4 py-3 bg-surface-container border border-outline rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-on-surface placeholder-on-surface-variant transition-all resize-y font-mono text-sm"
                            placeholder="email1@domain.com&#10;email2@domain.com&#10;email3@domain.com&#10;&#10;(one email per line or comma separated)"
                            required
                        ></textarea>
                        <p class="text-xs text-on-surface-variant mt-1">Maksimal 50 email per batch. Pisahkan dengan enter atau koma.</p>
                    </div>

                    <div class="flex justify-center gap-4">
                        <button 
                            type="submit"
                            class="bg-primary hover:bg-primary-dark text-on-primary px-8 py-3 rounded-full font-medium transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            Verifikasi Massal
                        </button>
                    </div>
                </form>
            </div>

            <!-- Loading State -->
            <div id="loading" class="hidden text-center py-8">
                <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-primary border-t-transparent"></div>
                <p class="mt-4 text-on-surface-variant" id="loading-text">Memverifikasi email...</p>
                <p class="mt-2 text-sm text-on-surface-variant" id="loading-progress"></p>
            </div>

            <!-- Results Area - Single -->
            <div id="single-results-area" class="hidden mt-10">
                <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-8 mb-8">
                    <h3 class="text-lg font-medium text-on-surface mb-4">Hasil Verifikasi</h3>
                    
                    <div class="bg-surface/80 backdrop-blur rounded-xl p-6 mb-4">
                        <div class="text-sm text-on-surface-variant mb-2">Email Address</div>
                        <div class="text-xl font-bold text-on-surface mb-4" id="result-email"></div>
                        
                        <div class="flex items-center gap-4 mb-4">
                            <div class="flex-1">
                                <div class="text-sm text-on-surface-variant mb-1">Status</div>
                                <div class="text-2xl font-bold" id="result-status"></div>
                            </div>
                            <div class="flex-1">
                                <div class="text-sm text-on-surface-variant mb-1">Validity Score</div>
                                <div class="text-4xl font-bold" id="result-score"></div>
                            </div>
                            <div class="flex-1">
                                <div class="text-sm text-on-surface-variant mb-1">Risk Level</div>
                                <div class="text-2xl font-bold" id="result-risk"></div>
                            </div>
                        </div>

                        <div class="bg-primary-fixed border border-primary rounded-lg p-4">
                            <p class="text-sm text-on-surface" id="result-recommendation"></p>
                        </div>
                    </div>
                </div>

                <!-- Verification Details -->
                <div class="mb-8">
                    <h3 class="text-xl font-headline-md text-on-surface mb-4">📋 Detail Verifikasi</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="verification-details">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>

                <!-- Technical Info -->
                <div class="bg-surface-container rounded-lg p-6 border border-outline">
                    <h3 class="text-lg font-medium text-on-surface mb-4">🔍 Informasi Teknis</h3>
                    <div id="technical-info" class="space-y-2 text-sm">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>
            </div>

            <!-- Results Area - Bulk -->
            <div id="bulk-results-area" class="hidden mt-10">
                <!-- Summary Cards -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
                    <div class="bg-surface-container rounded-lg p-4 border border-outline text-center">
                        <div class="text-sm text-on-surface-variant mb-1">Total</div>
                        <div class="text-3xl font-bold text-on-surface" id="summary-total">0</div>
                    </div>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-center">
                        <div class="text-sm text-green-600 mb-1">Valid</div>
                        <div class="text-3xl font-bold text-green-700" id="summary-valid">0</div>
                    </div>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-center">
                        <div class="text-sm text-yellow-600 mb-1">Risky</div>
                        <div class="text-3xl font-bold text-yellow-700" id="summary-risky">0</div>
                    </div>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-center">
                        <div class="text-sm text-red-600 mb-1">Invalid</div>
                        <div class="text-3xl font-bold text-red-700" id="summary-invalid">0</div>
                    </div>
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4 text-center">
                        <div class="text-sm text-purple-600 mb-1">Disposable</div>
                        <div class="text-3xl font-bold text-purple-700" id="summary-disposable">0</div>
                    </div>
                </div>

                <!-- Filter Buttons -->
                <div class="flex flex-wrap gap-2 mb-6">
                    <button onclick="filterResults('all')" class="filter-btn active px-4 py-2 rounded-full text-sm font-medium" data-filter="all">
                        All Results
                    </button>
                    <button onclick="filterResults('valid')" class="filter-btn px-4 py-2 rounded-full text-sm font-medium" data-filter="valid">
                        Valid Only
                    </button>
                    <button onclick="filterResults('risky')" class="filter-btn px-4 py-2 rounded-full text-sm font-medium" data-filter="risky">
                        Risky Only
                    </button>
                    <button onclick="filterResults('invalid')" class="filter-btn px-4 py-2 rounded-full text-sm font-medium" data-filter="invalid">
                        Invalid Only
                    </button>
                </div>

                <!-- Export Buttons -->
                <div class="flex gap-3 mb-6">
                    <button 
                        onclick="exportToCSV()"
                        class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-full font-medium transition-all duration-200 flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Export CSV
                    </button>
                    <button 
                        onclick="copyValidEmails()"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-full font-medium transition-all duration-200 flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        Copy Valid Emails
                    </button>
                </div>

                <!-- Results Table -->
                <div class="bg-surface rounded-lg border border-outline overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-surface-container-high">
                                <tr>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-on-surface">#</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-on-surface">Email</th>
                                    <th class="px-4 py-3 text-center text-sm font-medium text-on-surface">Status</th>
                                    <th class="px-4 py-3 text-center text-sm font-medium text-on-surface">Score</th>
                                    <th class="px-4 py-3 text-center text-sm font-medium text-on-surface">Risk</th>
                                    <th class="px-4 py-3 text-center text-sm font-medium text-on-surface">Details</th>
                                </tr>
                            </thead>
                            <tbody id="bulk-results-table" class="divide-y divide-surface-variant">
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Info Section -->
<section class="py-16 px-4 md:px-10 max-w-6xl mx-auto">
    <div class="grid md:grid-cols-2 gap-8">
        <div class="bg-surface rounded-lg p-6 border border-surface-variant">
            <h3 class="text-lg font-headline-md text-on-surface mb-4">✅ 7 Layer Verification</h3>
            <ul class="space-y-2 text-sm text-on-surface-variant">
                <li>• <strong>Format Validation:</strong> RFC 5322 compliant check</li>
                <li>• <strong>Domain Exists:</strong> DNS A/AAAA record lookup</li>
                <li>• <strong>MX Records:</strong> Mail server verification</li>
                <li>• <strong>SMTP Check:</strong> Mailbox existence validation</li>
                <li>• <strong>Disposable Detection:</strong> Temporary email filter</li>
                <li>• <strong>Role-based Check:</strong> Generic email detection</li>
                <li>• <strong>Free Provider:</strong> Gmail, Yahoo, Outlook, dll</li>
            </ul>
        </div>

        <div class="bg-surface rounded-lg p-6 border border-surface-variant">
            <h3 class="text-lg font-headline-md text-on-surface mb-4">💡 Use Cases</h3>
            <ul class="space-y-2 text-sm text-on-surface-variant">
                <li>• Bersihkan database email hasil scraping</li>
                <li>• Validasi email sebelum email campaign</li>
                <li>• Kurangi bounce rate di email marketing</li>
                <li>• Filter email disposable/temporary</li>
                <li>• Verifikasi kualitas lead generation</li>
                <li>• Improve sender reputation</li>
                <li>• Save email sending costs</li>
            </ul>
        </div>
    </div>
</section>

<script>
let currentMode = 'single';
let bulkResults = [];

// Switch between single and bulk mode
function switchMode(mode) {
    currentMode = mode;
    
    // Update buttons
    const singleBtn = document.getElementById('single-mode-btn');
    const bulkBtn = document.getElementById('bulk-mode-btn');
    
    if (mode === 'single') {
        singleBtn.className = 'px-6 py-3 rounded-full font-medium transition-all duration-200 bg-primary text-on-primary';
        bulkBtn.className = 'px-6 py-3 rounded-full font-medium transition-all duration-200 bg-surface-container text-on-surface border border-outline';
        document.getElementById('single-mode').classList.remove('hidden');
        document.getElementById('bulk-mode').classList.add('hidden');
        document.getElementById('single-results-area').classList.add('hidden');
        document.getElementById('bulk-results-area').classList.add('hidden');
    } else {
        bulkBtn.className = 'px-6 py-3 rounded-full font-medium transition-all duration-200 bg-primary text-on-primary';
        singleBtn.className = 'px-6 py-3 rounded-full font-medium transition-all duration-200 bg-surface-container text-on-surface border border-outline';
        document.getElementById('bulk-mode').classList.remove('hidden');
        document.getElementById('single-mode').classList.add('hidden');
        document.getElementById('single-results-area').classList.add('hidden');
        document.getElementById('bulk-results-area').classList.add('hidden');
    }
}

// Single email verification
document.getElementById('single-verify-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const loading = document.getElementById('loading');
    const resultsArea = document.getElementById('single-results-area');
    const form = e.target;

    loading.classList.remove('hidden');
    resultsArea.classList.add('hidden');
    document.getElementById('loading-text').innerText = 'Memverifikasi email...';

    try {
        const response = await fetch('{{ route("email-verification.verify-single") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                email: form.email.value
            })
        });

        const data = await response.json();
        
        if (data.success) {
            displaySingleResult(data.result, data.recommendation);
        } else {
            alert('Error: ' + (data.message || 'Failed to verify email'));
        }

    } catch (error) {
        console.error("Error:", error);
        alert("Terjadi kesalahan saat verifikasi email.");
    }

    loading.classList.add('hidden');
    resultsArea.classList.remove('hidden');
    resultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

// Bulk email verification
document.getElementById('bulk-verify-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const loading = document.getElementById('loading');
    const resultsArea = document.getElementById('bulk-results-area');
    const form = e.target;

    loading.classList.remove('hidden');
    resultsArea.classList.add('hidden');
    document.getElementById('loading-text').innerText = 'Memverifikasi email massal...';

    try {
        const response = await fetch('{{ route("email-verification.verify-bulk") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                emails: form.emails.value
            })
        });

        const data = await response.json();
        
        if (data.success) {
            bulkResults = data.results;
            displayBulkResults(data.results, data.summary);
        } else {
            alert('Error: ' + (data.message || 'Failed to verify emails'));
        }

    } catch (error) {
        console.error("Error:", error);
        alert("Terjadi kesalahan saat verifikasi email.");
    }

    loading.classList.add('hidden');
    resultsArea.classList.remove('hidden');
    resultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

// Display single result
function displaySingleResult(result, recommendation) {
    document.getElementById('result-email').innerText = result.email;
    
    // Status
    const statusElement = document.getElementById('result-status');
    const statusColors = {
        'valid': 'text-green-600',
        'risky': 'text-yellow-600',
        'invalid': 'text-red-600'
    };
    statusElement.className = 'text-2xl font-bold ' + (statusColors[result.status] || 'text-gray-600');
    statusElement.innerText = result.status.toUpperCase();
    
    // Score
    const scoreElement = document.getElementById('result-score');
    scoreElement.className = 'text-4xl font-bold ' + (statusColors[result.status] || 'text-gray-600');
    scoreElement.innerText = result.score + '/100';
    
    // Risk
    const riskElement = document.getElementById('result-risk');
    const riskColors = {
        'low': 'text-green-600',
        'medium': 'text-yellow-600',
        'high': 'text-red-600'
    };
    riskElement.className = 'text-2xl font-bold ' + (riskColors[result.risk_level] || 'text-gray-600');
    riskElement.innerText = result.risk_level.toUpperCase();
    
    // Recommendation
    document.getElementById('result-recommendation').innerText = recommendation;
    
    // Details
    const detailsContainer = document.getElementById('verification-details');
    detailsContainer.innerHTML = '';
    
    const checks = [
        { label: 'Valid Format', value: result.is_valid_format },
        { label: 'Domain Exists', value: result.domain_exists },
        { label: 'MX Records', value: result.mx_records_exist },
        { label: 'SMTP Check', value: result.smtp_check },
        { label: 'Disposable', value: !result.is_disposable },
        { label: 'Not Role-based', value: !result.is_role_based }
    ];
    
    checks.forEach(check => {
        const icon = check.value ? '✅' : '❌';
        const bgColor = check.value ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
        
        detailsContainer.innerHTML += `
            <div class="border rounded-lg p-4 ${bgColor}">
                <div class="flex items-center gap-2">
                    <span class="text-xl">${icon}</span>
                    <span class="font-medium">${check.label}</span>
                </div>
            </div>
        `;
    });
    
    // Technical Info
    const techInfo = document.getElementById('technical-info');
    techInfo.innerHTML = '';
    
    if (result.domain) {
        techInfo.innerHTML += `<div><strong>Domain:</strong> ${result.domain}</div>`;
    }
    if (result.username) {
        techInfo.innerHTML += `<div><strong>Username:</strong> ${result.username}</div>`;
    }
    if (result.mx_records && result.mx_records.length > 0) {
        techInfo.innerHTML += `<div><strong>MX Server:</strong> ${result.mx_records[0]}</div>`;
    }
    if (result.is_free_provider) {
        techInfo.innerHTML += `<div><strong>Provider Type:</strong> Free Email Provider</div>`;
    } else {
        techInfo.innerHTML += `<div><strong>Provider Type:</strong> Custom Domain</div>`;
    }
    
    // Details messages
    if (result.details && result.details.length > 0) {
        techInfo.innerHTML += `<div class="mt-3 pt-3 border-t border-outline"><strong>Check Details:</strong></div>`;
        result.details.forEach(detail => {
            techInfo.innerHTML += `<div class="text-xs">${detail}</div>`;
        });
    }
}

// Display bulk results
function displayBulkResults(results, summary) {
    // Update summary
    document.getElementById('summary-total').innerText = summary.total;
    document.getElementById('summary-valid').innerText = summary.valid;
    document.getElementById('summary-risky').innerText = summary.risky;
    document.getElementById('summary-invalid').innerText = summary.invalid;
    document.getElementById('summary-disposable').innerText = summary.disposable;
    
    // Populate table
    const tableBody = document.getElementById('bulk-results-table');
    tableBody.innerHTML = '';
    
    results.forEach((result, index) => {
        const statusColors = {
            'valid': 'bg-green-100 text-green-800',
            'risky': 'bg-yellow-100 text-yellow-800',
            'invalid': 'bg-red-100 text-red-800'
        };
        
        const riskColors = {
            'low': 'text-green-600',
            'medium': 'text-yellow-600',
            'high': 'text-red-600'
        };
        
        const row = `
            <tr class="hover:bg-surface-container result-row" data-status="${result.status}">
                <td class="px-4 py-3 text-sm">${index + 1}</td>
                <td class="px-4 py-3 text-sm font-mono">${result.email}</td>
                <td class="px-4 py-3 text-center">
                    <span class="px-3 py-1 rounded-full text-xs font-medium ${statusColors[result.status]}">
                        ${result.status}
                    </span>
                </td>
                <td class="px-4 py-3 text-center font-bold ${riskColors[result.risk_level]}">${result.score}</td>
                <td class="px-4 py-3 text-center">
                    <span class="text-sm font-medium ${riskColors[result.risk_level]}">
                        ${result.risk_level}
                    </span>
                </td>
                <td class="px-4 py-3 text-center">
                    <button 
                        onclick='showDetails(${JSON.stringify(result).replace(/'/g, "\\'")})'
                        class="text-primary hover:text-primary-dark text-sm underline"
                    >
                        View
                    </button>
                </td>
            </tr>
        `;
        
        tableBody.innerHTML += row;
    });
}

// Filter results
function filterResults(status) {
    const rows = document.querySelectorAll('.result-row');
    const buttons = document.querySelectorAll('.filter-btn');
    
    // Update button styles
    buttons.forEach(btn => {
        if (btn.dataset.filter === status) {
            btn.classList.add('active', 'bg-primary', 'text-on-primary');
            btn.classList.remove('bg-surface-container', 'text-on-surface', 'border', 'border-outline');
        } else {
            btn.classList.remove('active', 'bg-primary', 'text-on-primary');
            btn.classList.add('bg-surface-container', 'text-on-surface', 'border', 'border-outline');
        }
    });
    
    // Filter rows
    rows.forEach(row => {
        if (status === 'all' || row.dataset.status === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Show details modal
function showDetails(result) {
    let detailsHTML = `
        <div class="space-y-2">
            <p><strong>Email:</strong> ${result.email}</p>
            <p><strong>Status:</strong> ${result.status}</p>
            <p><strong>Score:</strong> ${result.score}/100</p>
            <p><strong>Risk Level:</strong> ${result.risk_level}</p>
            <hr>
    `;
    
    if (result.details && result.details.length > 0) {
        detailsHTML += '<p><strong>Verification Details:</strong></p><ul class="list-disc pl-5">';
        result.details.forEach(detail => {
            detailsHTML += `<li>${detail}</li>`;
        });
        detailsHTML += '</ul>';
    }
    
    detailsHTML += '</div>';
    
    alert(detailsHTML.replace(/<[^>]*>/g, '\n'));
}

// Export to CSV
function exportToCSV() {
    if (bulkResults.length === 0) {
        alert('No results to export');
        return;
    }
    
    let csv = 'Email,Status,Score,Risk Level,Valid Format,Domain Exists,MX Records,SMTP Check,Disposable,Role Based,Free Provider\n';
    
    bulkResults.forEach(result => {
        csv += `"${result.email}",${result.status},${result.score},${result.risk_level},`;
        csv += `${result.is_valid_format ? 'Yes' : 'No'},`;
        csv += `${result.domain_exists ? 'Yes' : 'No'},`;
        csv += `${result.mx_records_exist ? 'Yes' : 'No'},`;
        csv += `${result.smtp_check ? 'Yes' : 'No'},`;
        csv += `${result.is_disposable ? 'Yes' : 'No'},`;
        csv += `${result.is_role_based ? 'Yes' : 'No'},`;
        csv += `${result.is_free_provider ? 'Yes' : 'No'}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'email_verification_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}

// Copy valid emails
function copyValidEmails() {
    const validEmails = bulkResults
        .filter(r => r.status === 'valid')
        .map(r => r.email)
        .join('\n');
    
    if (validEmails.length === 0) {
        alert('No valid emails found');
        return;
    }
    
    navigator.clipboard.writeText(validEmails).then(() => {
        alert('Valid emails copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy:', err);
        alert('Failed to copy emails');
    });
}
</script>

<style>
.filter-btn.active {
    background-color: var(--md-sys-color-primary);
    color: var(--md-sys-color-on-primary);
}
</style>
@endsection

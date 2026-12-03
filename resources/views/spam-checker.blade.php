@extends('layouts.app')

@section('title', 'Spam Checker - OmniTools')

@section('content')
<!-- Hero Section -->
<section class="py-12 md:py-16 px-4 md:px-10 max-w-7xl mx-auto text-center flex flex-col items-center">
    <h1 class="text-3xl md:text-5xl font-headline-xl text-on-surface mb-6 max-w-4xl">
        Email Spam Checker Pro
    </h1>
    <p class="text-base md:text-lg text-on-surface-variant mb-10 max-w-2xl">
        Analisis komprehensif untuk memastikan email Anda mendarat di Inbox. Deteksi 14+ indikator spam dengan teknologi terkini.
    </p>
</section>

<!-- Interactive Demo / Main Tool Area -->
<section class="py-16 px-4 md:px-10 bg-surface-container-lowest">
    <div class="max-w-6xl mx-auto">
        <div class="bg-surface rounded-xl shadow-lg p-6 md:p-10 border border-surface-variant overflow-hidden">
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-surface-variant">
                <h2 class="text-2xl font-headline-md text-on-surface">Analisis Email</h2>
                <span class="bg-primary-fixed text-on-primary-fixed border border-primary px-4 py-2 rounded-full text-sm font-semibold">14 Parameter Checked</span>
            </div>

            <form id="spam-checker-form" class="space-y-6">
                @csrf
                <!-- Subject Input -->
                <div>
                    <label class="block text-sm font-medium text-on-surface mb-2">
                        Subjek Email <span class="text-error">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="subject" 
                        id="subject-input"
                        class="w-full px-4 py-3 bg-surface-container border border-outline rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-on-surface placeholder-on-surface-variant transition-all"
                        placeholder="Contoh: Special Offer - 50% Discount Today!"
                        required
                    >
                    <p class="text-xs text-on-surface-variant mt-1">Tips: Hindari ALL CAPS dan terlalu banyak tanda seru</p>
                </div>

                <!-- Body Input -->
                <div>
                    <label class="block text-sm font-medium text-on-surface mb-2">
                        Isi Email <span class="text-error">*</span>
                    </label>
                    <textarea 
                        name="body" 
                        id="body-input"
                        rows="8"
                        class="w-full px-4 py-3 bg-surface-container border border-outline rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-on-surface placeholder-on-surface-variant transition-all resize-y"
                        placeholder="Tulis isi email Anda di sini... (support HTML)"
                        required
                    ></textarea>
                    <p class="text-xs text-on-surface-variant mt-1">Tips: Hindari kata-kata pemicu spam seperti "free money", "click here", "urgent"</p>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center">
                    <button 
                        type="submit"
                        class="bg-primary hover:bg-primary-dark text-on-primary px-8 py-3 rounded-full font-medium transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Analisis Email Sekarang
                    </button>
                </div>
            </form>

            <!-- Loading State -->
            <div id="loading" class="hidden text-center py-8">
                <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-primary border-t-transparent"></div>
                <p class="mt-4 text-on-surface-variant">Menganalisis email Anda...</p>
            </div>

            <!-- Results Area -->
            <div id="results-area" class="hidden mt-10">
                <!-- Score Display -->
                <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-8 mb-8 text-center">
                    <h3 class="text-lg font-semibold text-on-surface mb-2">Spam Score</h3>
                    <div class="text-6xl font-bold text-on-surface mb-3" id="spam-score">0/100</div>
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold" id="score-badge">
                        <span id="score-icon"></span>
                        <span id="score-text"></span>
                    </div>
                    <p class="mt-4 font-medium text-on-surface-variant" id="recommendation-text"></p>
                </div>

                <!-- Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                    <div class="bg-surface-container rounded-lg p-4 border border-outline">
                        <div class="text-sm text-on-surface-variant mb-1">Total Issues</div>
                        <div class="text-2xl font-bold text-on-surface" id="total-issues">0</div>
                    </div>
                    <div class="bg-surface-container rounded-lg p-4 border border-outline">
                        <div class="text-sm text-on-surface-variant mb-1">Spam Words</div>
                        <div class="text-2xl font-bold text-error" id="spam-words-count">0</div>
                    </div>
                    <div class="bg-surface-container rounded-lg p-4 border border-outline">
                        <div class="text-sm text-on-surface-variant mb-1">Categories Checked</div>
                        <div class="text-2xl font-bold text-primary" id="categories-checked">14</div>
                    </div>
                </div>

                <!-- Detailed Analysis -->
                <div class="mb-8">
                    <h3 class="text-xl font-headline-md text-on-surface mb-4">📊 Analisis Detail</h3>
                    <div id="detailed-results" class="space-y-3">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>

                <!-- Spam Words Found -->
                <div class="mb-8">
                    <h3 class="text-xl font-headline-md text-on-surface mb-4">🚨 Kata/Frasa Bermasalah</h3>
                    <div id="spam-words-list" class="flex flex-wrap gap-2">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>

                <!-- Recommendations -->
                <div class="bg-primary-fixed border border-primary rounded-lg p-6">
                    <h3 class="text-lg font-medium text-on-surface mb-3 flex items-center gap-2">
                        <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Rekomendasi Perbaikan
                    </h3>
                    <ul class="space-y-2 text-sm text-on-surface-variant" id="recommendations-list">
                        <li>✓ Hindari penggunaan huruf kapital berlebihan</li>
                        <li>✓ Kurangi penggunaan kata-kata pemicu spam</li>
                        <li>✓ Gunakan subjek yang deskriptif (10-50 karakter)</li>
                        <li>✓ Batasi penggunaan tanda seru (maksimal 2-3)</li>
                        <li>✓ Hindari URL shortened (bit.ly, goo.gl, dll)</li>
                        <li>✓ Jangan gunakan terlalu banyak link dalam satu email</li>
                    </ul>
                </div>

                <!-- Re-check Button -->
                <div class="text-center mt-8">
                    <button 
                        onclick="location.reload()"
                        class="bg-surface-container hover:bg-surface-container-high text-on-surface px-6 py-2 rounded-full font-medium transition-all duration-200 border border-outline"
                    >
                        Cek Email Lain
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Info Section -->
<section class="py-16 px-4 md:px-10 max-w-6xl mx-auto">
    <div class="grid md:grid-cols-2 gap-8">
        <div class="bg-surface rounded-lg p-6 border border-surface-variant">
            <h3 class="text-lg font-headline-md text-on-surface mb-4">✨ Parameter yang Dicek</h3>
            <ul class="space-y-2 text-sm text-on-surface-variant">
                <li>• Database 338+ kata spam (English & Indonesia)</li>
                <li>• Format subjek (ALL CAPS detection)</li>
                <li>• Tanda baca berlebihan</li>
                <li>• Panjang subjek dan body</li>
                <li>• URL shortened & suspicious links</li>
                <li>• Karakter khusus berlebihan</li>
                <li>• Angka dan simbol berlebihan</li>
                <li>• Huruf kapital di body</li>
                <li>• Email & nomor telepon suspicious</li>
                <li>• Hidden text & inline styles</li>
                <li>• Pengulangan kata berlebihan</li>
                <li>• Urgency & pressure tactics</li>
                <li>• HTML suspicious patterns</li>
                <li>• Content length analysis</li>
            </ul>
        </div>

        <div class="bg-surface rounded-lg p-6 border border-surface-variant">
            <h3 class="text-lg font-headline-md text-on-surface mb-4">💡 Tips Menghindari Spam</h3>
            <ul class="space-y-2 text-sm text-on-surface-variant">
                <li>• Gunakan subjek yang jelas dan relevan</li>
                <li>• Hindari kata-kata seperti "free", "winner", "urgent"</li>
                <li>• Jangan gunakan ALL CAPS</li>
                <li>• Batasi penggunaan tanda seru dan simbol</li>
                <li>• Gunakan URL lengkap, bukan shortened URL</li>
                <li>• Jangan masukkan terlalu banyak link</li>
                <li>• Pastikan rasio teks dan HTML seimbang</li>
                <li>• Hindari hidden text atau styling suspicious</li>
                <li>• Tulis email yang natural dan profesional</li>
                <li>• Test kirim ke Gmail/Outlook untuk validasi</li>
            </ul>
        </div>
    </div>
</section>

<script>
    document.getElementById('spam-checker-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const loading = document.getElementById('loading');
        const resultsArea = document.getElementById('results-area');
        const form = e.target;

        loading.classList.remove('hidden');
        resultsArea.classList.add('hidden');

        try {
            const response = await fetch('{{ route("spam-checker.analyze") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    subject: form.subject.value,
                    body: form.body.value
                })
            });

            const result = await response.json();
            
            // Update Score
            const scoreElement = document.getElementById('spam-score');
            scoreElement.classList.remove('text-primary', 'text-green-600', 'text-error', 'text-yellow-600');
            
            if (result.score >= 80) {
                scoreElement.classList.add('text-green-600');
                document.getElementById('score-badge').className = 'inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-green-100 text-green-800 border border-green-300';
                document.getElementById('score-icon').innerHTML = '✅';
                document.getElementById('score-text').innerText = 'Excellent - Safe';
            } else if (result.score >= 60) {
                scoreElement.classList.add('text-primary');
                document.getElementById('score-badge').className = 'inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-blue-100 text-blue-800 border border-blue-300';
                document.getElementById('score-icon').innerHTML = '✔️';
                document.getElementById('score-text').innerText = 'Good - Minor Issues';
            } else if (result.score >= 40) {
                scoreElement.classList.add('text-yellow-600');
                document.getElementById('score-badge').className = 'inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-800 border border-yellow-300';
                document.getElementById('score-icon').innerHTML = '⚠️';
                document.getElementById('score-text').innerText = 'Warning - Risk Detected';
            } else {
                scoreElement.classList.add('text-error');
                document.getElementById('score-badge').className = 'inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-red-100 text-red-800 border border-red-300';
                document.getElementById('score-icon').innerHTML = '❌';
                document.getElementById('score-text').innerText = 'Danger - High Risk';
            }
            
            scoreElement.innerText = `${result.score}/100`;
            
            // Update Statistics
            document.getElementById('total-issues').innerText = result.total_issues || 0;
            document.getElementById('spam-words-count').innerText = result.spam_words.length || 0;
            
            // Update Recommendation
            document.getElementById('recommendation-text').innerText = result.recommendation || '';
            
            // Detailed Results
            const detailedResults = document.getElementById('detailed-results');
            detailedResults.innerHTML = '';
            
            if (result.details && result.details.length > 0) {
                result.details.forEach(detail => {
                    const statusClass = {
                        'danger': 'bg-red-50 border-red-200 text-red-800',
                        'warning': 'bg-yellow-50 border-yellow-200 text-yellow-800',
                        'info': 'bg-blue-50 border-blue-200 text-blue-800'
                    }[detail.status] || 'bg-gray-50 border-gray-200 text-gray-800';
                    
                    const icon = {
                        'danger': '🔴',
                        'warning': '🟡',
                        'info': '🔵'
                    }[detail.status] || '⚪';
                    
                    detailedResults.innerHTML += `
                        <div class="border rounded-lg p-4 ${statusClass}">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span>${icon}</span>
                                        <h4 class="font-medium">${detail.category}</h4>
                                    </div>
                                    <p class="text-sm opacity-80">${detail.found}</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-bold">-${detail.penalty}</div>
                                    <div class="text-xs opacity-70">points</div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                detailedResults.innerHTML = `
                    <div class="border border-green-200 bg-green-50 rounded-lg p-4 text-green-800 text-center">
                        <span class="text-2xl">🎉</span>
                        <p class="mt-2">Tidak ada masalah terdeteksi! Email Anda terlihat sangat baik.</p>
                    </div>
                `;
            }
            
            // Spam Words List
            const spamWordsContainer = document.getElementById('spam-words-list');
            spamWordsContainer.innerHTML = '';
            
            if (result.spam_words.length > 0) {
                result.spam_words.forEach(word => {
                    spamWordsContainer.innerHTML += `
                        <span class="bg-error-container text-error px-3 py-1.5 rounded-full text-sm font-medium border border-error">
                            ${word}
                        </span>
                    `;
                });
            } else {
                spamWordsContainer.innerHTML = `
                    <span class="text-sm text-on-surface-variant italic">
                        ✅ Bagus! Tidak ditemukan kata atau frasa bermasalah.
                    </span>
                `;
            }

        } catch (error) {
            console.error("Error:", error);
            alert("Terjadi kesalahan saat menganalisis email. Silakan coba lagi.");
        }

        loading.classList.add('hidden');
        resultsArea.classList.remove('hidden');
        
        // Smooth scroll to results
        resultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
</script>
@endsection

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kurasi Aduan Judol AI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans antialiased text-gray-800">

    <nav class="bg-red-700 text-white p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold"><i class="fas fa-shield-alt mr-2"></i> Garuda Shield AI</h1>
            <p class="text-sm">Pembasmi Web Judol Otomatis</p>
        </div>
    </nav>

    <div class="container mx-auto mt-8 p-4">
        <div class="bg-white p-6 rounded-lg shadow-md mb-8 text-center">
            <h2 class="text-xl font-bold mb-4">Cari & Validasi Situs Meresahkan</h2>
            <p class="mb-4 text-gray-600">Sistem akan mencari web dengan kata kunci "gacor", menganalisis dengan AI Gemini, dan meng-capture bukti layar secara otomatis.</p>
            <button id="btn-scan" class="bg-red-600 hover:bg-red-800 text-white font-bold py-3 px-6 rounded-full transition duration-300">
                <i class="fas fa-search mr-2"></i> Mulai Scan & Validasi AI
            </button>
        </div>

        <!-- Loading State -->
        <div id="loading" class="hidden flex flex-col items-center justify-center my-10">
            <i class="fas fa-spinner fa-spin text-red-600 text-4xl mb-4"></i>
            <p class="text-lg font-semibold text-gray-700">AI sedang mencari dan memvalidasi... (Proses ini memakan waktu ±10 detik)</p>
        </div>

        <!-- Results Area -->
        <div id="results" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 hidden">
            <!-- Data akan dimuat disini oleh JavaScript -->
        </div>
    </div>

    <script>
        document.getElementById('btn-scan').addEventListener('click', function() {
            const btn = this;
            const loading = document.getElementById('loading');
            const resultsContainer = document.getElementById('results');

            // Reset State
            btn.disabled = true;
            btn.classList.add('opacity-50');
            loading.classList.remove('hidden');
            resultsContainer.innerHTML = '';
            resultsContainer.classList.add('hidden');

            // Panggil API Backend
            fetch('/proses')
                .then(response => response.json())
                .then(data => {
                    loading.classList.add('hidden');
                    resultsContainer.classList.remove('hidden');
                    btn.disabled = false;
                    btn.classList.remove('opacity-50');

                    if (data.status === 'success' && data.data.length > 0) {
                        data.data.forEach(item => {
                            const card = `
                                <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-red-200">
                                    <div class="relative">
                                        <img src="${item.screenshot}" alt="Screenshot Bukti" class="w-full h-48 object-cover border-b" onerror="this.src='https://via.placeholder.com/400x200?text=Screenshot+Gagal'">
                                        <span class="absolute top-2 right-2 bg-red-600 text-white text-xs font-bold px-2 py-1 rounded">POSITIF JUDOL</span>
                                    </div>
                                    <div class="p-4">
                                        <h3 class="font-bold text-lg mb-2 text-gray-900 line-clamp-2">${item.title}</h3>
                                        <p class="text-sm text-gray-600 mb-4 line-clamp-3">${item.snippet}</p>
                                        <div class="bg-gray-100 p-2 rounded mb-4 overflow-x-auto">
                                            <code class="text-xs text-red-600">${item.url}</code>
                                        </div>
                                        <button onclick="copyToClipboard('${item.url}')" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-2 px-4 rounded transition duration-200">
                                            <i class="fas fa-copy mr-1"></i> Salin URL untuk Dilaporkan
                                        </button>
                                    </div>
                                </div>
                            `;
                            resultsContainer.innerHTML += card;
                        });
                    } else if (data.status === 'success' && data.data.length === 0) {
                        resultsContainer.innerHTML = `<div class="col-span-full text-center p-8 bg-green-100 text-green-800 rounded-lg">AI tidak menemukan situs judi baru pada pencarian kali ini.</div>`;
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(error => {
                    loading.classList.add('hidden');
                    btn.disabled = false;
                    btn.classList.remove('opacity-50');
                    alert("Terjadi kesalahan jaringan atau server.");
                    console.error(error);
                });
        });

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert("URL berhasil disalin! Silahkan paste di form aduankonten.id");
            });
        }
    </script>
</body>
</html>

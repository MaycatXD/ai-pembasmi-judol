<?php
// Wajib return JSON
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0); // Matikan display error HTML agar JSON tidak rusak

// Ambil Key dari Environment Variable Vercel (Lebih Aman)
$google_api_key = getenv('GOOGLE_API_KEY');
$google_cx      = getenv('GOOGLE_CX');
$gemini_api_key = getenv('GEMINI_API_KEY');
$apiflash_key   = getenv('APIFLASH_KEY');

// Validasi jika key kosong (saat baru deploy)
if (empty($google_api_key) || empty($gemini_api_key) || empty($apiflash_key)) {
    echo json_encode(['status' => 'error', 'message' => 'API Keys belum disetting di Vercel Environment Variables.']);
    exit;
}

// Kata kunci spesifik agar lebih akurat memancing situs judol
$keywords =["situs gacor login", "slot gacor hari ini", "link gacor rtp", "agen gacor resmi"];
$query = urlencode($keywords[array_rand($keywords)]); // Pilih acak dari array agar hasil bervariasi setiap scan

// Limit num=3. Kenapa 3? Karena proses AI memakan waktu. Jika lebih dari 3, Vercel free tier (10 detik limit) akan Time-Out (Error 504).
$search_url = "https://www.googleapis.com/customsearch/v1?key={$google_api_key}&cx={$google_cx}&q={$query}&num=3";

// 1. Eksekusi Google Search
$ch = curl_init($search_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$search_response = curl_exec($ch);
curl_close($ch);

$search_data = json_decode($search_response, true);
$results = [];

if (isset($search_data['items'])) {
    foreach ($search_data['items'] as $item) {
        $url = $item['link'];
        $title = $item['title'];
        $snippet = $item['snippet'];

        // 2. Tanya AI (Gemini 1.5 Flash - Model tercepat dan terbaru)
        $ai_prompt = "Sebagai asisten satgas pemberantasan judi. Analisis teks berikut. Judul: '$title'. Deskripsi: '$snippet'. Apakah ini terindikasi mempromosikan judi online/slot/kasino? Jawab dengan format: 'YA' atau 'TIDAK' saja tanpa penjelasan.";
        
        $gemini_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $gemini_api_key;
        $ai_data =[
            "contents" => [["parts" => [["text" => $ai_prompt]]]]
        ];

        $ch2 = curl_init($gemini_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($ai_data));
        curl_setopt($ch2, CURLOPT_TIMEOUT, 5);
        $ai_response = curl_exec($ch2);
        curl_close($ch2);

        $ai_result = json_decode($ai_response, true);
        $jawaban_ai = trim($ai_result['candidates'][0]['content']['parts'][0]['text'] ?? 'TIDAK');

        // Jika AI mendeteksi ada kata "YA"
        if (strpos(strtoupper($jawaban_ai), 'YA') !== false) {
            
            // 3. Generate link Screenshot API (Kita oper eksekusi gambar ke browser klien agar server PHP ringan)
            // format=jpeg, width=1280, height=720, response_type=image, scroll_page=true
            $screenshot_url = "https://api.apiflash.com/v1/urltoimage?access_key={$apiflash_key}&url=" . urlencode($url) . "&format=jpeg&width=1280&height=720&response_type=image";
            
            $results[] =[
                'title' => $title,
                'url' => $url,
                'screenshot' => $screenshot_url,
                'snippet' => $snippet
            ];
        }
    }
    echo json_encode(['status' => 'success', 'data' => $results]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Tidak ada hasil, atau API Google Error/Limit Habis.']);
}
?>

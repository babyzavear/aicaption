<?php
header('Content-Type: application/json');

// Ambil data request
$data = json_decode(file_get_contents('php://input'), true);

$quotaFile = 'quota.txt';
$quotaLimit = 5; // batas kuota harian per IP
$today = date('Y-m-d');

// Ambil IP user
$userIp = $_SERVER['REMOTE_ADDR'];

// Load data quota dari file
$quotaData = file_exists($quotaFile) ? json_decode(file_get_contents($quotaFile), true) : [];

// Set default quota untuk IP hari ini
if (!isset($quotaData[$userIp][$today])) {
    $quotaData[$userIp][$today] = $quotaLimit;
}

// === 1. Jika request hanya cek kuota (tanpa productName) ===
if (!$data || !isset($data['productName'])) {
    echo json_encode([
        'success' => true,
        'quota' => $quotaData[$userIp][$today]
    ]);
    exit;
}

// === 2. Kalau kuota sudah habis ===
if ($quotaData[$userIp][$today] <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Kuota harian anda sudah habis',
        'quota' => 0
    ]);
    exit;
}

// === 3. Generate Caption ===
$basePrompt = "Tolong buatkan 5 variasi caption promosi yang menarik, persuasif, dan berfokus pada PENJUALAN untuk produk berikut:\n".
              "Nama Produk: ".$data['productName']."\n".
              "Deskripsi Produk: ".$data['productDesc']."\n".
              "Unique Selling Point: jelaskan kelebihan produk dibanding kompetitor\n".
              "Target Audience: calon pembeli yang sedang mencari solusi terkait produk ini\n".
              "Gaya Bahasa: ".$data['tone']." (misalnya formal, santai, friendly)\n".
              "Platform: ".$data['platform']." (sesuaikan dengan gaya caption di platform ini)\n".
              "Bahasa: ".$data['language']."\n".
              "Panjang Teks: ".$data['length']."\n".
              "Gunakan framework marketing seperti AIDA (Attention, Interest, Desire, Action) atau PAS (Problem, Agitate, Solution).\n".
              "Selalu tambahkan Call to Action yang jelas agar orang mau membeli.\n".
              "Pastikan caption mudah dipahami, emosional, dan bisa meningkatkan minat beli.\n\n".
              "⚠️ Sangat penting: Untuk setiap caption, tuliskan dalam format berikut (jangan ubah):\n".
              "[Caption teks disini]\n".
              "Hashtags: #tag1 #tag2 #tag3 #tag4 #tag5\n".
              "||\n".
              "Ulangi pola di atas untuk semua 5 caption.";

// === Panggil API sekali saja ===
$ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer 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'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'model' => 'gpt-4o-mini',
    'messages' => [['role' => 'user', 'content' => $basePrompt]],
    'temperature' => 0.8
]));

$response = curl_exec($ch);
if (curl_errno($ch)) {
    echo json_encode(['success' => false, 'error' => curl_error($ch)]);
    exit;
}
curl_close($ch);

$resData = json_decode($response, true);
$rawCaptions = $resData['choices'][0]['message']['content'] ?? 'Tidak ada hasil';

// === Pecah hasil jadi array ===
$captions = array_filter(array_map('trim', explode("||", $rawCaptions)));

// === 4. Kurangi kuota ===
$quotaData[$userIp][$today]--;
file_put_contents($quotaFile, json_encode($quotaData));

// === 5. Balikin hasil ===
echo json_encode([
    'success' => true,
    'captions' => array_values($captions), // biar index rapi 0,1,2..
    'quota' => $quotaData[$userIp][$today]
]);

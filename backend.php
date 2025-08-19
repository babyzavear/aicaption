<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$quotaFile = 'quota.txt';
$quotaLimit = 2;
$today = date('Y-m-d');
$quotaData = file_exists($quotaFile) ? json_decode(file_get_contents($quotaFile), true) : [];
$quotaData[$today] = $quotaData[$today] ?? $quotaLimit;

// Jika request POST JSON tidak ada productName, berarti cuma minta kuota
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['productName'])) {
    echo json_encode(['success' => true, 'quota' => $quotaData[$today]]);
    exit;
}

// Prompt untuk OpenRouter
$basePrompt = "Buat caption jualan untuk produk berikut:\n".
              "Nama Produk: ".$data['productName']."\n".
              "Deskripsi: ".$data['productDesc']."\n".
              "Gaya: ".$data['tone']."\n".
              "Platform: ".$data['platform']."\n".
              "Bahasa: ".$data['language']."\n".
              "Panjang teks: ".$data['length']."\n";

$captions = [];
for ($i = 0; $i < 5; $i++) {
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
    $caption = $resData['choices'][0]['message']['content'] ?? 'Tidak ada hasil';
    $captions[] = trim($caption);
}

// Kurangi kuota sekali saja
$quotaData[$today]--;
file_put_contents($quotaFile, json_encode($quotaData));

echo json_encode([
    'success' => true,
    'captions' => $captions,
    'quota' => $quotaData[$today]
]);

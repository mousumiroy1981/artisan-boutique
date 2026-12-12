<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($payload['message'] ?? '');

if ($userMessage === '') {
    echo json_encode(['reply' => 'Please type a message so I can assist you.', 'products' => []]);
    exit;
}

$products = $pdo->query("SELECT name, slug, price, stock, image_url, description FROM products LIMIT 25")->fetchAll();
$faqs = $pdo->query("SELECT keyword, question, answer FROM chatbot_faq")->fetchAll();

// Find up to 2 relevant products to show as visual mini-cards in chat
$matchedProducts = [];
$lower = strtolower($userMessage);
foreach ($products as $p) {
    if (str_contains($lower, 'gift') || str_contains($lower, 'popular') || str_contains($lower, 'show')
        || str_contains($lower, strtolower(strtok($p['name'], ' ')))) {
        $matchedProducts[] = [
            'name' => $p['name'],
            'slug' => $p['slug'],
            'price' => number_format((float)$p['price'], 0),
            'image_url' => $p['image_url']
        ];
        if (count($matchedProducts) >= 2) break;
    }
}

// Ask Google Gemini (model set in includes/settings.php)
if (!empty($geminiApiKey)) {
    $catalogText = "Products:\n";
    foreach ($products as $p) {
        $catalogText .= "- {$p['name']}: ₹" . number_format((float)$p['price'], 0) . " ({$p['stock']} in stock). {$p['description']}\n";
    }
    $faqText = "\nPolicies:\n";
    foreach ($faqs as $f) {
        $faqText .= "- {$f['question']}: {$f['answer']}\n";
    }

    $systemPrompt = "You are the friendly Artisan & Co. Assistant. Answer customer questions in 2 short sentences using only the catalog and policies below. Mention promo code " . COUPON_CODE . " (" . COUPON_PERCENT . "% off) and free shipping above " . formatPrice(FREE_SHIPPING_THRESHOLD) . " when relevant.\n\n" . $catalogText . $faqText;

    $url = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode(GEMINI_MODEL) . ":generateContent";
    $body = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => $userMessage]]]],
        'generationConfig' => ['temperature' => 0.5, 'maxOutputTokens' => 220]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        // The key goes in a header, not the URL, so it never appears in logs
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $geminiApiKey],
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_TIMEOUT => 15
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $res) {
        $json = json_decode($res, true);
        $reply = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($reply) {
            echo json_encode(['reply' => trim($reply), 'products' => $matchedProducts]);
            exit;
        }
    }
}

// Fallback to MySQL FAQ keyword matching
foreach ($faqs as $faq) {
    if (str_contains($lower, strtolower($faq['keyword']))) {
        echo json_encode(['reply' => $faq['answer'], 'products' => $matchedProducts]);
        exit;
    }
}

echo json_encode([
    'reply' => 'Sure! Here are some popular handmade items from our studio, or ask me about offers (' . COUPON_CODE . '), shipping, and order tracking.',
    'products' => array_slice(array_map(fn($p) => [
        'name' => $p['name'],
        'slug' => $p['slug'],
        'price' => number_format((float)$p['price'], 0),
        'image_url' => $p['image_url']
    ], $products), 0, 2)
]);

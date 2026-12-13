<?php
session_start();
require_once "config/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized request."
    ]);
    exit;
}

if (empty($_FILES['images']['name'][0])) {
    echo json_encode([
        "success" => false,
        "message" => "No images uploaded."
    ]);
    exit;
}

$api_key = get_setting($pdo, 'gemini_api_key');

if (empty($api_key)) {
    echo json_encode([
        "success" => false,
        "message" => "AI is not set up yet. The admin needs to add a Gemini API key in Settings."
    ]);
    exit;
}

$categories_stmt = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

$category_text = "";

foreach ($categories as $cat) {
    $category_text .= $cat['category_id'] . " = " . $cat['category_name'] . "\n";
}

$parts = [];

$prompt = "
Analyze the uploaded lost item images.

Return ONLY valid JSON with this structure:
{
  \"item_name\": \"\",
  \"item_description\": \"\",
  \"item_features\": \"\",
  \"item_color\": \"\",
  \"category_id\": \"\",
  \"ai_confidence\": 0
}

Available categories:
$category_text

Rules:
- category_id must be one of the available category IDs.
- item_name should be short and clear.
- item_description should describe the item in useful detail.
- item_features should include brand, model, visible marks, material, scratches, or unique features.
- item_color should be the main visible color.
- ai_confidence must be from 0 to 100.
";

$parts[] = [
    "text" => $prompt
];

$allowed = ['jpg', 'jpeg', 'png', 'webp'];

foreach ($_FILES['images']['tmp_name'] as $index => $tmp_name) {
    $name = $_FILES['images']['name'][$index];
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed) || !is_real_image($tmp_name)) {
        continue;
    }

    $mime = mime_content_type($tmp_name);
    $base64 = base64_encode(file_get_contents($tmp_name));

    $parts[] = [
        "inline_data" => [
            "mime_type" => $mime,
            "data" => $base64
        ]
    ];
}

$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $api_key;

$payload = [
    "contents" => [
        [
            "parts" => $parts
        ]
    ]
];

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode([
        "success" => false,
        "message" => "Gemini API connection failed."
    ]);
    exit;
}

$result = json_decode($response, true);
$text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

$text = trim($text);
$text = str_replace(["```json", "```"], "", $text);
$text = trim($text);

$data = json_decode($text, true);

if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "AI response could not be parsed.",
        "raw" => $text
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "item_name" => $data['item_name'] ?? '',
    "item_description" => $data['item_description'] ?? '',
    "item_features" => $data['item_features'] ?? '',
    "item_color" => $data['item_color'] ?? '',
    "category_id" => $data['category_id'] ?? '',
    "ai_confidence" => $data['ai_confidence'] ?? 0
]);
exit;
?>
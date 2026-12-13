<?php

function getPrimaryItemImage($pdo, $item_type, $item_id)
{
    $stmt = $pdo->prepare("
        SELECT image_path 
        FROM item_images
        WHERE item_type = ? AND item_id = ?
        ORDER BY is_primary DESC, image_id ASC
        LIMIT 1
    ");
    $stmt->execute([$item_type, $item_id]);
    return $stmt->fetchColumn();
}

function imageToGeminiPart($image_path)
{
    $full_path = __DIR__ . "/" . $image_path;

    if (empty($image_path) || !file_exists($full_path)) {
        return null;
    }

    $mime = mime_content_type($full_path);
    $base64 = base64_encode(file_get_contents($full_path));

    return [
        "inline_data" => [
            "mime_type" => $mime,
            "data" => $base64
        ]
    ];
}

function geminiCompareItems($api_key, $lost_item, $found_item, $lost_image, $found_image)
{

    $prompt = "
Compare this lost item with this found item and decide if they are likely the same item.

Return ONLY valid JSON:
{
  \"similarity_score\": 0,
  \"matched_features\": \"\"
}

Lost Item:
Name: {$lost_item['item_name']}
Description: {$lost_item['item_description']}
Features: {$lost_item['item_features']}
Color: {$lost_item['item_color']}
City: {$lost_item['lost_city']}
Location: {$lost_item['lost_location']}

Found Item:
Name: {$found_item['item_name']}
Description: {$found_item['item_description']}
Features: {$found_item['item_features']}
Color: {$found_item['item_color']}
City: {$found_item['found_city']}
Location: {$found_item['found_location']}

Rules:
- similarity_score must be from 0 to 100.
- Focus on item name, category, color, description, features, and images.
- matched_features should explain the shared details shortly.
";

    $parts = [
        ["text" => $prompt]
    ];

    $lost_part = imageToGeminiPart($lost_image);
    $found_part = imageToGeminiPart($found_image);

    if ($lost_part) {
        $parts[] = ["text" => "Lost item image:"];
        $parts[] = $lost_part;
    }

    if ($found_part) {
        $parts[] = ["text" => "Found item image:"];
        $parts[] = $found_part;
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
    curl_close($ch);

    $result = json_decode($response, true);
    $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

    $text = trim(str_replace(["```json", "```"], "", $text));
    $data = json_decode($text, true);

    if (!$data) {
        return null;
    }

    return [
        "similarity_score" => (float)($data['similarity_score'] ?? 0),
        "matched_features" => $data['matched_features'] ?? ''
    ];
}

function insertAiMatchIfValid($pdo, $lost_id, $found_id, $similarity_score, $matched_features)
{
    if ($similarity_score < 60) {
        return;
    }

    // check existing match
    $check = $pdo->prepare("
        SELECT match_id 
        FROM match_results 
        WHERE lost_id = ? AND found_id = ?
        LIMIT 1
    ");
    $check->execute([$lost_id, $found_id]);

    if ($check->fetch()) {
        return;
    }

    // insert match
    $stmt = $pdo->prepare("
        INSERT INTO match_results
        (lost_id, found_id, similarity_score, matched_features, match_status, matched_by, matched_at)
        VALUES (?, ?, ?, ?, 'Suggested', 'AI', NOW())
    ");

    $stmt->execute([
        $lost_id,
        $found_id,
        $similarity_score,
        $matched_features
    ]);

    $match_id = $pdo->lastInsertId();

    // get owners
    $owners = $pdo->prepare("
        SELECT 
            li.user_id AS lost_owner,
            fi.user_id AS found_owner,
            li.item_name AS lost_name,
            fi.item_name AS found_name
        FROM lost_items li
        JOIN found_items fi ON fi.found_id = ?
        WHERE li.lost_id = ?
        LIMIT 1
    ");
    $owners->execute([$found_id, $lost_id]);
    $data = $owners->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        return;
    }

    // notification content
    $title = "New Match Found";
    $message = "We found a possible match between your items: \"" 
        . $data['lost_name'] . "\" and \"" . $data['found_name'] . "\".";

    $notify = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, related_match_id, title, message, is_read, created_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ");

    // notify lost owner
    if (!empty($data['lost_owner'])) {
        $notify->execute([
            $data['lost_owner'],
            $match_id,
            $title,
            $message
        ]);
    }

    // notify found owner
    if (!empty($data['found_owner']) && $data['found_owner'] != $data['lost_owner']) {
        $notify->execute([
            $data['found_owner'],
            $match_id,
            $title,
            $message
        ]);
    }
}
function aiMatchNewLostItem($pdo, $lost_id)
{
    // No Gemini key saved by the admin: skip AI matching
    $api_key = get_setting($pdo, 'gemini_api_key');

    if (empty($api_key)) {
        return;
    }

    $lost_stmt = $pdo->prepare("
        SELECT * 
        FROM lost_items 
        WHERE lost_id = ?
        LIMIT 1
    ");
    $lost_stmt->execute([$lost_id]);
    $lost_item = $lost_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lost_item) {
        return;
    }

    $found_stmt = $pdo->prepare("
        SELECT * 
        FROM found_items
        WHERE status IN ('Open', 'Matched')
        AND category_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $found_stmt->execute([$lost_item['category_id']]);
    $found_items = $found_stmt->fetchAll(PDO::FETCH_ASSOC);

    $lost_image = getPrimaryItemImage($pdo, 'Lost', $lost_id);

    foreach ($found_items as $found_item) {
        $found_image = getPrimaryItemImage($pdo, 'Found', $found_item['found_id']);

        $result = geminiCompareItems($api_key, $lost_item, $found_item, $lost_image, $found_image);

        if (!$result) {
            continue;
        }

        insertAiMatchIfValid(
            $pdo,
            $lost_id,
            $found_item['found_id'],
            $result['similarity_score'],
            $result['matched_features']
        );
    }
}

function aiMatchNewFoundItem($pdo, $found_id)
{
    // No Gemini key saved by the admin: skip AI matching
    $api_key = get_setting($pdo, 'gemini_api_key');

    if (empty($api_key)) {
        return;
    }

    $found_stmt = $pdo->prepare("
        SELECT * 
        FROM found_items 
        WHERE found_id = ?
        LIMIT 1
    ");
    $found_stmt->execute([$found_id]);
    $found_item = $found_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found_item) {
        return;
    }

    $lost_stmt = $pdo->prepare("
        SELECT * 
        FROM lost_items
        WHERE status IN ('Open', 'Matched')
        AND category_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $lost_stmt->execute([$found_item['category_id']]);
    $lost_items = $lost_stmt->fetchAll(PDO::FETCH_ASSOC);

    $found_image = getPrimaryItemImage($pdo, 'Found', $found_id);

    foreach ($lost_items as $lost_item) {
        $lost_image = getPrimaryItemImage($pdo, 'Lost', $lost_item['lost_id']);

        $result = geminiCompareItems($api_key, $lost_item, $found_item, $lost_image, $found_image);

        if (!$result) {
            continue;
        }

        insertAiMatchIfValid(
            $pdo,
            $lost_item['lost_id'],
            $found_id,
            $result['similarity_score'],
            $result['matched_features']
        );
    }
}
?>
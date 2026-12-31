if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    if (!is_array($input) || empty($input)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'No settings received'
        ]);
    }

    foreach ($input as $key => $val) {
        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");

        $stmt->execute([$key, strval($val)]);
    }

    sendJsonResponse([
        'success' => true,
        'message' => 'Settings saved successfully!'
    ]);
}
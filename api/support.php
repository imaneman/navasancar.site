<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") { exit(0); }

$dataFile = __DIR__ . "/storage_data.json";
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode(["tickets" => [], "orders" => []], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

$db = json_decode(file_get_contents($dataFile), true);
if (!is_array($db)) { $db = ["tickets" => [], "orders" => []]; }

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (isset($_GET["all"])) { echo json_encode($db, JSON_UNESCAPED_UNICODE); exit; }
    if (isset($_GET["code"])) {
        $code = strtoupper(trim($_GET["code"]));
        foreach ($db["tickets"] as $t) {
            if (strtoupper($t["code"]) === $code) { echo json_encode(["ticket" => $t], JSON_UNESCAPED_UNICODE); exit; }
        }
        echo json_encode(["ticket" => null], JSON_UNESCAPED_UNICODE); exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true);
    $action = $input["action"] ?? "";

    if ($action === "create_ticket") {
        array_unshift($db["tickets"], [
            "code" => $input["code"] ?? ("VEC-" . rand(100000, 999999)),
            "name" => htmlspecialchars($input["name"] ?? ""),
            "contact" => htmlspecialchars($input["contact"] ?? ""),
            "platform" => htmlspecialchars($input["platform"] ?? "android"),
            "message" => htmlspecialchars($input["message"] ?? ""),
            "reply" => "",
            "status" => "در انتظار بررسی",
            "createdAt" => date("Y-m-d H:i")
        ]);
        file_put_contents($dataFile, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(["ok" => true], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($action === "reply_ticket") {
        $code = strtoupper(trim($input["code"] ?? ""));
        foreach ($db["tickets"] as &$t) {
            if (strtoupper($t["code"]) === $code) {
                $t["reply"] = htmlspecialchars($input["reply"] ?? "");
                $t["status"] = "پاسخ داده شده";
            }
        }
        file_put_contents($dataFile, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(["ok" => true], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($action === "create_order") {
        array_unshift($db["orders"], [
            "code" => htmlspecialchars($input["code"] ?? ""),
            "plan" => htmlspecialchars($input["plan"] ?? ""),
            "price" => htmlspecialchars($input["price"] ?? ""),
            "mobile" => htmlspecialchars($input["mobile"] ?? ""),
            "date" => date("Y-m-d H:i"),
            "status" => "تایید شده"
        ]);
        file_put_contents($dataFile, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(["ok" => true], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($action === "update_config") {
        $cfgFile = __DIR__ . "/app-config.json";
        if (file_exists($cfgFile)) {
            $cfg = json_decode(file_get_contents($cfgFile), true);
            if (!empty($input["notice"])) $cfg["live_notice"] = $input["notice"];
            if (!empty($input["version"])) $cfg["latest_android_version"] = $input["version"];
            file_put_contents($cfgFile, json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
        echo json_encode(["ok" => true], JSON_UNESCAPED_UNICODE); exit;
    }
}

<?php
/**
 * ============================================================
 *  URL Shortener API
 *  Author  : Anesh Raj S/O Agilan
 *  Stack   : PHP · MySQL
 *  About   : Submit a long URL → get a short code back.
 *            Tracks click count per link. Clean REST API.
 * ============================================================
 */

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once "db.php";

$method = $_SERVER["REQUEST_METHOD"];
$uri    = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$parts  = explode("/", trim($uri, "/"));
// e.g. /api/shorten → ["api","shorten"]
$base   = $parts[0] ?? "";
$action = $parts[1] ?? "";
$param  = $parts[2] ?? "";

// ── Route: GET / ─────────────────────────────────────────────
if ($method === "GET" && $uri === "/") {
    echo json_encode([
        "api"     => "URL Shortener API",
        "author"  => "Anesh Raj",
        "version" => "1.0.0",
        "endpoints" => [
            "POST /api/shorten"         => "Create short URL",
            "GET  /api/urls"            => "List all URLs",
            "GET  /api/url/{code}"      => "Get URL details",
            "GET  /go/{code}"           => "Redirect to original URL",
            "DELETE /api/url/{code}"    => "Delete a short URL",
            "GET  /api/stats"           => "Overall statistics"
        ]
    ], JSON_PRETTY_PRINT);
    exit;
}

// ── Route: POST /api/shorten ─────────────────────────────────
if ($method === "POST" && $base === "api" && $action === "shorten") {
    $body        = json_decode(file_get_contents("php://input"), true);
    $original    = trim($body["url"] ?? "");
    $custom_code = trim($body["custom_code"] ?? "");

    if (empty($original)) {
        http_response_code(400);
        echo json_encode(["error" => "url is required"]);
        exit;
    }

    if (!filter_var($original, FILTER_VALIDATE_URL)) {
        http_response_code(422);
        echo json_encode(["error" => "Invalid URL format"]);
        exit;
    }

    // Check if URL already shortened
    $stmt = $pdo->prepare("SELECT * FROM urls WHERE original_url = ?");
    $stmt->execute([$original]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        echo json_encode([
            "message"    => "URL already shortened",
            "short_code" => $existing["short_code"],
            "short_url"  => base_url() . "/go/" . $existing["short_code"],
            "clicks"     => (int)$existing["click_count"],
            "created_at" => $existing["created_at"]
        ]);
        exit;
    }

    // Generate or validate custom code
    if (!empty($custom_code)) {
        if (!preg_match('/^[a-zA-Z0-9_-]{3,12}$/', $custom_code)) {
            http_response_code(422);
            echo json_encode(["error" => "Custom code must be 3-12 alphanumeric characters"]);
            exit;
        }
        $stmt2 = $pdo->prepare("SELECT id FROM urls WHERE short_code = ?");
        $stmt2->execute([$custom_code]);
        if ($stmt2->fetch()) {
            http_response_code(409);
            echo json_encode(["error" => "Custom code already taken"]);
            exit;
        }
        $code = $custom_code;
    } else {
        $code = generate_code();
    }

    $stmt3 = $pdo->prepare(
        "INSERT INTO urls (original_url, short_code, created_at) VALUES (?, ?, NOW())"
    );
    $stmt3->execute([$original, $code]);

    http_response_code(201);
    echo json_encode([
        "message"    => "Short URL created",
        "short_code" => $code,
        "short_url"  => base_url() . "/go/" . $code,
        "original"   => $original,
        "clicks"     => 0
    ]);
    exit;
}

// ── Route: GET /go/{code} — Redirect ─────────────────────────
if ($method === "GET" && $base === "go" && !empty($action)) {
    $code = $action;
    $stmt = $pdo->prepare("SELECT * FROM urls WHERE short_code = ?");
    $stmt->execute([$code]);
    $row  = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(["error" => "Short URL not found"]);
        exit;
    }

    // Log the click
    $ip        = $_SERVER["REMOTE_ADDR"] ?? "unknown";
    $useragent = $_SERVER["HTTP_USER_AGENT"] ?? "unknown";
    $pdo->prepare("INSERT INTO clicks (url_id, ip_address, user_agent, clicked_at) VALUES (?,?,?,NOW())")
        ->execute([$row["id"], $ip, $useragent]);

    // Increment counter
    $pdo->prepare("UPDATE urls SET click_count = click_count + 1 WHERE id = ?")
        ->execute([$row["id"]]);

    header("Location: " . $row["original_url"], true, 302);
    exit;
}

// ── Route: GET /api/urls ─────────────────────────────────────
if ($method === "GET" && $base === "api" && $action === "urls") {
    $limit  = min((int)($_GET["limit"]  ?? 20), 100);
    $offset = (int)($_GET["offset"] ?? 0);
    $stmt   = $pdo->prepare(
        "SELECT short_code, original_url, click_count, created_at FROM urls ORDER BY created_at DESC LIMIT ? OFFSET ?"
    );
    $stmt->execute([$limit, $offset]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = $pdo->query("SELECT COUNT(*) FROM urls")->fetchColumn();

    $urls = array_map(fn($r) => [
        "short_code"  => $r["short_code"],
        "short_url"   => base_url() . "/go/" . $r["short_code"],
        "original"    => $r["original_url"],
        "clicks"      => (int)$r["click_count"],
        "created_at"  => $r["created_at"]
    ], $rows);

    echo json_encode(["total" => (int)$total, "limit" => $limit, "offset" => $offset, "urls" => $urls]);
    exit;
}

// ── Route: GET /api/url/{code} ───────────────────────────────
if ($method === "GET" && $base === "api" && $action === "url" && !empty($param)) {
    $stmt = $pdo->prepare("SELECT * FROM urls WHERE short_code = ?");
    $stmt->execute([$param]);
    $row  = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) { http_response_code(404); echo json_encode(["error"=>"Not found"]); exit; }

    $clicks_stmt = $pdo->prepare(
        "SELECT clicked_at, ip_address FROM clicks WHERE url_id = ? ORDER BY clicked_at DESC LIMIT 10"
    );
    $clicks_stmt->execute([$row["id"]]);

    echo json_encode([
        "short_code"   => $row["short_code"],
        "short_url"    => base_url() . "/go/" . $row["short_code"],
        "original"     => $row["original_url"],
        "total_clicks" => (int)$row["click_count"],
        "created_at"   => $row["created_at"],
        "recent_clicks"=> $clicks_stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);
    exit;
}

// ── Route: DELETE /api/url/{code} ────────────────────────────
if ($method === "DELETE" && $base === "api" && $action === "url" && !empty($param)) {
    $stmt = $pdo->prepare("DELETE FROM urls WHERE short_code = ?");
    $stmt->execute([$param]);
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Short URL not found"]);
        exit;
    }
    echo json_encode(["message" => "Deleted successfully", "code" => $param]);
    exit;
}

// ── Route: GET /api/stats ────────────────────────────────────
if ($method === "GET" && $base === "api" && $action === "stats") {
    $total_urls   = $pdo->query("SELECT COUNT(*) FROM urls")->fetchColumn();
    $total_clicks = $pdo->query("SELECT SUM(click_count) FROM urls")->fetchColumn();
    $top          = $pdo->query(
        "SELECT short_code, original_url, click_count FROM urls ORDER BY click_count DESC LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "total_urls"       => (int)$total_urls,
        "total_clicks"     => (int)$total_clicks,
        "avg_clicks_per_url" => $total_urls > 0 ? round($total_clicks / $total_urls, 1) : 0,
        "top_5_links"      => $top
    ]);
    exit;
}

// ── 404 fallback ─────────────────────────────────────────────
http_response_code(404);
echo json_encode(["error" => "Endpoint not found", "docs" => "GET /"]);

// ── Helpers ──────────────────────────────────────────────────
function generate_code(int $length = 6): string {
    global $pdo;
    $chars = "abcdefghijkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789";
    do {
        $code = "";
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $exists = $pdo->prepare("SELECT id FROM urls WHERE short_code=?");
        $exists->execute([$code]);
    } while ($exists->fetch());
    return $code;
}

function base_url(): string {
    $proto = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    return $proto . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost");
}

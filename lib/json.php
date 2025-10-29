<?php
// lib/json.php
declare(strict_types=1);

/**
 * Send a JSON response and exit.
 * @param int   $status  HTTP status code (e.g., 200, 400, 500)
 * @param array $payload JSON-serializable array
 */
function json_send(int $status, array $payload = []): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        // Allow CORS for local dev; adjust as needed or remove in prod:
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
            header('Vary: Origin');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Convenience: 200 OK with payload (will include ok: true).
 */
function json_ok(array $payload = []): void {
    json_send(200, array_merge(['ok' => true], $payload));
}

/**
 * Convenience: 400 Bad Request with message + optional error details.
 */
function json_bad_request(string $message, array $errors = []): void {
    json_send(400, ['ok' => false, 'error' => $message, 'details' => $errors]);
}

/**
 * Convenience: 405 Method Not Allowed (with allowed methods listed).
 */
function json_method_not_allowed(array $allowed = ['POST']): void {
    if (!headers_sent()) {
        header('Allow: ' . implode(', ', $allowed));
    }
    json_send(405, ['ok' => false, 'error' => 'Method not allowed', 'allowed' => $allowed]);
}

/**
 * Convenience: 500 Internal Server Error with optional driver errors.
 */
function json_server_error(string $message = 'Internal server error', array $details = []): void {
    json_send(500, ['ok' => false, 'error' => $message, 'details' => $details]);
}

/**
 * Read and decode JSON body strictly. Returns associative array.
 * If body is empty/invalid, responds 400 and exits.
 */
function json_read_body(): array {
    // Handle CORS preflight quickly
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        json_send(204, []); // No Content
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        json_bad_request('Empty request body (expected JSON)');
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_bad_request('Invalid JSON body');
    }

    return $data;
}

/**
 * Helper to safely fetch a key from an array (assoc) with default.
 * @param array  $src
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function json_get(array $src, string $key, $default = null) {
    return array_key_exists($key, $src) ? $src[$key] : $default;
}

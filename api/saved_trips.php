<?php
declare(strict_types=1);

/**
 * Custom PHP + Object-Oriented MySQLi RESTful JSON API (BIT21503 Ch. 6)
 * Resource: Trip Bucket List (saved_trips)
 *
 * Endpoints (session-authenticated):
 *   GET    api/saved_trips.php              -> 200 OK (all saved trips for logged-in user)
 *   GET    api/saved_trips.php?id={id}      -> 200 OK / 404 Not Found
 *   POST   api/saved_trips.php              -> 201 Created / 400 Bad Request / 404 Not Found
 *   PUT    api/saved_trips.php?id={id}      -> 200 OK / 400 Bad Request / 404 Not Found
 *   DELETE api/saved_trips.php?id={id}      -> 204 No Content / 400 Bad Request / 404 Not Found
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
ensure_session();

/**
 * Send a JSON response with an explicit HTTP status code and exit.
 */
function send_json(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Decode JSON request body safely.
 *
 * @return array<string, mixed>|null
 */
function parse_json_input(): ?array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

// Enforce authenticated session for every API operation
if (!is_logged_in()) {
    send_json(401, [
        'error' => 'Unauthorized. Please log in to access your Trip Planner.',
    ]);
}

require_once __DIR__ . '/../config/db.php';

$userId = (int) current_user_id();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

/**
 * Format a joined saved_trips row consistently for JSON output.
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function format_saved_trip_row(array $row): array
{
    return [
        'saved_id' => (int) $row['saved_id'],
        'post_id' => (int) $row['post_id'],
        'trip_note' => (string) ($row['trip_note'] ?? ''),
        'saved_at' => (string) $row['created_at'],
        'title' => (string) $row['title'],
        'location_name' => (string) $row['location_name'],
        'state' => (string) $row['state'],
        'est_budget' => (float) $row['est_budget'],
        'duration_days' => (int) $row['duration_days'],
        'cover_image' => safe_image_path((string) $row['cover_image']),
        'category_name' => (string) $row['category_name'],
    ];
}

// ----------------------------------------------------------------------------
// GET — Read saved trips for the logged-in user
// ----------------------------------------------------------------------------
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $savedIdRaw = (string) $_GET['id'];
        if (!ctype_digit($savedIdRaw) || (int) $savedIdRaw <= 0) {
            send_json(400, ['error' => 'Invalid saved trip ID parameter.']);
        }

        $savedId = (int) $savedIdRaw;
        $stmt = $conn->prepare(
            'SELECT st.saved_id, st.post_id, st.trip_note, st.created_at,
                    p.title, p.location_name, p.state, p.est_budget, p.duration_days, p.cover_image,
                    c.name AS category_name
             FROM saved_trips st
             INNER JOIN posts p ON st.post_id = p.post_id
             INNER JOIN categories c ON p.category_id = c.category_id
             WHERE st.saved_id = ? AND st.user_id = ?
             LIMIT 1'
        );
        $stmt->bind_param('ii', $savedId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            send_json(404, ['error' => 'Saved trip not found.']);
        }

        send_json(200, ['trip' => format_saved_trip_row($row)]);
    }

    $stmt = $conn->prepare(
        'SELECT st.saved_id, st.post_id, st.trip_note, st.created_at,
                p.title, p.location_name, p.state, p.est_budget, p.duration_days, p.cover_image,
                c.name AS category_name
         FROM saved_trips st
         INNER JOIN posts p ON st.post_id = p.post_id
         INNER JOIN categories c ON p.category_id = c.category_id
         WHERE st.user_id = ?
         ORDER BY st.created_at DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    $trips = [];
    while ($row = $res->fetch_assoc()) {
        $trips[] = format_saved_trip_row($row);
    }
    $stmt->close();

    send_json(200, [
        'count' => count($trips),
        'trips' => $trips,
    ]);
}

// ----------------------------------------------------------------------------
// POST — Save a destination to the logged-in user's Trip Planner (201 Created)
// ----------------------------------------------------------------------------
if ($method === 'POST') {
    $body = parse_json_input();
    if ($body === null) {
        send_json(400, ['error' => 'Invalid JSON request body.']);
    }

    $postId = isset($body['post_id']) && is_numeric($body['post_id']) ? (int) $body['post_id'] : 0;
    $tripNote = trim((string) ($body['trip_note'] ?? ''));

    if ($postId <= 0) {
        send_json(400, ['error' => 'A valid post_id is required.']);
    }

    if (mb_strlen($tripNote) > 255) {
        send_json(400, ['error' => 'Trip note must be 255 characters or fewer.']);
    }

    // Verify destination post exists
    $postStmt = $conn->prepare('SELECT post_id FROM posts WHERE post_id = ? LIMIT 1');
    $postStmt->bind_param('i', $postId);
    $postStmt->execute();
    $postExists = $postStmt->get_result()->fetch_assoc();
    $postStmt->close();

    if (!$postExists) {
        send_json(404, ['error' => 'Destination post not found.']);
    }

    // Prevent duplicate entries cleanly (matches UNIQUE(user_id, post_id))
    $dupStmt = $conn->prepare(
        'SELECT saved_id FROM saved_trips WHERE user_id = ? AND post_id = ? LIMIT 1'
    );
    $dupStmt->bind_param('ii', $userId, $postId);
    $dupStmt->execute();
    $existing = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($existing) {
        send_json(400, [
            'error' => 'This destination is already saved in your Trip Planner.',
            'saved_id' => (int) $existing['saved_id'],
        ]);
    }

    $insertStmt = $conn->prepare(
        'INSERT INTO saved_trips (user_id, post_id, trip_note) VALUES (?, ?, ?)'
    );
    $insertStmt->bind_param('iis', $userId, $postId, $tripNote);
    $insertStmt->execute();
    $newSavedId = (int) $conn->insert_id;
    $insertStmt->close();

    // Return full joined trip object along with saved_id for immediate client rendering
    $fetchStmt = $conn->prepare(
        'SELECT st.saved_id, st.post_id, st.trip_note, st.created_at,
                p.title, p.location_name, p.state, p.est_budget, p.duration_days, p.cover_image,
                c.name AS category_name
         FROM saved_trips st
         INNER JOIN posts p ON st.post_id = p.post_id
         INNER JOIN categories c ON p.category_id = c.category_id
         WHERE st.saved_id = ? AND st.user_id = ?
         LIMIT 1'
    );
    $fetchStmt->bind_param('ii', $newSavedId, $userId);
    $fetchStmt->execute();
    $createdRow = $fetchStmt->get_result()->fetch_assoc();
    $fetchStmt->close();

    send_json(201, [
        'message' => 'Destination added to your Trip Planner.',
        'saved_id' => $newSavedId,
        'trip' => $createdRow ? format_saved_trip_row($createdRow) : null,
    ]);
}

// ----------------------------------------------------------------------------
// PUT — Update personal trip_note with user_id ownership check (200 OK)
// ----------------------------------------------------------------------------
if ($method === 'PUT') {
    $savedIdRaw = (string) ($_GET['id'] ?? '');
    if (!ctype_digit($savedIdRaw) || (int) $savedIdRaw <= 0) {
        send_json(400, ['error' => 'A valid query parameter ?id={saved_id} is required.']);
    }
    $savedId = (int) $savedIdRaw;

    $body = parse_json_input();
    if ($body === null || !array_key_exists('trip_note', $body) || !is_string($body['trip_note'])) {
        send_json(400, ['error' => 'JSON body must include a string "trip_note" field.']);
    }

    $tripNote = trim($body['trip_note']);
    if (mb_strlen($tripNote) > 255) {
        send_json(400, ['error' => 'Trip note must be 255 characters or fewer.']);
    }

    // Ownership check before updating
    $checkStmt = $conn->prepare(
        'SELECT saved_id FROM saved_trips WHERE saved_id = ? AND user_id = ? LIMIT 1'
    );
    $checkStmt->bind_param('ii', $savedId, $userId);
    $checkStmt->execute();
    $owned = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if (!$owned) {
        send_json(404, ['error' => 'Saved trip not found or does not belong to your account.']);
    }

    $updateStmt = $conn->prepare(
        'UPDATE saved_trips SET trip_note = ? WHERE saved_id = ? AND user_id = ?'
    );
    $updateStmt->bind_param('sii', $tripNote, $savedId, $userId);
    $updateStmt->execute();
    $updateStmt->close();

    send_json(200, [
        'message' => 'Trip note updated successfully.',
        'saved_id' => $savedId,
        'trip_note' => $tripNote,
    ]);
}

// ----------------------------------------------------------------------------
// DELETE — Remove saved trip with user_id ownership check (204 No Content)
// ----------------------------------------------------------------------------
if ($method === 'DELETE') {
    $savedIdRaw = (string) ($_GET['id'] ?? '');
    if (!ctype_digit($savedIdRaw) || (int) $savedIdRaw <= 0) {
        send_json(400, ['error' => 'A valid query parameter ?id={saved_id} is required.']);
    }
    $savedId = (int) $savedIdRaw;

    $deleteStmt = $conn->prepare(
        'DELETE FROM saved_trips WHERE saved_id = ? AND user_id = ?'
    );
    $deleteStmt->bind_param('ii', $savedId, $userId);
    $deleteStmt->execute();
    $affected = $deleteStmt->affected_rows;
    $deleteStmt->close();

    if ($affected <= 0) {
        send_json(404, ['error' => 'Saved trip not found or does not belong to your account.']);
    }

    http_response_code(204);
    exit;
}

header('Allow: GET, POST, PUT, DELETE');
send_json(405, ['error' => 'Method not allowed. Supported methods: GET, POST, PUT, DELETE.']);

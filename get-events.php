<?php
session_start();
require_once 'core/dbConfig.php';

if (!isset($_SESSION['user_id'])) { http_response_code(403); exit(); }

$sql = "SELECT id, title, event_date as start, description FROM Calendar_Events ORDER BY event_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$formatted_events = [];
foreach ($events as $event) {
    $formatted_events[] = [
        'title' => $event['title'], // Ibalik ang title para sa Full Calendar
        'start' => $event['start'],
        'extendedProps' => [
            'tooltip' => $event['title'] . ': ' . $event['description']
        ]
    ];
}

header('Content-Type: application/json');
echo json_encode($formatted_events);
?>

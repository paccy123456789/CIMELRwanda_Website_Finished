<?php
require_once 'db.php';

// Simulate the logic in dashboard.php
$events_list = [];
try {
    $events_list = $pdo->query('SELECT * FROM events ORDER BY start_date ASC')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    echo "Error fetching events: " . $e->getMessage() . "\n";
}

echo "Events Count: " . count($events_list) . "\n";
print_r($events_list);

$upcoming_events = array_filter($events_list, function($e) {
    $eventTime = strtotime($e['start_date']);
    $todayTime = strtotime('today');
    echo "Event: " . $e['title'] . " Start: " . $e['start_date'] . " ($eventTime) vs Today: " . date('Y-m-d H:i:s', $todayTime) . " ($todayTime)\n";
    return $eventTime >= $todayTime;
});

echo "Upcoming Count: " . count($upcoming_events) . "\n";
print_r($upcoming_events);

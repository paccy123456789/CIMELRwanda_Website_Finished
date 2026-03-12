<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'events'");
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "Table 'events' exists.\n";
        $stmt = $pdo->query("SELECT * FROM events");
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Count: " . count($events) . "\n";
        print_r($events);
    } else {
        echo "Table 'events' does NOT exist.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

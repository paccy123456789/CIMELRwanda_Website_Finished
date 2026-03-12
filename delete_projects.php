<?php
require_once 'db.php';
try {
    // Delete all projects to clean up "default" data
    $stmt = $pdo->exec("DELETE FROM projects");
    echo "Deleted " . $stmt . " projects.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

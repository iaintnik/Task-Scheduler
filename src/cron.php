<?php
require_once 'functions.php';

// Log the execution
$log_message = "[" . date('Y-m-d H:i:s') . "] CRON job executed\n";

try {
    // Check if there are pending tasks
    $pending_tasks = getPendingTasks();
    
    if (empty($pending_tasks)) {
        $log_message .= "[" . date('Y-m-d H:i:s') . "] No pending tasks found. Skipping email reminders.\n";
    } else {
        // Get verified subscribers
        $subscribers = getVerifiedSubscribers();
        
        if (empty($subscribers)) {
            $log_message .= "[" . date('Y-m-d H:i:s') . "] No verified subscribers found. Skipping email reminders.\n";
        } else {
            // Send reminders
            $result = sendTaskReminders();
            
            if ($result) {
                $log_message .= "[" . date('Y-m-d H:i:s') . "] Task reminders sent successfully to " . count($subscribers) . " subscribers.\n";
                $log_message .= "[" . date('Y-m-d H:i:s') . "] Pending tasks count: " . count($pending_tasks) . "\n";
            } else {
                $log_message .= "[" . date('Y-m-d H:i:s') . "] Failed to send task reminders.\n";
            }
        }
    }
    
} catch (Exception $e) {
    $log_message .= "[" . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n";
}

// Write to log file
file_put_contents('cron.log', $log_message, FILE_APPEND | LOCK_EX);

// Output for debugging (when run manually)
if (php_sapi_name() === 'cli') {
    echo $log_message;
}
?>
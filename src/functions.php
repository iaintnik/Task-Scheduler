<?php

// Configuration - Update this with your actual domain
define('BASE_URL', 'http://localhost'); // Change this to your actual domain

function addTask($task_name) {
    $task_name = trim($task_name);
    if (empty($task_name)) {
        return false;
    }
    
    $tasks = getAllTasks();
    
    // Check for duplicate tasks
    foreach ($tasks as $task) {
        if (strcasecmp($task['name'], $task_name) === 0) {
            return false; // Duplicate task found
        }
    }
    
    // Generate new task ID
    $task_id = count($tasks) > 0 ? max(array_column($tasks, 'id')) + 1 : 1;
    
    $new_task = [
        'id' => $task_id,
        'name' => $task_name,
        'completed' => false,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $tasks[] = $new_task;
    
    file_put_contents('tasks.txt', json_encode($tasks, JSON_PRETTY_PRINT));
    return true;
}

function getAllTasks() {
    if (!file_exists('tasks.txt')) {
        return [];
    }
    
    $content = file_get_contents('tasks.txt');
    $tasks = json_decode($content, true);
    
    return is_array($tasks) ? $tasks : [];
}

function markTaskAsCompleted($task_id, $is_completed) {
    $tasks = getAllTasks();
    
    foreach ($tasks as &$task) {
        if ($task['id'] == $task_id) {
            $task['completed'] = (bool)$is_completed;
            file_put_contents('tasks.txt', json_encode($tasks, JSON_PRETTY_PRINT));
            return true;
        }
    }
    
    return false;
}

function deleteTask($task_id) {
    $tasks = getAllTasks();
    
    foreach ($tasks as $key => $task) {
        if ($task['id'] == $task_id) {
            unset($tasks[$key]);
            $tasks = array_values($tasks); // Re-index array
            file_put_contents('tasks.txt', json_encode($tasks, JSON_PRETTY_PRINT));
            return true;
        }
    }
    
    return false;
}

function generateVerificationCode() {
    return sprintf("%06d", mt_rand(100000, 999999));
}

function getBaseUrl() {
    // When running from web request
    if (isset($_SERVER['HTTP_HOST'])) {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        return $protocol . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
    }
    // When running from cron job or CLI
    return rtrim(BASE_URL, '/');
}

function subscribeEmail($email) {
    $email = trim(strtolower($email));
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Check if already subscribed
    $subscribers = getVerifiedSubscribers();
    if (in_array($email, $subscribers)) {
        return false;
    }
    
    // Check if already pending
    $pending = getPendingSubscriptions();
    if (isset($pending[$email])) {
        return false;
    }
    
    $verification_code = generateVerificationCode();
    
    // Add to pending subscriptions
    $pending[$email] = ['code' => $verification_code];
    file_put_contents('pending_subscriptions.txt', json_encode($pending, JSON_PRETTY_PRINT));
    
    // Send verification email
    $base_url = getBaseUrl();
    $verification_link = $base_url . "/verify.php?email=" . urlencode($email) . "&code=" . $verification_code;
    
    $subject = "Verify subscription to Task Planner";
    $body = '<p>Click the link below to verify your subscription to Task Planner:</p>';
    $body .= '<p><a id="verification-link" href="' . $verification_link . '">Verify Subscription</a></p>';
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: no-reply@example.com\r\n";
    
    return mail($email, $subject, $body, $headers);
}

function verifySubscription($email, $code) {
    $email = trim(strtolower($email));
    $pending = getPendingSubscriptions();
    
    if (!isset($pending[$email]) || $pending[$email]['code'] !== $code) {
        return false;
    }
    
    // Move from pending to verified
    unset($pending[$email]);
    file_put_contents('pending_subscriptions.txt', json_encode($pending, JSON_PRETTY_PRINT));
    
    // Add to subscribers
    $subscribers = getVerifiedSubscribers();
    $subscribers[] = $email;
    $subscribers = array_unique($subscribers);
    file_put_contents('subscribers.txt', json_encode($subscribers, JSON_PRETTY_PRINT));
    
    return true;
}

function unsubscribeEmail($email) {
    $email = trim(strtolower($email));
    $subscribers = getVerifiedSubscribers();
    
    $key = array_search($email, $subscribers);
    if ($key !== false) {
        unset($subscribers[$key]);
        $subscribers = array_values($subscribers);
        file_put_contents('subscribers.txt', json_encode($subscribers, JSON_PRETTY_PRINT));
        return true;
    }
    
    return false;
}

function sendTaskReminders() {
    $subscribers = getVerifiedSubscribers();
    $pending_tasks = getPendingTasks();
    
    if (empty($pending_tasks)) {
        return false;
    }
    
    foreach ($subscribers as $email) {
        sendTaskEmail($email, $pending_tasks);
    }
    
    return true;
}

function sendTaskEmail($email, $pending_tasks) {
    // Use the improved URL construction that works both in web and cron contexts
    $base_url = getBaseUrl();
    $unsubscribe_link = $base_url . '/unsubscribe.php?email=' . urlencode($email);
    
    $subject = "Task Planner - Pending Tasks Reminder";
    $body = '<h2>Pending Tasks Reminder</h2>';
    $body .= '<p>Here are the current pending tasks:</p>';
    $body .= '<ul>';
    
    foreach ($pending_tasks as $task) {
        $body .= '<li>' . htmlspecialchars($task['name']) . '</li>';
    }
    
    $body .= '</ul>';
    $body .= '<p><a id="unsubscribe-link" href="' . $unsubscribe_link . '">Unsubscribe from notifications</a></p>';
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: no-reply@example.com\r\n";
    
    return mail($email, $subject, $body, $headers);
}

// Helper functions
function getPendingSubscriptions() {
    if (!file_exists('pending_subscriptions.txt')) {
        return [];
    }
    
    $content = file_get_contents('pending_subscriptions.txt');
    $pending = json_decode($content, true);
    
    return is_array($pending) ? $pending : [];
}

function getVerifiedSubscribers() {
    if (!file_exists('subscribers.txt')) {
        return [];
    }
    
    $content = file_get_contents('subscribers.txt');
    $subscribers = json_decode($content, true);
    
    return is_array($subscribers) ? $subscribers : [];
}

function getPendingTasks() {
    $tasks = getAllTasks();
    return array_filter($tasks, function($task) {
        return !$task['completed'];
    });
}

?>
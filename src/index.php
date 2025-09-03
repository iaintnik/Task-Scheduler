<?php
require_once 'functions.php';

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['task-name']) && !empty($_POST['task-name'])) {
        if (addTask($_POST['task-name'])) {
            $message = 'Task added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to add task. Task might already exist.';
            $message_type = 'error';
        }
    }
    
    if (isset($_POST['email']) && !empty($_POST['email'])) {
        if (subscribeEmail($_POST['email'])) {
            $message = 'Verification email sent! Please check your inbox.';
            $message_type = 'success';
        } else {
            $message = 'Failed to subscribe. Email might already be subscribed or invalid.';
            $message_type = 'error';
        }
    }
    
    if (isset($_POST['mark_task'])) {
        $task_id = $_POST['task_id'];
        $is_completed = isset($_POST['completed']) ? 1 : 0;
        if (markTaskAsCompleted($task_id, $is_completed)) {
            $message = 'Task status updated!';
            $message_type = 'success';
        }
    }
    
    if (isset($_POST['delete_task'])) {
        $task_id = $_POST['task_id'];
        if (deleteTask($task_id)) {
            $message = 'Task deleted successfully!';
            $message_type = 'success';
        }
    }
}

$tasks = getAllTasks();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Scheduler</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .header h1 {
            font-size: 3rem;
            margin-bottom: 10px;
            font-weight: 300;
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .content {
            padding: 40px;
        }

        .section {
            margin-bottom: 50px;
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            border-left: 5px solid #4facfe;
        }

        .section h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
        }

        .section h2::before {
            content: '';
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 50%;
            margin-right: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }

        .form-row input {
            flex: 1;
        }

        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        input[type="text"]:focus, input[type="email"]:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
            transform: translateY(-2px);
        }

        button {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 172, 254, 0.3);
        }

        button:active {
            transform: translateY(0);
        }

        .delete-task {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            padding: 8px 15px;
            font-size: 0.85rem;
            margin-left: 10px;
        }

        .delete-task:hover {
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .tasks-list {
            list-style: none;
        }

        .task-item {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .task-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .task-item.completed {
            background: #d4edda;
            border-color: #28a745;
            opacity: 0.8;
        }

        .task-item.completed .task-name {
            text-decoration: line-through;
            color: #6c757d;
        }

        .task-status {
            width: 20px;
            height: 20px;
            margin-right: 15px;
            cursor: pointer;
            transform: scale(1.2);
        }

        .task-name {
            flex: 1;
            font-size: 1.1rem;
            color: #333;
            font-weight: 500;
        }

        .task-actions {
            display: flex;
            gap: 10px;
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 15px;
            }

            .header {
                padding: 30px 20px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .content {
                padding: 20px;
            }

            .section {
                padding: 20px;
            }

            .form-row {
                flex-direction: column;
            }

            .task-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .task-actions {
                width: 100%;
                justify-content: flex-end;
            }
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Task Scheduler</h1>
            <p>Manage your tasks and stay organized with email reminders</p>
        </div>

        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats">
                <?php
                $total_tasks = count($tasks);
                $completed_tasks = count(array_filter($tasks, function($task) { return $task['completed']; }));
                $pending_tasks = $total_tasks - $completed_tasks;
                $subscribers_count = count(getVerifiedSubscribers());
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_tasks; ?></div>
                    <div class="stat-label">Total Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_tasks; ?></div>
                    <div class="stat-label">Pending Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $completed_tasks; ?></div>
                    <div class="stat-label">Completed Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $subscribers_count; ?></div>
                    <div class="stat-label">Email Subscribers</div>
                </div>
            </div>

            <!-- Add Task Section -->
            <div class="section">
                <h2>Add New Task</h2>
                <form method="POST">
                    <div class="form-row">
                        <input type="text" name="task-name" id="task-name" placeholder="Enter new task" required>
                        <button type="submit" id="add-task">Add Task</button>
                    </div>
                </form>
            </div>

            <!-- Task List Section -->
            <div class="section">
                <h2>Task List</h2>
                <?php if (empty($tasks)): ?>
                    <div class="empty-state">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <h3>No tasks yet</h3>
                        <p>Add your first task above to get started!</p>
                    </div>
                <?php else: ?>
                    <ul class="tasks-list">
                        <?php foreach ($tasks as $task): ?>
                            <li class="task-item <?php echo $task['completed'] ? 'completed' : ''; ?>">
                                <form method="POST" style="display: flex; align-items: center; width: 100%;">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <input type="checkbox" class="task-status" name="completed" 
                                           <?php echo $task['completed'] ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <input type="hidden" name="mark_task" value="1">
                                    <div class="task-name"><?php echo htmlspecialchars($task['name']); ?></div>
                                </form>
                                <div class="task-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                        <input type="hidden" name="delete_task" value="1">
                                        <button type="submit" class="delete-task" onclick="return confirm('Are you sure you want to delete this task?')">Delete</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Email Subscription Section -->
            <div class="section">
                <h2>Email Notifications</h2>
                <p style="margin-bottom: 20px; color: #6c757d;">Subscribe to receive hourly email reminders for pending tasks.</p>
                <form method="POST">
                    <div class="form-row">
                        <input type="email" name="email" placeholder="Enter your email address" required>
                        <button type="submit" id="submit-email">Subscribe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide messages after 5 seconds
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-20px)';
                setTimeout(() => message.remove(), 300);
            });
        }, 5000);

        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('.section');
            sections.forEach((section, index) => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    section.style.transition = 'all 0.6s ease';
                    section.style.opacity = '1';
                    section.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
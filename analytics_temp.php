<?php
session_start();
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['user_role'] ?? 'viewer';
require_once __DIR__ . '/db.php';
$user_add_success = null;
$user_add_error = null;
$user_update_success = null;
$user_update_error = null;
$user_delete_success = null;
$user_delete_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = $_POST['password'] ?? '';
        $newRole = $_POST['role'] ?? 'viewer';
        if ($name !== '' && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $password !== '') {
            try {
                $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $exists->execute([$email]);
                if (!$exists->fetch()) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                    $ins->execute([$name, $email, $hash, $newRole]);
                    $user_add_success = true;
                } else {
                    $user_add_error = 'Email already exists.';
                }
            } catch (Throwable $e) {
                $user_add_error = 'Error creating user.';
            }
        } else {
            $user_add_error = 'Please fill all fields correctly.';
        }
    } else {
        $user_add_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $newRole = $_POST['role'] ?? 'viewer';
        $password = $_POST['password'] ?? '';
        try {
            $target = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
            $target->execute([$id]);
            $targetRow = $target->fetch();
            if (!$targetRow) {
                $user_update_error = 'User not found.';
            } else {
                if ($role === 'admin' && $targetRow['role'] === 'super_admin') {
                    $user_update_error = 'Not authorized.';
                } elseif ($role === 'admin' && $newRole === 'super_admin') {
                    $user_update_error = 'Not authorized.';
                } elseif ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $user_update_error = 'Please fill all fields correctly.';
                } else {
                    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
                    $exists->execute([$email, $id]);
                    if ($exists->fetch()) {
                        $user_update_error = 'Email already in use.';
                    } else {
                        if ($password !== '') {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, password_hash = ? WHERE id = ?');
                            $upd->execute([$name, $email, $newRole, $hash, $id]);
                        } else {
                            $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                            $upd->execute([$name, $email, $newRole, $id]);
                        }
                        $user_update_success = true;
                    }
                }
            }
        } catch (Throwable $e) {
            $user_update_error = 'Error updating user.';
        }
    } else {
        $user_update_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id === (int)($_SESSION['user_id'] ?? 0)) {
            $user_delete_error = 'Cannot delete your own account.';
        } else {
            try {
                $target = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
                $target->execute([$id]);
                $targetRow = $target->fetch();
                if (!$targetRow) {
                    $user_delete_error = 'User not found.';
                } elseif ($role === 'admin' && $targetRow['role'] === 'super_admin') {
                    $user_delete_error = 'Not authorized.';
                } else {
                    $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
                    $del->execute([$id]);
                    $user_delete_success = true;
                }
            } catch (Throwable $e) {
                $user_delete_error = 'Error deleting user.';
            }
        }
    } else {
        $user_delete_error = 'Not authorized.';
    }
}
$users = [];
if ($role === 'super_admin' || $role === 'admin') {
    try {
        $stmt = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC');
        $users = $stmt->fetchAll();
    } catch (Throwable $e) {
        $users = [];
    }
}
$blog_add_success = null;
$blog_add_error = null;
$blog_update_success = null;
$blog_update_error = null;
$idea_update_success = null;
$idea_update_error = null;
$comment_update_success = null;
$comment_update_error = null;
try {
    $pdo->query('SELECT image_path FROM blogs LIMIT 1');
} catch (Throwable $e) {
    try {
        $pdo->exec('ALTER TABLE blogs ADD COLUMN image_path VARCHAR(255) NULL');
    } catch (Throwable $e2) {}
}
$blog_upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'blogs';
if (!is_dir($blog_upload_dir)) {
    @mkdir($blog_upload_dir, 0777, true);
}
try {
    $pdo->query('SELECT 1 FROM projects LIMIT 1');
} catch (Throwable $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            client_id INT NULL,
            status ENUM('not_started', 'in_progress', 'on_hold', 'completed') DEFAULT 'not_started',
            start_date DATE NULL,
            end_date DATE NULL,
            budget DECIMAL(10, 2) DEFAULT 0.00,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e2) {}
}
try {
    $pdo->query('SELECT 1 FROM tasks LIMIT 1');
} catch (Throwable $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            project_id INT NULL,
            status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
            priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
            due_date DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e2) {}
}

$project_add_success = null;
$project_add_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'not_started';
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $budget = isset($_POST['budget']) ? (float)$_POST['budget'] : 0.00;
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($name !== '') {
            try {
                $ins = $pdo->prepare('INSERT INTO projects (name, client_id, status, start_date, end_date, budget, description) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$name, $client_id ?: null, $status, $start_date, $end_date, $budget, $description]);
                $project_add_success = true;
                
                // Update client project count if client selected
                if ($client_id > 0) {
                    $pdo->exec("UPDATE clients SET projects_count = projects_count + 1 WHERE id = $client_id");
                }
            } catch (Throwable $e) {
                $project_add_error = 'Error adding project.';
            }
        } else {
            $project_add_error = 'Project name is required.';
        }
    } else {
        $project_add_error = 'Not authorized.';
    }
}

$project_update_success = null;
$project_update_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'not_started';
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $budget = isset($_POST['budget']) ? (float)$_POST['budget'] : 0.00;
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($id > 0 && $name !== '') {
            try {
                $upd = $pdo->prepare('UPDATE projects SET name = ?, client_id = ?, status = ?, start_date = ?, end_date = ?, budget = ?, description = ? WHERE id = ?');
                $upd->execute([$name, $client_id ?: null, $status, $start_date, $end_date, $budget, $description, $id]);
                $project_update_success = true;
            } catch (Throwable $e) {
                $project_update_error = 'Error updating project.';
            }
        } else {
            $project_update_error = 'Invalid project data.';
        }
    } else {
        $project_update_error = 'Not authorized.';
    }
}

$project_delete_success = null;
$project_delete_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            try {
                // Get client_id before deleting to update count
                $stmt = $pdo->prepare('SELECT client_id FROM projects WHERE id = ?');
                $stmt->execute([$id]);
                $proj = $stmt->fetch();

                $del = $pdo->prepare('DELETE FROM projects WHERE id = ?');
                $del->execute([$id]);
                $project_delete_success = true;

                if ($proj && $proj['client_id']) {
                    $pdo->exec("UPDATE clients SET projects_count = GREATEST(0, projects_count - 1) WHERE id = " . (int)$proj['client_id']);
                }
            } catch (Throwable $e) {
                $project_delete_error = 'Error deleting project.';
            }
        }
    } else {
        $project_delete_error = 'Not authorized.';
    }
}

$task_add_success = null;
$task_add_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $project_id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
        $priority = isset($_POST['priority']) ? $_POST['priority'] : 'medium';
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        if ($title !== '') {
            try {
                $ins = $pdo->prepare('INSERT INTO tasks (title, project_id, status, priority, due_date) VALUES (?, ?, ?, ?, ?)');
                $ins->execute([$title, $project_id ?: null, $status, $priority, $due_date]);
                $task_add_success = true;
            } catch (Throwable $e) {
                $task_add_error = 'Error adding task.';
            }
        } else {
            $task_add_error = 'Task title is required.';
        }
    } else {
        $task_add_error = 'Not authorized.';
    }
}

$task_update_success = null;
$task_update_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $project_id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
        $priority = isset($_POST['priority']) ? $_POST['priority'] : 'medium';
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        if ($id > 0 && $title !== '') {
            try {
                $upd = $pdo->prepare('UPDATE tasks SET title = ?, project_id = ?, status = ?, priority = ?, due_date = ? WHERE id = ?');
                $upd->execute([$title, $project_id ?: null, $status, $priority, $due_date, $id]);
                $task_update_success = true;
            } catch (Throwable $e) {
                $task_update_error = 'Error updating task.';
            }
        } else {
            $task_update_error = 'Invalid task data.';
        }
    } else {
        $task_update_error = 'Not authorized.';
    }
}

$task_delete_success = null;
$task_delete_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_task'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            try {
                $del = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
                $del->execute([$id]);
                $task_delete_success = true;
            } catch (Throwable $e) {
                $task_delete_error = 'Error deleting task.';
            }
        }
    } else {
        $task_delete_error = 'Not authorized.';
    }
}

$client_upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'clients';
if (!is_dir($client_upload_dir)) {
    @mkdir($client_upload_dir, 0777, true);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_blog'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $publish = isset($_POST['publish']) ? (bool)$_POST['publish'] : false;
        if ($title !== '' && $content !== '') {
            try {
                $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
                $slug = trim($slug, '-');
                $author = (int)($_SESSION['user_id'] ?? 0);
                $exists = $pdo->prepare('SELECT id FROM blogs WHERE slug = ? LIMIT 1');
                $exists->execute([$slug]);
                if ($exists->fetch()) {
                    $slug .= '-' . substr(sha1((string)microtime(true)), 0, 6);
                }
                $status = $publish ? 'published' : 'draft';
                if ($publish) {
                    $ins = $pdo->prepare('INSERT INTO blogs (title, slug, content, author_id, status, published_at) VALUES (?, ?, ?, ?, ?, NOW())');
                    $ins->execute([$title, $slug, $content, $author, $status]);
                } else {
                    $ins = $pdo->prepare('INSERT INTO blogs (title, slug, content, author_id, status) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute([$title, $slug, $content, $author, $status]);
                }
                $newId = (int)$pdo->lastInsertId();
                if (!empty($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $tmp = $_FILES['image']['tmp_name'];
                    $name = $_FILES['image']['name'];
                    $size = (int)$_FILES['image']['size'];
                    $type = (string)($_FILES['image']['type'] ?? '');
                    $maxSize = 5 * 1024 * 1024;
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = null;
                    if (isset($allowed[$type])) {
                        $ext = $allowed[$type];
                    } else {
                        $fi = new finfo(FILEINFO_MIME_TYPE);
                        $detected = $fi->file($tmp) ?: '';
                        if (isset($allowed[$detected])) {
                            $ext = $allowed[$detected];
                            $type = $detected;
                        }
                    }
                    if ($size > 0 && $size <= $maxSize && $ext) {
                        $safeSlug = preg_replace('/[^a-z0-9-]+/i', '', $slug);
                        $filename = $newId . '-' . $safeSlug . '.' . $ext;
                        $dest = $blog_upload_dir . DIRECTORY_SEPARATOR . $filename;
                        if (move_uploaded_file($tmp, $dest)) {
                            $rel = 'uploads/blogs/' . $filename;
                            $up = $pdo->prepare('UPDATE blogs SET image_path = ? WHERE id = ?');
                            $up->execute([$rel, $newId]);
                        }
                    }
                }
                $blog_add_success = true;
            } catch (Throwable $e) {
                $blog_add_error = 'Error creating blog post.';
            }
        } else {
            $blog_add_error = 'Please fill all fields.';
        }
    } else {
        $blog_add_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_blog'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $publish = isset($_POST['publish']) ? (bool)$_POST['publish'] : false;
        if ($id > 0 && $title !== '' && $content !== '') {
            try {
                $rowStmt = $pdo->prepare('SELECT id, slug, status, published_at FROM blogs WHERE id = ? LIMIT 1');
                $rowStmt->execute([$id]);
                $row = $rowStmt->fetch();
                if (!$row) {
                    $blog_update_error = 'Blog post not found.';
                } else {
                    $status = $publish ? 'published' : 'draft';
                    if ($publish) {
                        $upd = $pdo->prepare('UPDATE blogs SET title = ?, content = ?, status = ?, published_at = NOW() WHERE id = ?');
                        $upd->execute([$title, $content, $status, $id]);
                    } else {
                        $upd = $pdo->prepare('UPDATE blogs SET title = ?, content = ?, status = ?, published_at = NULL WHERE id = ?');
                        $upd->execute([$title, $content, $status, $id]);
                    }
                    $blog_update_success = true;
                }
            } catch (Throwable $e) {
                $blog_update_error = 'Error updating blog post.';
            }
        } else {
            $blog_update_error = 'Please fill all fields.';
        }
    } else {
        $blog_update_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_idea'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        try {
            $upd = $pdo->prepare('UPDATE ideas SET status = \'approved\', approved_at = NOW() WHERE id = ?');
            $upd->execute([$id]);
            $idea_update_success = true;
        } catch (Throwable $e) {
            $idea_update_error = 'Error approving idea.';
        }
    } else {
        $idea_update_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_idea'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        try {
            $upd = $pdo->prepare('UPDATE ideas SET status = \'rejected\' WHERE id = ?');
            $upd->execute([$id]);
            $idea_update_success = true;
        } catch (Throwable $e) {
            $idea_update_error = 'Error rejecting idea.';
        }
    } else {
        $idea_update_error = 'Not authorized.';
    }
}
$comments_pending = [];
$comments_approved = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_comment'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        try {
            $upd = $pdo->prepare('UPDATE comments SET status = \'approved\', approved_at = NOW() WHERE id = ?');
            $upd->execute([$id]);
            $comment_update_success = true;
        } catch (Throwable $e) {
            $comment_update_error = 'Error approving comment.';
        }
    } else {
        $comment_update_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_comment'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        try {
            $upd = $pdo->prepare('UPDATE comments SET status = \'rejected\' WHERE id = ?');
            $upd->execute([$id]);
            $comment_update_success = true;
        } catch (Throwable $e) {
            $comment_update_error = 'Error rejecting comment.';
        }
    } else {
        $comment_update_error = 'Not authorized.';
    }
}
$blogs_list = [];
$ideas_pending = [];
$ideas_approved = [];
$client_add_success = null;
$client_add_error = null;
$clients_list = [];
// Invoices
$invoice_add_success = null;
$invoice_add_error = null;
$invoices_list = [];
// Events
$event_add_success = null;
$event_add_error = null;
$event_delete_success = null;
$event_delete_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    if ($role !== 'viewer') {
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $start = isset($_POST['start_date']) ? $_POST['start_date'] : '';
        $end = isset($_POST['end_date']) ? $_POST['end_date'] : '';
        $type = isset($_POST['type']) ? $_POST['type'] : 'event';
        $desc = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($title !== '' && $start !== '') {
             if (empty($end)) $end = $start; // Default to same day if end missing
             try {
                 $ins = $pdo->prepare('INSERT INTO events (title, start_date, end_date, type, description) VALUES (?, ?, ?, ?, ?)');
                 $ins->execute([$title, $start, $end, $type, $desc]);
                 $event_add_success = true;
             } catch (Throwable $e) {
                 $event_add_error = 'Error adding event.';
             }
        } else {
            $event_add_error = 'Title and Start Date are required.';
        }
    } else {
        $event_add_error = 'Not authorized.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    if ($role !== 'viewer') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            try {
                $del = $pdo->prepare('DELETE FROM events WHERE id = ?');
                $del->execute([$id]);
                $event_delete_success = true;
            } catch (Throwable $e) {
                $event_delete_error = 'Error deleting event.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {
    if ($role !== 'viewer') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $start = isset($_POST['start_date']) ? $_POST['start_date'] : '';
        $end = isset($_POST['end_date']) ? $_POST['end_date'] : '';
        $type = isset($_POST['type']) ? $_POST['type'] : 'event';
        $desc = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($id > 0 && $title !== '' && $start !== '') {
             if (empty($end)) $end = $start;
             try {
                 $upd = $pdo->prepare('UPDATE events SET title = ?, start_date = ?, end_date = ?, type = ?, description = ? WHERE id = ?');
                 $upd->execute([$title, $start, $end, $type, $desc, $id]);
                 $event_add_success = true; 
             } catch (Throwable $e) {
                 $event_add_error = 'Error updating event.';
             }
        } else {
            $event_add_error = 'Title and Start Date are required.';
        }
    } else {
        $event_add_error = 'Not authorized.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $industry = isset($_POST['industry']) ? trim($_POST['industry']) : '';
        $status = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : 'active';
        $projects = isset($_POST['projects']) ? (int)$_POST['projects'] : 0;
        if ($name !== '' && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $ins = $pdo->prepare('INSERT INTO clients (name, email, phone, industry, status, projects_count) VALUES (?, ?, ?, ?, ?, ?)');
                if (!in_array($status, ['active','pending','inactive'], true)) {
                    $status = 'active';
                }
                $ins->execute([$name, $email, $phone, $industry, $status, $projects]);
                $newId = (int)$pdo->lastInsertId();
                if (!empty($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $tmp = $_FILES['image']['tmp_name'];
                    $size = (int)$_FILES['image']['size'];
                    $type = (string)($_FILES['image']['type'] ?? '');
                    $maxSize = 5 * 1024 * 1024;
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = null;
                    if (isset($allowed[$type])) {
                        $ext = $allowed[$type];
                    } else {
                        $fi = new finfo(FILEINFO_MIME_TYPE);
                        $detected = $fi->file($tmp) ?: '';
                        if (isset($allowed[$detected])) {
                            $ext = $allowed[$detected];
                            $type = $detected;
                        }
                    }
                    if ($size > 0 && $size <= $maxSize && $ext) {
                        $safeName = preg_replace('/[^a-z0-9-]+/i', '-', strtolower($name));
                        $filename = $newId . '-' . $safeName . '.' . $ext;
                        $dest = $client_upload_dir . DIRECTORY_SEPARATOR . $filename;
                        if (move_uploaded_file($tmp, $dest)) {
                            $rel = 'uploads/clients/' . $filename;
                            $up = $pdo->prepare('UPDATE clients SET image_path = ? WHERE id = ?');
                            $up->execute([$rel, $newId]);
                        }
                    }
                }
                $client_add_success = true;
            } catch (Throwable $e) {
                $client_add_error = 'Error adding client.';
            }
        } else {
            $client_add_error = 'Please fill name and a valid email.';
        }
    } else {
        $client_add_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_client'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $industry = isset($_POST['industry']) ? trim($_POST['industry']) : '';
        $status = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : 'active';
        $projects = isset($_POST['projects']) ? (int)$_POST['projects'] : 0;
        if ($id > 0 && $name !== '' && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                if (!in_array($status, ['active','pending','inactive'], true)) {
                    $status = 'active';
                }
                $upd = $pdo->prepare('UPDATE clients SET name = ?, email = ?, phone = ?, industry = ?, status = ?, projects_count = ? WHERE id = ?');
                $upd->execute([$name, $email, $phone, $industry, $status, $projects, $id]);
                if (!empty($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $tmp = $_FILES['image']['tmp_name'];
                    $size = (int)$_FILES['image']['size'];
                    $type = (string)($_FILES['image']['type'] ?? '');
                    $maxSize = 5 * 1024 * 1024;
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = null;
                    if (isset($allowed[$type])) {
                        $ext = $allowed[$type];
                    } else {
                        $fi = new finfo(FILEINFO_MIME_TYPE);
                        $detected = $fi->file($tmp) ?: '';
                        if (isset($allowed[$detected])) {
                            $ext = $allowed[$detected];
                            $type = $detected;
                        }
                    }
                    if ($size > 0 && $size <= $maxSize && $ext) {
                        $safeName = preg_replace('/[^a-z0-9-]+/i', '-', strtolower($name));
                        $filename = $id . '-' . $safeName . '.' . $ext;
                        $dest = $client_upload_dir . DIRECTORY_SEPARATOR . $filename;
                        if (move_uploaded_file($tmp, $dest)) {
                            $rel = 'uploads/clients/' . $filename;
                            $up = $pdo->prepare('UPDATE clients SET image_path = ? WHERE id = ?');
                            $up->execute([$rel, $id]);
                        }
                    }
                }
                $client_add_success = true;
            } catch (Throwable $e) {
                $client_add_error = 'Error updating client.';
            }
        } else {
            $client_add_error = 'Please fill name and a valid email.';
        }
    } else {
        $client_add_error = 'Not authorized.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_client'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        try {
            $del = $pdo->prepare('DELETE FROM clients WHERE id = ?');
            $del->execute([$id]);
            $client_add_success = true;
        } catch (Throwable $e) {
            $client_add_error = 'Error deleting client.';
        }
    } else {
        $client_add_error = 'Not authorized.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_invoice'])) {
    if ($role === 'super_admin' || $role === 'admin') {
        $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $currency = isset($_POST['currency']) ? trim($_POST['currency']) : 'USD';
        $issueDate = isset($_POST['issue_date']) ? trim($_POST['issue_date']) : '';
        $dueDate = isset($_POST['due_date']) ? trim($_POST['due_date']) : null;
        $taxPercent = isset($_POST['tax_percent']) ? (float)$_POST['tax_percent'] : 0.0;
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
        $desc = $_POST['item_desc'] ?? [];
        $qty = $_POST['item_qty'] ?? [];
        $price = $_POST['item_price'] ?? [];
        if ($clientId > 0 && $issueDate !== '' && !empty($desc) && !empty($qty) && !empty($price)) {
            try {
                $subtotal = 0.0;
                $items = [];
                for ($i = 0; $i < count($desc); $i++) {
                    $d = trim((string)($desc[$i] ?? ''));
                    $q = (float)($qty[$i] ?? 0);
                    $p = (float)($price[$i] ?? 0);
                    if ($d !== '' && $q > 0 && $p >= 0) {
                        $amt = $q * $p;
                        $subtotal += $amt;
                        $items[] = ['description' => $d, 'quantity' => $q, 'unit_price' => $p, 'amount' => $amt];
                    }
                }
                if (empty($items)) {
                    throw new Exception('No valid items.');
                }
                $taxAmount = round($subtotal * ($taxPercent / 100), 2);
                $total = round($subtotal + $taxAmount, 2);
                $number = 'INV-' . date('Ymd') . '-' . substr(sha1((string)microtime(true)), 0, 5);
                $ins = $pdo->prepare('INSERT INTO invoices (number, client_id, currency, issue_date, due_date, subtotal, tax_percent, tax_amount, total, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $status = 'draft';
                $ins->execute([$number, $clientId, $currency, $issueDate, ($dueDate ?: null), $subtotal, $taxPercent, $taxAmount, $total, $status, $notes]);
                $invoiceId = (int)$pdo->lastInsertId();
                $itemIns = $pdo->prepare('INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, amount) VALUES (?, ?, ?, ?, ?)');
                foreach ($items as $it) {
                    $itemIns->execute([$invoiceId, $it['description'], $it['quantity'], $it['unit_price'], $it['amount']]);
                }
                $invoice_add_success = true;
            } catch (Throwable $e) {
                $invoice_add_error = 'Error creating invoice.';
            }
        } else {
            $invoice_add_error = 'Please fill all required fields and add items.';
        }
    } else {
        $invoice_add_error = 'Not authorized.';
    }
}

// Helper for relative time (Moved to global scope)
if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($datetime, $full = false) {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        $weeks = intdiv((int)$diff->d, 7);
        $daysRemainder = (int)$diff->d - ($weeks * 7);

        $labels = array(
            'y' => 'year',
            'm' => 'month',
            'w' => 'week',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second',
        );
        $components = array(
            'y' => (int)$diff->y,
            'm' => (int)$diff->m,
            'w' => $weeks,
            'd' => $daysRemainder,
            'h' => (int)$diff->h,
            'i' => (int)$diff->i,
            's' => (int)$diff->s,
        );
        $parts = [];
        foreach ($labels as $k => $label) {
            $val = $components[$k] ?? 0;
            if ($val) $parts[$k] = $val . ' ' . $label . ($val > 1 ? 's' : '');
        }

        if (!$full) $parts = array_slice($parts, 0, 1);
        return $parts ? implode(', ', $parts) . ' ago' : 'just now';
    }
}

// Initialize Dashboard Variables (Defaults)
$total_clients_count = 0;
$active_projects_count = 0;
$total_revenue = 0;
$pending_revenue = 0;
$recent_activities = [];
$revenue_data = array_fill(0, 6, 0);
$months_labels = [];
for ($i = 5; $i >= 0; $i--) {
    $months_labels[] = date('M', strtotime("-$i months"));
}
$project_stats = ['not_started' => 0, 'in_progress' => 0, 'on_hold' => 0, 'completed' => 0];
$client_growth_data = array_fill(0, 6, 0);

try {
    $events_list = $pdo->query('SELECT * FROM events ORDER BY start_date ASC')->fetchAll();
} catch (Throwable $e) {
    $events_list = [];
}

if ($role === 'super_admin' || $role === 'admin') {
    try {
        $blogs_list = $pdo->query('SELECT id, title, slug, content, status, COALESCE(published_at, created_at) AS date FROM blogs ORDER BY date DESC')->fetchAll();
    } catch (Throwable $e) {
        $blogs_list = [];
    }
    try {
        $ideas_pending = $pdo->query('SELECT id, name, email, title, content, created_at FROM ideas WHERE status = \'pending\' ORDER BY created_at DESC')->fetchAll();
        $ideas_approved = $pdo->query('SELECT id, name, email, title, content, approved_at FROM ideas WHERE status = \'approved\' ORDER BY approved_at DESC')->fetchAll();
    } catch (Throwable $e) {
        $ideas_pending = [];
        $ideas_approved = [];
    }
    try {
        $comments_pending = $pdo->query('SELECT c.id, c.name, c.email, c.content, c.created_at, b.title AS blog_title FROM comments c JOIN blogs b ON b.id = c.blog_id WHERE c.status = \'pending\' ORDER BY c.created_at DESC')->fetchAll();
        $comments_approved = $pdo->query('SELECT c.id, c.name, c.email, c.content, c.approved_at, b.title AS blog_title FROM comments c JOIN blogs b ON b.id = c.blog_id WHERE c.status = \'approved\' ORDER BY c.approved_at DESC')->fetchAll();
    } catch (Throwable $e) {
        $comments_pending = [];
        $comments_approved = [];
    }
    try {
        $clients_list = $pdo->query('SELECT id, name, email, phone, industry, status, projects_count, created_at FROM clients ORDER BY created_at DESC')->fetchAll();
    } catch (Throwable $e) {
        $clients_list = [];
    }
    try {
        $invoices_list = $pdo->query('SELECT i.id, i.number, i.issue_date, i.due_date, i.total, i.status, i.created_at, c.name AS client_name FROM invoices i JOIN clients c ON c.id = i.client_id ORDER BY i.created_at DESC')->fetchAll();
    } catch (Throwable $e) {
        $invoices_list = [];
    }
    try {
        $projects_list = $pdo->query('SELECT p.*, c.name AS client_name, c.image_path AS client_image FROM projects p LEFT JOIN clients c ON c.id = p.client_id ORDER BY p.created_at DESC')->fetchAll();
    } catch (Throwable $e) {
        $projects_list = [];
    }
    try {
        $tasks_list = $pdo->query('SELECT t.*, p.name as project_name FROM tasks t LEFT JOIN projects p ON p.id = t.project_id ORDER BY t.due_date ASC')->fetchAll();
    } catch (Throwable $e) {
        $tasks_list = [];
    }

    // Merge for Recent Activity
    $recent_activities = [];
    foreach ($events_list as $ev) {
        $recent_activities[] = [
            'type' => 'event',
            'icon' => 'fas fa-calendar-check',
            'text' => 'Event "' . htmlspecialchars($ev['title']) . '" scheduled',
            'time' => $ev['created_at']
        ];
    }
    foreach ($projects_list as $p) {
        $recent_activities[] = [
            'type' => 'project',
            'icon' => 'fas fa-briefcase',
            'text' => 'New project "' . htmlspecialchars($p['name']) . '" created',
            'time' => $p['created_at']
        ];
    }
    foreach ($tasks_list as $t) {
        $recent_activities[] = [
            'type' => 'task',
            'icon' => 'fas fa-tasks',
            'text' => 'New task "' . htmlspecialchars($t['title']) . '" added',
            'time' => $t['created_at']
        ];
    }
    foreach ($clients_list as $c) {
        $recent_activities[] = [
            'type' => 'client',
            'icon' => 'fas fa-user-plus',
            'text' => 'New client "' . htmlspecialchars($c['name']) . '" added',
            'time' => $c['created_at']
        ];
    }
    foreach ($invoices_list as $i) {
        $recent_activities[] = [
            'type' => 'invoice',
            'icon' => 'fas fa-file-invoice-dollar',
            'text' => 'Invoice #' . htmlspecialchars($i['number']) . ' created',
            'time' => $i['created_at']
        ];
    }
    usort($recent_activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    $recent_activities = array_slice($recent_activities, 0, 5);

    // Dashboard Stats
    $total_clients_count = count($clients_list);
    $active_projects_count = count($projects_list);
    $tasks_completed_count = 0;
    foreach($tasks_list as $t) {
        if($t['status'] === 'completed') $tasks_completed_count++;
    }
    
    foreach ($invoices_list as $inv) {
        if ($inv['status'] === 'paid') {
            $total_revenue += $inv['total'];
        } else {
            $pending_revenue += $inv['total'];
        }
    }

    // Analytics Data
    // 1. Monthly Revenue (Last 6 months)
    foreach ($invoices_list as $inv) {
        if ($inv['status'] === 'paid') {
            $invDate = strtotime($inv['issue_date']);
            $monthDiff = (int)date('m') - (int)date('m', $invDate) + (12 * ((int)date('Y') - (int)date('Y', $invDate)));
            if ($monthDiff >= 0 && $monthDiff < 6) {
                $index = 5 - $monthDiff;
                $revenue_data[$index] += $inv['total'];
            }
        }
    }

    // 2. Project Status Distribution
    $project_stats = ['not_started' => 0, 'in_progress' => 0, 'on_hold' => 0, 'completed' => 0];
    foreach ($projects_list as $p) {
        $st = $p['status'] ?? 'not_started';
        if (isset($project_stats[$st])) {
            $project_stats[$st]++;
        } else {
            $project_stats['not_started']++;
        }
    }

    // 3. Client Acquisition (Last 6 months)
    $client_growth_data = array_fill(0, 6, 0);
    foreach ($clients_list as $c) {
        $cDate = strtotime($c['created_at']);
        $monthDiff = (int)date('m') - (int)date('m', $cDate) + (12 * ((int)date('Y') - (int)date('Y', $cDate)));
        if ($monthDiff >= 0 && $monthDiff < 6) {
             $index = 5 - $monthDiff;
             $client_growth_data[$index]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Analytics - CONSULT</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet"> 

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    
    <!-- Animation Libraries -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link href="css/animations.css" rel="stylesheet">

    <!-- Enhanced Styles -->
    <link href="css/enhancements.css" rel="stylesheet">
    
    <!-- Premium Styles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="css/premium.css" rel="stylesheet">

    <!-- Dashboard Custom Styles -->
    <link href="css/dashboard.css" rel="stylesheet">

    <!-- Bootstrap 5.3 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GqNQqK7YfKv7B0Y4qvZfXg" crossorigin="anonymous">
    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
</head>

<body>
    <!-- Page Loading Spinner -->
    <div class="page-loading" role="status" aria-live="polite" aria-label="Loading">
        <div class="spinner">
            <span class="spinner-text">C</span>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <img src="img/logo.jpg" alt="Company Logo" class="img-fluid">
            </div>
            <div class="search-container">
                <input type="text" id="menuSearch" class="form-control" placeholder="Search menu...">
            </div>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php" data-target="dashboard-content"><i class="fas fa-home"></i> Dashboard</a>
            <a href="analytics.php" class="active" data-target="analytics-content"><i class="fas fa-chart-line"></i> Analytics</a>
            <a href="clients.php" data-target="clients-content"><i class="fas fa-users"></i> Clients</a>
            <a href="projects.php" data-target="projects-content"><i class="fas fa-briefcase"></i> Projects</a>
            <a href="tasks.php" data-target="tasks-content"><i class="fas fa-tasks"></i> Tasks</a>
            <a href="calendar.php" data-target="calendar-content"><i class="fas fa-calendar-alt"></i> Calendar</a>
            <a href="invoices.php" data-target="invoices-content"><i class="fas fa-file-invoice-dollar"></i> Invoices</a>
            <a href="settings.php" data-target="settings-content"><i class="fas fa-cog"></i> Settings</a>
            <a href="index.php" class="btn btn-outline-light w-100 mt-2"><i class="fas fa-arrow-left me-2"></i>Back to Website</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="header">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="user-info">
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name'] ?? 'User'); ?>&background=random" alt="User" class="rounded-circle me-2" style="width:36px;height:36px;">
                            <div class="text-start">
                                <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                            <i class="bi bi-chevron-down ms-2 text-muted"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li class="dropdown-header">
                                <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="dashboard.php?action=logout"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
                        </ul>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <p>Total Clients</p>
                    <h3><?php echo number_format($total_clients_count); ?></h3>
                <div class="stat-card">
                    <i class="fas fa-briefcase"></i>
                    <p>Active Projects</p>
                    <h3><?php echo number_format($active_projects_count); ?></h3>
                <div class="stat-card">
                    <i class="fas fa-dollar-sign"></i>
                    <p>Revenue</p>
                    <h3>$<?php echo number_format($total_revenue, 2); ?></h3>
                <div class="stat-card">
                    <i class="fas fa-tasks"></i>
                    <p>Tasks Completed</p>
                    <h3><?php echo number_format($tasks_completed_count); ?></h3>

            <div class="row">
                <div class="col-lg-8">
                    <!-- Recent Activity -->
                    <div class="activity-card">
                        <h5 class="mb-4">Recent Activity</h5>
                        <?php if (empty($recent_activities)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-history fa-2x mb-2" style="opacity: 0.3;"></i>
                                <p class="mb-0 small">No recent activity.</p>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $act): ?>
                            <div class="activity-item">
                                <i class="<?php echo $act['icon']; ?>"></i>
                                <div class="activity-details">
                                    <h6><?php echo $act['text']; ?></h6>
                                    <small><?php echo time_elapsed_string($act['time']); ?></small>
                            <?php endforeach; ?>
                        <?php endif; ?>
                <div class="col-lg-4">
                    <!-- Quick Actions -->
                    <div class="quick-actions-card">
                        <h5 class="mb-4">Quick Actions</h5>
                        <?php if ($role !== 'viewer'): ?>
                        <div class="quick-actions">
                            <a href="#" class="action-btn" data-bs-toggle="modal" data-bs-target="#addClientModal">
                                <i class="fas fa-plus"></i>
                                <span>Add Client</span>
                            </a>
                            <a href="#" class="action-btn" id="quickCreateInvoiceBtn" data-bs-toggle="modal" data-bs-target="#addInvoiceModal">
                                <i class="fas fa-file-invoice"></i>
                                <span>Create Invoice</span>
                            </a>
                            <a href="#" class="action-btn" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                                <i class="fas fa-tasks"></i>
                                <span>New Task</span>
                            </a>
                            <a href="#" class="action-btn" data-bs-toggle="modal" data-bs-target="#addEventModal">
                                <i class="fas fa-calendar-plus"></i>
                                <span>Schedule</span>
                            </a>
                            <a href="#" class="action-btn">
                                <i class="fas fa-file-upload"></i>
                                <span>Upload File</span>
                            </a>
                            <a href="#" class="action-btn">
                                <i class="fas fa-chart-pie"></i>
                                <span>Reports</span>
                            </a>
                        <?php else: ?>
                        <?php endif; ?>

                    <!-- Upcoming Events -->
                    <div class="activity-card mt-4">
                        <h5 class="mb-4">Upcoming Events</h5>
                        <?php 
                        $upcoming_events = array_filter($events_list, function($e) {
                            return strtotime($e['start_date']) >= strtotime('today');
                        });
                        $upcoming_events = array_slice($upcoming_events, 0, 3);
                        ?>
                        <?php if (empty($upcoming_events)): ?>
                            <div class="text-center py-3 text-muted">
                                <small>No upcoming events.</small>
                        <?php else: ?>
                            <?php foreach ($upcoming_events as $ev): 
                                $date = strtotime($ev['start_date']);
                                $day = date('d', $date);
                                $month = strtoupper(date('M', $date));
                                $time = date('h:i A', $date);
                                if (!empty($ev['end_date'])) {
                                    $time .= ' - ' . date('h:i A', strtotime($ev['end_date']));
                                }
                                $colorClass = 'bg-primary';
                                if ($ev['type'] === 'deadline') $colorClass = 'bg-danger';
                                if ($ev['type'] === 'meeting') $colorClass = 'bg-success';
                                if ($ev['type'] === 'holiday') $colorClass = 'bg-warning';
                            ?>
                            <div class="activity-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="text-center <?php echo $colorClass; ?> text-white rounded p-2 me-3" style="min-width: 50px;">
                                        <small><?php echo $month; ?></small>
                                    <div class="activity-details">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($ev['title']); ?></h6>
                                        <small><?php echo $time; ?></small>
                                <?php if ($role !== 'viewer'): ?>
                                <button class="btn btn-sm btn-link text-secondary p-0 ms-2" onclick='openEditEventModal(<?php echo json_encode($ev, JSON_HEX_APOS); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

        <!-- Analytics Content -->
        <div id="analytics-content" class="content-section">
            <div class="content-header">
                <h2>Analytics Dashboard</h2>
            </div>
            <div class="content-body">
                <!-- Key Metrics Row -->
                <div class="row mb-4">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted small mb-1">Total Revenue</p>
                                    <h4 class="mb-0 fw-bold">$<?php echo number_format($total_revenue, 2); ?></h4>
                                </div>
                                <div class="icon-shape bg-primary text-white rounded-circle p-2">
                                    <i class="fas fa-dollar-sign"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2 px-3">
                                <small class="text-muted">Paid Invoices</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted small mb-1">Pending Revenue</p>
                                    <h4 class="mb-0 fw-bold">$<?php echo number_format($pending_revenue, 2); ?></h4>
                                </div>
                                <div class="icon-shape bg-warning text-white rounded-circle p-2">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2 px-3">
                                <small class="text-muted">Outstanding</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted small mb-1">Active Projects</p>
                                    <h4 class="mb-0 fw-bold"><?php echo $active_projects_count; ?></h4>
                                </div>
                                <div class="icon-shape bg-info text-white rounded-circle p-2">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2 px-3">
                                <small class="text-muted">In Progress</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted small mb-1">New Clients</p>
                                    <h4 class="mb-0 fw-bold"><?php echo end($client_growth_data); ?></h4>
                                </div>
                                <div class="icon-shape bg-success text-white rounded-circle p-2">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2 px-3">
                                <small class="text-muted">This Month</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Charts Row -->
                <div class="row">
                    <div class="col-lg-8 mb-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-3 px-4">
                                <h5 class="card-title mb-0 fw-bold">Revenue Trend</h5>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <div class="chart-container" style="height: 300px;">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-4">
                         <div class="card border-0 shadow-sm h-100">
                             <div class="card-header bg-transparent border-0 pt-3 px-4">
                                <h5 class="card-title mb-0 fw-bold">Project Status</h5>
                            </div>
                            <div class="card-body px-4 pb-4 d-flex flex-column justify-content-center">
                                <div class="chart-container" style="height: 250px;">
                                    <canvas id="projectStatusChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Secondary Charts Row -->
                 <div class="row">
                    <div class="col-lg-12 mb-4">
                        <div class="card border-0 shadow-sm h-100">
                             <div class="card-header bg-transparent border-0 pt-3 px-4">
                                <h5 class="card-title mb-0 fw-bold">Client Growth (Last 6 Months)</h5>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <div class="chart-container" style="height: 250px;">
                                    <canvas id="clientGrowthChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Clients Content -->
        <div id="clients-content" class="content-section">
            <div class="content-header d-flex justify-content-between align-items-center">
                <h2>Clients</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal"><i class="fas fa-plus"></i> Add Client</button>
            </div>
            <div class="content-body">
                <div class="card">
                    <div class="card-body p-0">
                        <?php if (!empty($client_add_success)): ?>
                        <div class="alert alert-success m-3">Client added.</div>
                        <?php endif; ?>
                        <?php if (!empty($client_add_error)): ?>
                        <div class="alert alert-danger m-3"><?php echo htmlspecialchars($client_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Client Name</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Projects</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clients_list as $cl): ?>
                                    <?php
                                        $initials = '';
                                        $parts = preg_split('/\s+/', (string)$cl['name']);
                                        if (count($parts) >= 2) {
                                            $initials = strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
                                        } else {
                                            $initials = strtoupper(mb_substr((string)$cl['name'], 0, 2));
                                        }
                                        $badgeClass = 'bg-secondary';
                                        if ($cl['status'] === 'active') $badgeClass = 'bg-success';
                                        elseif ($cl['status'] === 'pending') $badgeClass = 'bg-warning text-dark';
                                        $avatarClass = $cl['status'] === 'pending' ? 'bg-warning' : ($cl['status'] === 'active' ? 'bg-primary' : 'bg-secondary');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if (!empty($cl['image_path'])): ?>
                                                <img src="<?php echo htmlspecialchars($cl['image_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid rgba(0,0,0,0.05);">
                                                <?php else: ?>
                                                <div class="<?php echo $avatarClass; ?> text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; font-weight: 600;"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($cl['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <?php if (!empty($cl['industry'])): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($cl['industry'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($cl['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php if (!empty($cl['phone'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($cl['phone'], ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst(htmlspecialchars($cl['status'], ENT_QUOTES, 'UTF-8')); ?></span></td>
                                        <td><?php echo (int)$cl['projects_count']; ?></td>
                                        <td>
                                            <button 
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editClientModal"
                                                data-id="<?php echo (int)$cl['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($cl['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-email="<?php echo htmlspecialchars($cl['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-phone="<?php echo htmlspecialchars($cl['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                data-industry="<?php echo htmlspecialchars($cl['industry'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                data-status="<?php echo htmlspecialchars($cl['status'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-projects="<?php echo (int)$cl['projects_count']; ?>"
                                            ><i class="fas fa-edit"></i></button>
                                            <form class="d-inline" method="POST" action="dashboard.php#clients-content" onsubmit="return confirm('Delete this client?');">
                                                <input type="hidden" name="delete_client" value="1">
                                                <input type="hidden" name="id" value="<?php echo (int)$cl['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($clients_list)): ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="p-4 text-center text-muted">No clients yet.</div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoices Content -->
        <div id="invoices-content" class="content-section">
            <div class="content-header d-flex justify-content-between align-items-center">
                <h2>Invoices</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addInvoiceModal"><i class="fas fa-file-invoice-dollar"></i> Create Invoice</button>
            </div>
            <div class="content-body">
                <?php if (!empty($invoice_add_success)): ?>
                <div class="alert alert-success">Invoice saved.</div>
                <?php endif; ?>
                <?php if (!empty($invoice_add_error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($invoice_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Invoice #</th>
                                        <th>Client</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices_list as $inv): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($inv['number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($inv['client_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($inv['issue_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($inv['due_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars(number_format((float)$inv['total'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?php if ($inv['status'] === 'paid'): ?>
                                            <span class="badge badge-status badge-status-paid">Paid</span>
                                            <?php elseif ($inv['status'] === 'overdue'): ?>
                                            <span class="badge badge-status badge-status-overdue">Overdue</span>
                                            <?php elseif ($inv['status'] === 'sent'): ?>
                                            <span class="badge badge-status badge-status-sent">Sent</span>
                                            <?php else: ?>
                                            <span class="badge badge-status badge-status-draft">Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="invoice.php?id=<?php echo (int)$inv['id']; ?>" class="btn btn-sm btn-primary fw-bold text-white"><i class="fas fa-eye"></i> View</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($invoices_list)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="p-4 text-center text-muted">No invoices yet.</div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Invoice Modal -->
        <div class="modal fade" id="addInvoiceModal" tabindex="-1" aria-labelledby="addInvoiceModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addInvoiceModalLabel">Create Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="addInvoiceForm" method="POST" action="dashboard.php#invoices-content">
                        <div class="modal-body">
                            <input type="hidden" name="add_invoice" value="1">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Client</label>
                                    <select class="form-select" name="client_id" required>
                                        <option value="" selected>Choose client...</option>
                                        <?php foreach ($clients_list as $cl): ?>
                                        <option value="<?php echo (int)$cl['id']; ?>"><?php echo htmlspecialchars($cl['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="currency">
                                        <option value="USD">USD</option>
                                        <option value="EUR">EUR</option>
                                        <option value="RWF">RWF</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Tax (%)</label>
                                    <input type="number" step="0.01" class="form-control" name="tax_percent" value="18">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Issue Date</label>
                                    <input type="date" class="form-control" name="issue_date" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Payment Details / Notes</label>
                                    <textarea class="form-control" name="notes" rows="2" placeholder="Bank/Mobile Money details and payment instructions"></textarea>
                                </div>
                            </div>
                            <hr>
                            <div class="table-responsive">
                                <table class="table align-middle" id="invoiceItemsTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="width:45%">Description</th>
                                            <th style="width:15%">Qty</th>
                                            <th style="width:20%">Unit Price</th>
                                            <th style="width:20%">Amount</th>
                                            <th style="width:0%"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><input type="text" class="form-control" name="item_desc[]" placeholder="Item description" required></td>
                                            <td><input type="number" step="0.01" class="form-control item-qty" name="item_qty[]" value="1" required></td>
                                            <td><input type="number" step="0.01" class="form-control item-price" name="item_price[]" value="0" required></td>
                                            <td><input type="text" class="form-control item-amount" value="0.00" readonly></td>
                                            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-item">&times;</button></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-outline-primary" id="addInvoiceItemBtn"><i class="bi bi-plus"></i> Add Item</button>
                                <div class="text-end">
                                    <div><strong>Subtotal:</strong> <span id="invSubtotal">0.00</span></div>
                                    <div><strong>Tax:</strong> <span id="invTax">0.00</span></div>
                                    <div><strong>Total:</strong> <span id="invTotal">0.00</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Invoice</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Projects Content -->
        <div id="projects-content" class="content-section">
                <div class="content-header d-flex justify-content-between align-items-center">
                    <h2>Projects</h2>
                <?php if ($role !== 'viewer'): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal"><i class="fas fa-plus"></i> New Project</button>
                <?php endif; ?>
                </div>
            <div class="content-body">
                <?php if (!empty($project_add_success)): ?>
                <div class="alert alert-success mb-4">Project added successfully.</div>
                <?php endif; ?>
                <?php if (!empty($project_add_error)): ?>
                <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($project_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if (empty($projects_list)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-project-diagram fa-3x mb-3" style="opacity: 0.3;"></i>
                        <p>No projects found. Start by creating a new one.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($projects_list as $proj): 
                            $statusColor = 'secondary';
                            $progress = 0;
                            $statusLabel = 'Not Started';
                            switch($proj['status']) {
                                case 'in_progress': $statusColor = 'primary'; $progress = 50; $statusLabel = 'In Progress'; break;
                                case 'on_hold': $statusColor = 'warning'; $progress = 30; $statusLabel = 'On Hold'; break;
                                case 'completed': $statusColor = 'success'; $progress = 100; $statusLabel = 'Completed'; break;
                                default: $statusColor = 'secondary'; $progress = 5; $statusLabel = 'Not Started'; break;
                            }
                        ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 border-0 shadow-sm project-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="badge bg-<?php echo $statusColor; ?> rounded-pill px-3"><?php echo $statusLabel; ?></span>
                                        <?php if ($role === 'super_admin' || $role === 'admin'): ?>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                                <li>
                                                    <button class="dropdown-item" 
                                                        type="button"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editProjectModal" 
                                                        data-id="<?php echo (int)$proj['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($proj['name']); ?>"
                                                        data-client="<?php echo (int)$proj['client_id']; ?>"
                                                        data-status="<?php echo htmlspecialchars($proj['status']); ?>"
                                                        data-start="<?php echo htmlspecialchars($proj['start_date']); ?>"
                                                        data-end="<?php echo htmlspecialchars($proj['end_date']); ?>"
                                                        data-budget="<?php echo htmlspecialchars($proj['budget']); ?>"
                                                        data-description="<?php echo htmlspecialchars($proj['description']); ?>"
                                                    >
                                                        <i class="fas fa-edit me-2 text-muted"></i>Edit
                                                    </button>
                                                </li>
                                                <li>
                                                    <form method="POST" action="dashboard.php#projects-content" onsubmit="return confirm('Delete this project?');" class="d-inline">
                                                        <input type="hidden" name="delete_project" value="1">
                                                        <input type="hidden" name="id" value="<?php echo (int)$proj['id']; ?>">
                                                        <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash-alt me-2"></i>Delete</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="card-title fw-bold text-dark mb-1"><?php echo htmlspecialchars($proj['name']); ?></h5>
                                    <?php if (!empty($proj['client_name'])): ?>
                                    <p class="card-text text-muted small mb-3"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($proj['client_name']); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="card-text text-muted small mb-4" style="min-height: 40px;">
                                        <?php echo htmlspecialchars(mb_strimwidth($proj['description'] ?? '', 0, 100, '...')); ?>
                                    </p>
                                    
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted fw-bold" style="font-size: 0.75rem;">PROGRESS</small>
                                            <small class="fw-bold text-<?php echo $statusColor; ?>"><?php echo $progress; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 6px; background-color: #f0f2f5;">
                                            <div class="progress-bar bg-<?php echo $statusColor; ?>" role="progressbar" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="d-block text-muted" style="font-size: 0.75rem;">BUDGET</small>
                                            <span class="fw-bold text-dark">$<?php echo number_format($proj['budget'], 2); ?></span>
                                        </div>
                                        <div class="text-end">
                                            <small class="d-block text-muted" style="font-size: 0.75rem;">DUE DATE</small>
                                            <span class="text-dark small fw-bold">
                                                <?php echo $proj['end_date'] ? date('M d, Y', strtotime($proj['end_date'])) : 'N/A'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tasks Content -->
        <div id="tasks-content" class="content-section">
            <div class="content-header d-flex justify-content-between align-items-center">
                <h2>Tasks</h2>
                <?php if ($role !== 'viewer'): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal"><i class="fas fa-plus"></i> New Task</button>
                <?php endif; ?>
            </div>
            <div class="content-body">
                <?php if (!empty($task_add_success)): ?>
                <div class="alert alert-success mb-4">Task added successfully.</div>
                <?php endif; ?>
                <?php if (!empty($task_add_error)): ?>
                <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($task_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if (empty($tasks_list)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-tasks fa-3x mb-3" style="opacity: 0.3;"></i>
                        <p>No tasks found. Add your first task.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($tasks_list as $task): 
                            $priorityClass = 'badge-status-' . ($task['priority'] ?? 'medium');
                            $statusClass = 'badge-status-' . ($task['status'] ?? 'pending');
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0 text-truncate"><?php echo htmlspecialchars($task['title']); ?></h5>
                                        <span class="badge badge-status <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <span class="badge badge-status <?php echo $priorityClass; ?> rounded-pill small"><?php echo ucfirst($task['priority']); ?> Priority</span>
                                    </div>
                                    <?php if (!empty($task['project_name'])): ?>
                                    <p class="text-muted small mb-2"><i class="fas fa-briefcase me-1"></i> <?php echo htmlspecialchars($task['project_name']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($task['due_date'])): ?>
                                    <p class="text-muted small mb-2"><i class="far fa-calendar me-1"></i> Due: <?php echo htmlspecialchars($task['due_date']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($role !== 'viewer'): ?>
                                <div class="card-footer bg-transparent border-top-0 d-flex justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTaskModal" 
                                        data-id="<?php echo $task['id']; ?>"
                                        data-title="<?php echo htmlspecialchars($task['title']); ?>"
                                        data-project="<?php echo $task['project_id']; ?>"
                                        data-status="<?php echo $task['status']; ?>"
                                        data-priority="<?php echo $task['priority']; ?>"
                                        data-due="<?php echo $task['due_date']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" action="dashboard.php#tasks-content" onsubmit="return confirm('Delete this task?');">
                                        <input type="hidden" name="delete_task" value="1">
                                        <input type="hidden" name="id" value="<?php echo $task['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Add Task Modal -->
        <div class="modal fade" id="addTaskModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">New Task</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="dashboard.php#tasks-content">
                        <div class="modal-body">
                            <input type="hidden" name="add_task" value="1">
                            <div class="mb-3">
                                <label class="form-label">Task Title</label>
                                <input type="text" class="form-control" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Project (Optional)</label>
                                <select class="form-select" name="project_id">
                                    <option value="">No Project</option>
                                    <?php foreach ($projects_list as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="pending">Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="completed">Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Priority</label>
                                    <select class="form-select" name="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 mt-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" name="due_date">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Add Task</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Task Modal -->
        <div class="modal fade" id="editTaskModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Task</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="dashboard.php#tasks-content">
                        <div class="modal-body">
                            <input type="hidden" name="update_task" value="1">
                            <input type="hidden" name="id" id="editTaskId">
                            <div class="mb-3">
                                <label class="form-label">Task Title</label>
                                <input type="text" class="form-control" name="title" id="editTaskTitle" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Project</label>
                                <select class="form-select" name="project_id" id="editTaskProject">
                                    <option value="">No Project</option>
                                    <?php foreach ($projects_list as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status" id="editTaskStatus">
                                        <option value="pending">Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="completed">Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Priority</label>
                                    <select class="form-select" name="priority" id="editTaskPriority">
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 mt-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" name="due_date" id="editTaskDue">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Calendar Content -->
        <div id="calendar-content" class="content-section">
            <div class="content-header d-flex justify-content-between align-items-center">
                <h2>Calendar</h2>
                <?php if ($role !== 'viewer'): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEventModal">
                    <i class="fas fa-plus me-2"></i>Add Event
                </button>
                <?php endif; ?>
            </div>
            <div class="content-body">
                <div class="card shadow-sm">
                    <div class="card-body p-3">
                        <div id="calendar" style="min-height: 600px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Event Modal -->
        <?php if ($role !== 'viewer'): ?>
        <div class="modal fade" id="addEventModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Event</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="dashboard.php#calendar-content">
                        <div class="modal-body">
                            <input type="hidden" name="add_event" value="1">
                            <div class="mb-3">
                                <label class="form-label">Event Title</label>
                                <input type="text" class="form-control" name="title" required placeholder="Meeting, Deadline, etc.">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Start Date & Time</label>
                                    <input type="datetime-local" class="form-control" name="start_date" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">End Date & Time</label>
                                    <input type="datetime-local" class="form-control" name="end_date">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="type">
                                    <option value="event">General Event</option>
                                    <option value="meeting">Meeting</option>
                                    <option value="deadline">Deadline</option>
                                    <option value="holiday">Holiday</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Event</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Edit Event Modal -->
        <?php if ($role !== 'viewer'): ?>
        <div class="modal fade" id="editEventModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="dashboard.php#calendar-content">
                        <input type="hidden" name="update_event" value="1">
                        <input type="hidden" name="id" id="editEventId">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Event</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Event Title</label>
                                <input type="text" class="form-control" name="title" id="editEventTitle" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Start Date</label>
                                    <input type="datetime-local" class="form-control" name="start_date" id="editEventStart" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">End Date</label>
                                    <input type="datetime-local" class="form-control" name="end_date" id="editEventEnd">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="type" id="editEventType">
                                    <option value="event">General Event</option>
                                    <option value="meeting">Meeting</option>
                                    <option value="deadline">Deadline</option>
                                    <option value="holiday">Holiday</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" id="editEventDesc" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>


        <!-- Settings Content -->
        <div id="settings-content" class="content-section">
            <div class="content-header">
                <h2>Settings</h2>
            </div>
            <div class="content-body">
                <ul class="nav settings-nav mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active" data-bs-toggle="tab" href="#settings-profile" role="tab" aria-selected="true"><i class="bi bi-person-circle me-2"></i>Profile</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" data-bs-toggle="tab" href="#settings-security" role="tab" aria-selected="false"><i class="bi bi-shield-lock me-2"></i>Security</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" data-bs-toggle="tab" href="#settings-notifications" role="tab" aria-selected="false"><i class="bi bi-bell me-2"></i>Notifications</a>
                    </li>
                    <?php if ($role === 'super_admin' || $role === 'admin'): ?>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" data-bs-toggle="tab" href="#settings-users" role="tab" aria-selected="false"><i class="bi bi-people me-2"></i>Users</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" data-bs-toggle="tab" href="#settings-content-management" role="tab" aria-selected="false"><i class="bi bi-journal-text me-2"></i>Content</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="settings-profile" role="tabpanel">
                        <div class="card mb-4">
                            <div class="card-header bg-white font-weight-bold"><i class="bi bi-person me-2"></i>Profile Settings</div>
                            <div class="card-body">
                                <form>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" value="John Doe">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" value="john@example.com">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone</label>
                                            <input type="text" class="form-control" value="+1 234 567 890">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Company</label>
                                            <input type="text" class="form-control" value="CiMEL Rwanda">
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="settings-security" role="tabpanel">
                        <div class="card mb-4">
                            <div class="card-header bg-white font-weight-bold"><i class="bi bi-shield-lock me-2"></i>Security</div>
                            <div class="card-body">
                                <form>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Current Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="securityCurrentPassword">
                                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#securityCurrentPassword" aria-label="Show/Hide Password"><i class="bi bi-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">New Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="securityNewPassword">
                                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#securityNewPassword" aria-label="Show/Hide Password"><i class="bi bi-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Confirm Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="securityConfirmPassword">
                                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#securityConfirmPassword" aria-label="Show/Hide Password"><i class="bi bi-eye"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-warning text-white"><i class="bi bi-key me-1"></i>Update Password</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="settings-notifications" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-white font-weight-bold"><i class="bi bi-bell me-2"></i>Notifications</div>
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <div class="fw-semibold">Email Notifications</div>
                                        <small class="text-muted">Receive account activity and updates via email</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="emailNotif" checked>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="fw-semibold">SMS Notifications</div>
                                        <small class="text-muted">Get important alerts on your phone</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="smsNotif">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php if ($role === 'super_admin' || $role === 'admin'): ?>
                    <div class="tab-pane fade" id="settings-users" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-white font-weight-bold"><i class="bi bi-people me-2"></i>User Management</div>
                            <div class="card-body">
                                <?php if (!empty($user_add_success)): ?>
                                <div class="alert alert-success">User created successfully.</div>
                                <?php endif; ?>
                                <?php if (!empty($user_add_error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($user_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($user_update_success)): ?>
                                <div class="alert alert-success">User updated successfully.</div>
                                <?php endif; ?>
                                <?php if (!empty($user_update_error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($user_update_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($user_delete_success)): ?>
                                <div class="alert alert-success">User deleted successfully.</div>
                                <?php endif; ?>
                                <?php if (!empty($user_delete_error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($user_delete_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                                <form method="POST" action="dashboard.php#settings-content">
                                    <input type="hidden" name="add_user" value="1">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" name="name" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="addUserPassword" name="password" required>
                                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#addUserPassword" aria-label="Show/Hide Password"><i class="bi bi-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Role</label>
                                            <select class="form-select" name="role" required>
                                                <option value="viewer">Low Admin (Read-only)</option>
                                                <option value="admin">Admin</option>
                                                <option value="super_admin">Super Admin</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add User</button>
                                    </div>
                                </form>
                                <div class="table-responsive mt-4">
                                    <table class="table table-hover align-middle">
                                        <thead class="bg-light">
                                            <tr>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Created</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users as $u): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <?php $rb = ($u['role']==='super_admin'?'badge-role-super':($u['role']==='admin'?'badge-role-admin':'badge-role-viewer')); $rl = ($u['role']==='super_admin'?'Super Admin':($u['role']==='admin'?'Admin':'Low Admin')); ?>
                                                <td><span class="badge <?php echo $rb; ?>"><?php echo $rl; ?></span></td>
                                                <td><small class="text-muted"><?php echo isset($u['created_at']) ? htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8') : ''; ?></small></td>
                                                <td class="text-end">
                                                    <div class="table-actions">
                                                        <button 
                                                            class="btn-action btn-action--edit"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editUserModal"
                                                            data-id="<?php echo (int)$u['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-email="<?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-role="<?php echo htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            <?php if ($role === 'admin' && $u['role'] === 'super_admin'): ?>disabled<?php endif; ?>
                                                        ><i class="fas fa-edit"></i></button>
                                                        <form class="d-inline" method="POST" action="dashboard.php#settings-content" onsubmit="return confirm('Delete this user?');">
                                                            <input type="hidden" name="delete_user" value="1">
                                                            <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                            <button class="btn-action btn-action--delete"
                                                                <?php if (($role === 'admin' && $u['role'] === 'super_admin') || ((int)$u['id'] === (int)($_SESSION['user_id'] ?? 0))): ?>disabled<?php endif; ?>
                                                            ><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="settings-content-management" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-white font-weight-bold"><i class="bi bi-journal-plus me-2"></i>Blog Posts</div>
                                    <div class="card-body">
                                        <?php if (!empty($blog_add_success)): ?>
                                        <div class="alert alert-success">Blog post saved.</div>
                                        <?php endif; ?>
                                        <?php if (!empty($blog_add_error)): ?>
                                        <div class="alert alert-danger"><?php echo htmlspecialchars($blog_add_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                        <form method="POST" action="dashboard.php#settings-content" enctype="multipart/form-data">
                                            <input type="hidden" name="add_blog" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Title</label>
                                                <input type="text" class="form-control" name="title" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Content</label>
                                                <textarea class="form-control" name="content" rows="6" required></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Featured Image</label>
                                                <input class="form-control" type="file" name="image" accept="image/*">
                                                <small class="text-muted d-block mt-1">JPEG, PNG, or WebP. Max 5MB.</small>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="publishNow" name="publish" value="1">
                                                <label class="form-check-label" for="publishNow">Publish immediately</label>
                                            </div>
                                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Post</button>
                                        </form>
                                        <hr>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="bg-light">
                                                    <tr>
                                                        <th>Title</th>
                                                        <th>Status</th>
                                                        <th>Date</th>
                                                        <th class="text-end">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($blogs_list as $b): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                        <td>
                                                            <?php if ($b['status'] === 'published'): ?>
                                                            <span class="badge bg-success">Published</span>
                                                            <?php else: ?>
                                                            <span class="badge badge-status badge-status-draft">Draft</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><small class="text-muted"><?php echo htmlspecialchars($b['date'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                                        <td class="text-end">
                                                            <button 
                                                                class="btn btn-sm btn-primary"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editBlogModal"
                                                                data-id="<?php echo (int)$b['id']; ?>"
                                                                data-title="<?php echo htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-content="<?php echo htmlspecialchars($b['content'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-status="<?php echo htmlspecialchars($b['status'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            ><i class="bi bi-pencil"></i></button>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-white font-weight-bold"><i class="bi bi-lightbulb me-2"></i>User Ideas</div>
                                    <div class="card-body">
                                        <?php if (!empty($idea_update_success)): ?>
                                        <div class="alert alert-success">Idea updated.</div>
                                        <?php endif; ?>
                                        <?php if (!empty($idea_update_error)): ?>
                                        <div class="alert alert-danger"><?php echo htmlspecialchars($idea_update_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="bg-light">
                                                    <tr>
                                                        <th>Title</th>
                                                        <th>From</th>
                                                        <th>Submitted</th>
                                                        <th class="text-end">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($ideas_pending as $i): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($i['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div>
                                                                    <div class="fw-bold"><?php echo htmlspecialchars($i['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($i['email'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><small class="text-muted"><?php echo htmlspecialchars($i['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                                        <td class="text-end">
                                                            <form class="d-inline" method="POST" action="dashboard.php#settings-content">
                                                                <input type="hidden" name="approve_idea" value="1">
                                                                <input type="hidden" name="id" value="<?php echo (int)$i['id']; ?>">
                                                                <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i></button>
                                                            </form>
                                                            <form class="d-inline" method="POST" action="dashboard.php#settings-content" onsubmit="return confirm('Reject this idea?');">
                                                                <input type="hidden" name="reject_idea" value="1">
                                                                <input type="hidden" name="id" value="<?php echo (int)$i['id']; ?>">
                                                                <button class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <hr>
                                        <h6 class="mb-2">Approved Ideas</h6>
                                        <ul class="list-group">
                                            <?php foreach ($ideas_approved as $i): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <span><?php echo htmlspecialchars($i['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <small class="text-muted"><?php echo htmlspecialchars($i['approved_at'], ENT_QUOTES, 'UTF-8'); ?></small>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="card mb-4">
                            <div class="card-header bg-white font-weight-bold"><i class="bi bi-chat-left-text me-2"></i>Comments</div>
                            <div class="card-body">
                                <?php if (!empty($comment_update_success)): ?>
                                <div class="alert alert-success">Comment updated.</div>
                                <?php endif; ?>
                                <?php if (!empty($comment_update_error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($comment_update_error, ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                                <h6 class="mb-2">Pending Comments</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead class="bg-light">
                                            <tr>
                                                <th>Commenter</th>
                                                <th>Blog</th>
                                                <th>Excerpt</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($comments_pending as $c): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> <small class="text-muted">(<?php echo htmlspecialchars($c['email'], ENT_QUOTES, 'UTF-8'); ?>)</small></td>
                                                <td><?php echo htmlspecialchars($c['blog_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars(mb_strimwidth($c['content'], 0, 80, '...'), ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td class="text-end">
                                                    <form class="d-inline" method="POST" action="dashboard.php#settings-content">
                                                        <input type="hidden" name="approve_comment" value="1">
                                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                                        <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i></button>
                                                    </form>
                                                    <form class="d-inline ms-1" method="POST" action="dashboard.php#settings-content" onsubmit="return confirm('Reject this comment?');">
                                                        <input type="hidden" name="reject_comment" value="1">
                                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                                        <button class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <hr>
                                <h6 class="mb-2">Approved Comments</h6>
                                <ul class="list-group">
                                    <?php foreach ($comments_approved as $c): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> on <?php echo htmlspecialchars($c['blog_title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <small class="text-muted"><?php echo htmlspecialchars($c['approved_at'], ENT_QUOTES, 'UTF-8'); ?></small>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    </div>
        <?php if ($role === 'super_admin' || $role === 'admin'): ?>
        <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="dashboard.php#settings-content">
                        <div class="modal-body">
                            <input type="hidden" name="update_user" value="1">
                            <input type="hidden" name="id" id="editUserId">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="editUserName" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" id="editUserEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" id="editUserRole" name="role" required>
                                    <option value="viewer">Low Admin (Read-only)</option>
                                    <option value="admin">Admin</option>
                                    <?php if ($role === 'super_admin'): ?>
                                    <option value="super_admin">Super Admin</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password (optional)</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="editUserPassword" name="password" placeholder="Leave blank to keep current password">
                                    <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#editUserPassword" aria-label="Show/Hide Password"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($role === 'super_admin' || $role === 'admin'): ?>
        <div class="modal fade" id="editClientModal" tabindex="-1" aria-labelledby="editClientModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editClientModalLabel">Edit Client</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="editClientForm" method="POST" action="dashboard.php#clients-content" enctype="multipart/form-data">
                        <div class="modal-body">
                            <input type="hidden" name="update_client" value="1">
                            <input type="hidden" name="id" id="editClientId">
                            <div class="mb-3">
                                <label class="form-label">Client Name</label>
                                <input type="text" class="form-control" id="editClientName" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="editClientEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="editClientPhone" name="phone">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Industry</label>
                                <select class="form-select" id="editClientIndustry" name="industry">
                                    <option value="">Choose...</option>
                                    <option value="Tech">Technology</option>
                                    <option value="Consulting">Consulting</option>
                                    <option value="Finance">Finance</option>
                                    <option value="Healthcare">Healthcare</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="editClientStatus" name="status">
                                    <option value="active">Active</option>
                                    <option value="pending">Pending</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Projects Count</label>
                                <input type="number" class="form-control" id="editClientProjects" name="projects" min="0">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Client Photo</label>
                                <input type="file" class="form-control" id="editClientImage" name="image" accept="image/*">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($role === 'super_admin' || $role === 'admin'): ?>
        <div class="modal fade" id="editBlogModal" tabindex="-1" aria-labelledby="editBlogModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editBlogModalLabel">Edit Blog Post</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="dashboard.php#settings-content">
                        <div class="modal-body">
                            <input type="hidden" name="update_blog" value="1">
                            <input type="hidden" name="id" id="editBlogId">
                            <div class="mb-3">
                                <label class="form-label">Title</label>
                                <input type="text" class="form-control" id="editBlogTitle" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Content</label>
                                <textarea class="form-control" id="editBlogContent" name="content" rows="8" required></textarea>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="editBlogPublish" name="publish" value="1">
                                <label class="form-check-label" for="editBlogPublish">Publish</label>
                            </div>
                            <?php if (!empty($blog_update_success)): ?>
                            <div class="alert alert-success">Blog post updated.</div>
                            <?php endif; ?>
                            <?php if (!empty($blog_update_error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($blog_update_error, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Add Client Modal -->
    <div class="modal fade" id="addClientModal" tabindex="-1" aria-labelledby="addClientModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addClientModalLabel">Add New Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addClientModalForm" method="POST" action="dashboard.php#clients-content" enctype="multipart/form-data">
                        <input type="hidden" name="add_client" value="1">
                        <div class="mb-3">
                            <label for="clientName" class="form-label">Client Name</label>
                            <input type="text" class="form-control" id="clientName" name="name" placeholder="Enter client name" required>
                        </div>
                        <div class="mb-3">
                            <label for="clientEmail" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="clientEmail" name="email" placeholder="Enter email" required>
                        </div>
                        <div class="mb-3">
                            <label for="clientPhone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="clientPhone" name="phone" placeholder="Enter phone number">
                        </div>
                        <div class="mb-3">
                            <label for="clientIndustry" class="form-label">Industry</label>
                            <select class="form-select" id="clientIndustry" name="industry">
                                <option value="" selected>Choose...</option>
                                <option value="Tech">Technology</option>
                                <option value="Consulting">Consulting</option>
                                <option value="Finance">Finance</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="clientStatus" class="form-label">Status</label>
                            <select class="form-select" id="clientStatus" name="status">
                                <option value="active" selected>Active</option>
                                <option value="pending">Pending</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="clientProjects" class="form-label">Projects Count</label>
                            <input type="number" class="form-control" id="clientProjects" name="projects" value="0" min="0">
                        </div>
                        <div class="mb-3">
                            <label for="clientImage" class="form-label">Client Photo</label>
                            <input type="file" class="form-control" id="clientImage" name="image" accept="image/*">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" form="addClientModalForm">Save Client</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Project Modal -->
    <?php if ($role !== 'viewer'): ?>
    <div class="modal fade" id="addProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="dashboard.php#projects-content">
                    <div class="modal-body">
                        <input type="hidden" name="add_project" value="1">
                        <div class="mb-3">
                            <label class="form-label">Project Name</label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g. Website Redesign">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Client</label>
                            <select class="form-select" name="client_id">
                                <option value="">Select Client (Optional)</option>
                                <?php foreach ($clients_list as $cl): ?>
                                <option value="<?php echo $cl['id']; ?>"><?php echo htmlspecialchars($cl['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Budget ($)</label>
                                <input type="number" step="0.01" class="form-control" name="budget" placeholder="0.00">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="not_started">Not Started</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="on_hold">On Hold</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Project details..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Create Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Edit Project Modal -->
    <?php if ($role === 'super_admin' || $role === 'admin'): ?>
    <div class="modal fade" id="editProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="dashboard.php#projects-content">
                    <div class="modal-body">
                        <input type="hidden" name="update_project" value="1">
                        <input type="hidden" name="id" id="editProjectId">
                        <div class="mb-3">
                            <label class="form-label">Project Name</label>
                            <input type="text" class="form-control" name="name" id="editProjectName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Client</label>
                            <select class="form-select" name="client_id" id="editProjectClient">
                                <option value="">Select Client (Optional)</option>
                                <?php foreach ($clients_list as $cl): ?>
                                <option value="<?php echo $cl['id']; ?>"><?php echo htmlspecialchars($cl['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" id="editProjectStart">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" name="end_date" id="editProjectEnd">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Budget ($)</label>
                                <input type="number" step="0.01" class="form-control" name="budget" id="editProjectBudget">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="editProjectStatus">
                                    <option value="not_started">Not Started</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="on_hold">On Hold</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="editProjectDescription" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Project</button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-vY3ZC0GkK1fU2rVn3rKq2QG3R3V8lD2qS6kLkQyVQnGk1iJzO4lTY0D8pU8sFvZf" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
    <script>
    window.dashboardData = {
        revenue: <?php echo json_encode($revenue_data); ?>,
        months: <?php echo json_encode($months_labels); ?>,
        projectStatus: <?php echo json_encode($project_stats); ?>,
        clientGrowth: <?php echo json_encode($client_growth_data); ?>
    };
    </script>
    <!-- Dashboard Script -->
    <script src="js/dashboard.js"></script>
    <script>
        // Edit Project Modal Population
        var editProjectModal = document.getElementById('editProjectModal');
        if (editProjectModal) {
            editProjectModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var name = button.getAttribute('data-name');
                var clientId = button.getAttribute('data-client');
                var status = button.getAttribute('data-status');
                var start = button.getAttribute('data-start');
                var end = button.getAttribute('data-end');
                var budget = button.getAttribute('data-budget');
                var description = button.getAttribute('data-description');

                var modal = this;
                modal.querySelector('#editProjectId').value = id;
                modal.querySelector('#editProjectName').value = name;
                modal.querySelector('#editProjectClient').value = clientId;
                modal.querySelector('#editProjectStatus').value = status;
                modal.querySelector('#editProjectStart').value = start;
                modal.querySelector('#editProjectEnd').value = end;
                modal.querySelector('#editProjectBudget').value = budget;
                modal.querySelector('#editProjectDescription').value = description;
            });
        }

        // Edit Task Modal Population
        var editTaskModal = document.getElementById('editTaskModal');
        if (editTaskModal) {
            editTaskModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var title = button.getAttribute('data-title');
                var project = button.getAttribute('data-project');
                var status = button.getAttribute('data-status');
                var priority = button.getAttribute('data-priority');
                var due = button.getAttribute('data-due');

                var modal = this;
                modal.querySelector('#editTaskId').value = id;
                modal.querySelector('#editTaskTitle').value = title;
                modal.querySelector('#editTaskProject').value = project;
                modal.querySelector('#editTaskStatus').value = status;
                modal.querySelector('#editTaskPriority').value = priority;
                modal.querySelector('#editTaskDue').value = due;
            });
        }
    </script>
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    themeSystem: 'bootstrap5',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: <?php 
                        $js_events = [];
                        foreach ($events_list as $ev) {
                            $color = '#337A83'; // Primary
                            if ($ev['type'] === 'meeting') $color = '#0d6efd';
                            if ($ev['type'] === 'deadline') $color = '#dc3545';
                            if ($ev['type'] === 'holiday') $color = '#198754';
                            
                            $js_events[] = [
                                'id' => $ev['id'],
                                'title' => $ev['title'],
                                'start' => str_replace(' ', 'T', $ev['start_date']),
                                'end' => $ev['end_date'] ? str_replace(' ', 'T', $ev['end_date']) : null,
                                'backgroundColor' => $color,
                                'borderColor' => $color
                            ];
                        }
                        echo json_encode($js_events); 
                    ?>,
                    eventClick: function(info) {
                        <?php if ($role !== 'viewer'): ?>
                        if (confirm('Delete event "' + info.event.title + '"?')) {
                            var form = document.createElement('form');
                            form.method = 'POST';
                            form.action = 'dashboard.php#calendar-content';
                            
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'delete_event';
                            input.value = '1';
                            form.appendChild(input);
                            
                            var idInput = document.createElement('input');
                            idInput.type = 'hidden';
                            idInput.name = 'id';
                            idInput.value = info.event.id;
                            form.appendChild(idInput);
                            
                            document.body.appendChild(form);
                            form.submit();
                        }
                        <?php endif; ?>
                    }
                });
                
                // Refresh calendar when tab is shown
                var calendarTab = document.querySelector('a[data-target="calendar-content"]');
                if (calendarTab) {
                    calendarTab.addEventListener('click', function() {
                        setTimeout(function() { 
                            calendar.render(); 
                            calendar.updateSize(); 
                        }, 200);
                    });
                }
                
                calendar.render();
            }
        });
    </script>

    <script>
    function openEditEventModal(event) {
        var modal = new bootstrap.Modal(document.getElementById('editEventModal'));
        document.getElementById('editEventId').value = event.id;
        document.getElementById('editEventTitle').value = event.title;
        
        // Format date for datetime-local input (YYYY-MM-DDTHH:MM)
        if (event.start_date) {
            var start = event.start_date.replace(' ', 'T').substring(0, 16);
            document.getElementById('editEventStart').value = start;
        }
        
        if (event.end_date) {
            var end = event.end_date.replace(' ', 'T').substring(0, 16);
            document.getElementById('editEventEnd').value = end;
        } else {
            document.getElementById('editEventEnd').value = '';
        }
        
        document.getElementById('editEventType').value = event.type || 'event';
        document.getElementById('editEventDesc').value = event.description || '';
        
        modal.show();
    }
    </script>
</body>

</html>


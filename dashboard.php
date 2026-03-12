<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$user_name = $_SESSION['user_name'] ?? 'User';

// Fetch users from the database
$users = [];
try {
    $stmt = $pdo->query('SELECT id, name, email, role FROM users ORDER BY created_at DESC');
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Fetch events from the database
$events = [];
try {
    $stmt = $pdo->query('SELECT id, title, start_date, end_date, venue_type, location_name, meeting_link, description FROM events ORDER BY start_date DESC');
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Filter events for the notification dropdown: only those not more than 2 days overdue
$notification_events = array_filter($events, function($e) {
    $event_date = strtotime($e['start_date']);
    $cutoff = strtotime('-2 days');
    return $event_date >= $cutoff;
});

// Fetch projects from the database
$projects = [];
try {
    $stmt = $pdo->query('SELECT p.*, c.name AS client_name FROM projects p LEFT JOIN clients c ON p.client_id = c.id ORDER BY p.created_at DESC');
    $projects = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

$project_status_counts = [
    'not_started' => 0,
    'in_progress' => 0,
    'on_hold' => 0,
    'completed' => 0
];
$project_budgets = [];
$project_titles = [];
foreach ($projects as $project) {
    if (isset($project['status']) && array_key_exists($project['status'], $project_status_counts)) {
        $project_status_counts[$project['status']]++;
    }
    $project_budgets[] = (float)($project['budget'] ?? 0);
    $project_titles[] = $project['title'] ?? 'Untitled';
}

// Fetch clients from the database
$clients = [];
$industry_counts = [];
try {
    $stmt = $pdo->query('SELECT id, name, email, phone, industry FROM clients ORDER BY created_at DESC');
    $clients = $stmt->fetchAll();
    foreach ($clients as $client) {
        $ind = $client['industry'] ?: 'Unknown';
        $industry_counts[$ind] = ($industry_counts[$ind] ?? 0) + 1;
    }
} catch (PDOException $e) {
    // handle error
}

// Fetch messages for the current user
$messages = [];
try {
    $stmt = $pdo->prepare('SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.recipient_id = ? OR m.recipient_id IS NULL ORDER BY m.created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $messages = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Fetch publications
$publications = [];
try {
    $stmt = $pdo->query('SELECT p.*, u.name AS author_name FROM publications p JOIN users u ON p.author_id = u.id ORDER BY p.created_at DESC');
    $publications = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Fetch quotations
$quotations = [];
try {
    $stmt = $pdo->query('SELECT q.*, c.name AS client_name, c.email AS client_email FROM quotations q JOIN clients c ON q.client_id = c.id ORDER BY q.created_at DESC');
    $quotations = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Fetch contacts/queries
$queries = [];
try {
    $stmt = $pdo->query('SELECT * FROM contacts ORDER BY created_at DESC');
    $queries = $stmt->fetchAll();
} catch (PDOException $e) {
    // handle error
}

// Count unread queries for notification badge
$unread_queries_count = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'new'");
    $unread_queries_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    // handle error
}

// Fetch newsletter subscribers
$subscribers = [];
$subscribers_count = 0;
try {
    $stmt = $pdo->query('SELECT id, email, created_at FROM newsletter_subscribers ORDER BY created_at DESC');
    $subscribers = $stmt->fetchAll();
    $subscribers_count = count($subscribers);
} catch (PDOException $e) {
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Consultancy</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link rel="preload" as="script" href="https://cdn.jsdelivr.net/npm/chart.js">
    <style>
        .card-title { font-size: 2rem; font-weight: bold; }
        .sidebar-nav ul li a { cursor: pointer; }
        .main-content > div { display: none; }
        #home-content { display: block; }
        .chart-container { position: relative; height: 300px; }
        .message-snippet { max-width: 360px; line-height: 1.45; max-height: calc(1.45em * 2); overflow: hidden; white-space: normal; overflow-wrap: anywhere; display: block; line-clamp: 2; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .message-snippet b, .message-snippet strong { font-weight: 700; }
        .message-snippet i, .message-snippet em { font-style: italic; }
        .message-snippet u { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 2px; }
        .message-snippet a { color: #0d6efd; text-decoration: underline; }
        .message-snippet ul, .message-snippet ol { padding-left: 1rem; margin: 0; }
        .message-snippet p { margin: 0; }

        .rich-html { line-height: 1.55; color: #212529; }
        .rich-html b, .rich-html strong { font-weight: 700; }
        .rich-html i, .rich-html em { font-style: italic; }
        .rich-html u { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 3px; }
        .rich-html p { margin-bottom: .5rem; }
        .rich-html ul, .rich-html ol { padding-left: 1.25rem; margin-bottom: .5rem; }
        .rich-html li { margin: .125rem 0; }
        .rich-html a { color: #0d6efd; text-decoration: underline; }
    </style>
</head>
<body>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="addUserForm" action="user_crud.php" method="POST">
              <input type="hidden" name="action" value="create">
              <div class="mb-3">
                <label for="addName" class="form-label">Name</label>
                <input type="text" class="form-control" id="addName" name="name" required>
              </div>
              <div class="mb-3">
                <label for="addEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="addEmail" name="email" required>
              </div>
              <div class="mb-3">
                <label for="addPassword" class="form-label">Password</label>
                <input type="password" class="form-control" id="addPassword" name="password" required>
              </div>
              <div class="mb-3">
                <label for="addRole" class="form-label">Role</label>
                <select class="form-select" id="addRole" name="role">
                  <option value="viewer">Viewer</option>
                  <option value="editor">Editor</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Add User</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editUserForm" action="user_crud.php" method="POST">
              <input type="hidden" name="action" value="update">
              <input type="hidden" id="editUserId" name="id">
              <div class="mb-3">
                <label for="editName" class="form-label">Name</label>
                <input type="text" class="form-control" id="editName" name="name" required>
              </div>
              <div class="mb-3">
                <label for="editEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="editEmail" name="email" required>
              </div>
              <div class="mb-3">
                <label for="editPassword" class="form-label">Password (leave blank to keep current password)</label>
                <input type="password" class="form-control" id="editPassword" name="password">
              </div>
              <div class="mb-3">
                <label for="editRole" class="form-label">Role</label>
                <select class="form-select" id="editRole" name="role">
                  <option value="viewer">Viewer</option>
                  <option value="editor">Editor</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Client Modal -->
    <div class="modal fade" id="editClientModal" tabindex="-1" aria-labelledby="editClientModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editClientModalLabel">Edit Client</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editClientForm" action="client_crud.php" method="POST">
              <input type="hidden" name="action" value="update">
              <input type="hidden" id="editClientId" name="id">
              <div class="mb-3">
                <label for="editClientName" class="form-label">Name</label>
                <input type="text" class="form-control" id="editClientName" name="name" required>
              </div>
              <div class="mb-3">
                <label for="editClientEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="editClientEmail" name="email" required>
              </div>
              <div class="mb-3">
                <label for="editClientPhone" class="form-label">Phone</label>
                <input type="text" class="form-control" id="editClientPhone" name="phone">
              </div>
              <div class="mb-3">
                <label for="editClientIndustry" class="form-label">Industry</label>
                <input type="text" class="form-control" id="editClientIndustry" name="industry">
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Project Modal -->
    <div class="modal fade" id="editProjectModal" tabindex="-1" aria-labelledby="editProjectModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editProjectModalLabel">Edit Project</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editProjectForm" action="project_crud.php" method="POST">
              <input type="hidden" name="action" value="update">
              <input type="hidden" id="editProjectId" name="id">
              <div class="mb-3">
                <label for="editProjectTitle" class="form-label">Title</label>
                <input type="text" class="form-control" id="editProjectTitle" name="title" required>
              </div>
              <div class="mb-3">
                <label for="editProjectClient" class="form-label">Client</label>
                <select class="form-select" id="editProjectClient" name="client_id" required>
                    <option value="">Select Client</option>
                    <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['name']); ?></option>
                    <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label for="editProjectStatus" class="form-label">Status</label>
                <select class="form-select" id="editProjectStatus" name="status">
                    <option value="not_started">Not Started</option>
                    <option value="in_progress">In Progress</option>
                    <option value="on_hold">On Hold</option>
                    <option value="completed">Completed</option>
                </select>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="editProjectStartDate" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="editProjectStartDate" name="start_date">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="editProjectEndDate" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="editProjectEndDate" name="end_date">
                </div>
              </div>
              <div class="mb-3">
                <label for="editProjectBudget" class="form-label">Budget (RWF)</label>
                <input type="number" step="1" class="form-control" id="editProjectBudget" name="budget">
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Event Modal -->
    <div class="modal fade" id="editEventModal" tabindex="-1" aria-labelledby="editEventModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editEventModalLabel">Edit Event</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editEventForm" action="event_crud.php" method="POST">
              <input type="hidden" name="action" value="update">
              <input type="hidden" id="editEventId" name="id">
              <div class="mb-3">
                <label for="editEventTitle" class="form-label">Title</label>
                <input type="text" class="form-control" id="editEventTitle" name="title" required>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="editEventStartDate" class="form-label">Start Date</label>
                    <input type="datetime-local" class="form-control" id="editEventStartDate" name="start_date" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="editEventEndDate" class="form-label">End Date</label>
                    <input type="datetime-local" class="form-control" id="editEventEndDate" name="end_date" required>
                </div>
              </div>
              <div class="mb-3">
                <label for="editEventVenueType" class="form-label">Venue Type</label>
                <select class="form-select" id="editEventVenueType" name="venue_type" onchange="toggleEditVenueFields(this.value)">
                    <option value="physical">Physical Location</option>
                    <option value="online">Online Meeting</option>
                </select>
              </div>
              <div class="mb-3" id="editLocationField">
                <label for="editEventLocation" class="form-label">Place Name / Address</label>
                <input type="text" class="form-control" id="editEventLocation" name="location_name">
              </div>
              <div class="mb-3" id="editLinkField" style="display:none;">
                <label for="editEventLink" class="form-label">Meeting Link</label>
                <input type="url" class="form-control" id="editEventLink" name="meeting_link" placeholder="https://zoom.us/j/...">
              </div>
              <div class="mb-3">
                <label for="editEventDescription" class="form-label">Description</label>
                <textarea class="form-control" id="editEventDescription" name="description" rows="3"></textarea>
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Publication Modal -->
    <div class="modal fade" id="editPublicationModal" tabindex="-1" aria-labelledby="editPublicationModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editPublicationModalLabel">Edit Publication</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editPublicationForm" action="publication_crud.php" method="POST" enctype="multipart/form-data">
              <input type="hidden" name="action" value="update">
              <input type="hidden" id="editPublicationId" name="id">
              <div class="mb-3">
                <label for="editPublicationTitle" class="form-label">Title</label>
                <input type="text" class="form-control" id="editPublicationTitle" name="title" required>
              </div>
              <div class="mb-3">
                <label for="editPublicationContent" class="form-label">Content</label>
                <textarea class="form-control richtext" id="editPublicationContent" name="content" rows="4" required></textarea>
                <small class="text-muted">Format your content with headings, bold, lists, and links.</small>
              </div>
              <div class="mb-3">
                <label for="editPublicationImage" class="form-label">Image (optional)</label>
                <input type="file" class="form-control" id="editPublicationImage" name="image" accept="image/*">
              </div>
              <div class="mb-3">
                <label for="editPublicationStatus" class="form-label">Status</label>
                <select class="form-select" id="editPublicationStatus" name="status">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="viewQueryModal" tabindex="-1" aria-labelledby="viewQueryModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="viewQueryModalLabel">Query Details</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
              <div class="mb-2">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" id="viewQueryName" readonly>
              </div>
              <div class="mb-2">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" id="viewQueryEmail" readonly>
              </div>
              <div class="mb-2">
                <label class="form-label">Subject</label>
                <input type="text" class="form-control" id="viewQuerySubject" readonly>
              </div>
              <div class="mb-2">
                <label class="form-label">Message</label>
                <div class="form-control bg-light rich-html" id="viewQueryMessage" style="min-height: 160px; overflow:auto;"></div>
              </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Reply Query Modal -->
    <div class="modal fade" id="replyQueryModal" tabindex="-1" aria-labelledby="replyQueryModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="replyQueryModalLabel">Reply to Query</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="replyQueryForm" action="contact_crud.php" method="POST">
              <input type="hidden" name="action" value="reply">
              <input type="hidden" id="replyQueryId" name="id">
              <div class="mb-3">
                <label class="form-label">Recipient Email</label>
                <input type="email" class="form-control" id="replyRecipientEmail" name="recipient_email" readonly>
              </div>
              <div class="mb-3">
                <label class="form-label">Subject</label>
                <input type="text" class="form-control" id="replyOriginalSubject" name="original_subject" readonly>
              </div>
              <div class="mb-3">
                <label class="form-label">Your Reply</label>
                <textarea class="form-control richtext" name="reply_message" rows="5" required></textarea>
                <small class="text-muted">Use bold, italic, lists, and links to format your reply.</small>
              </div>
              <button type="submit" class="btn btn-primary">Send Reply</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <img src="img/logo.jpg" alt="Company Logo" class="sidebar-logo">
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="#home"><i class="fas fa-home me-2"></i><span>Home</span></a></li>
                    <li><a href="#users"><i class="fas fa-users me-2"></i><span>Users</span></a></li>
                    <li><a href="#projects"><i class="fas fa-project-diagram me-2"></i><span>Projects</span></a></li>
                    <li><a href="#clients"><i class="fas fa-user-tie me-2"></i><span>Clients</span></a></li>
                    <li><a href="#events"><i class="fas fa-calendar-alt me-2"></i><span>Events</span></a></li>
                    <li><a href="#quotations"><i class="fas fa-file-invoice-dollar me-2"></i><span>Quotations</span></a></li>
                    <li><a href="#publications"><i class="fas fa-book-open me-2"></i><span>Publications</span></a></li>
                    <li><a href="#subscribers"><i class="fas fa-user-plus me-2"></i><span>Subscribers</span></a></li>
                    <li><a href="#queries"><i class="fas fa-question-circle me-2"></i><span>Queries</span><span class="badge bg-danger ms-2"><?php echo (int)$unread_queries_count; ?></span></a></li>
                    <li><a href="#messages"><i class="fas fa-envelope me-2"></i><span>Messages</span></a></li>
                    <li class="logout-item"><a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i><span>Logout</span></a></li>
                </ul>
            </nav>
        </div>
        <div class="main-content">
            <header class="dashboard-header">
                <div class="welcome-message">
                    <h1>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h1>
                </div>
                <div class="notifications">
                    <div class="notification-icon">
                        <i class="fa fa-calendar-alt me-1"></i>
                        <span class="d-none d-md-inline">Events</span>
                        <span class="notification-count"><?php echo count($notification_events); ?></span>
                    </div>
                    <div class="notification-dropdown">
                        <div class="notification-header">
                            <h5>Upcoming Events</h5>
                        </div>
                        <div class="notification-body">
                            <?php if (empty($notification_events)): ?>
                                <div class="notification-item">No upcoming events.</div>
                            <?php else: ?>
                                <?php foreach ($notification_events as $event): ?>
                                    <div class="notification-item">
                                        <div class="notification-title"><?php echo htmlspecialchars($event['title']); ?></div>
                                        <div class="notification-time"><?php echo date('M d, Y H:i', strtotime($event['start_date'])); ?></div>
                                        <div class="notification-venue small">
                                            <?php if (($event['venue_type'] ?? 'physical') === 'online'): ?>
                                                <i class="fa fa-video text-success"></i> Online
                                                <?php if (!empty($event['meeting_link'])): ?>
                                                    - <a href="<?php echo htmlspecialchars($event['meeting_link']); ?>" target="_blank">Join</a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <i class="fa fa-map-marker-alt text-secondary"></i> <?php echo htmlspecialchars($event['location_name'] ?? 'TBD'); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </header>

            <?php if (isset($_SESSION['flash'])): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($_SESSION['flash']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <!-- Home Section -->
            <div id="home-content">
                <p class="lead">System Overview & Analytics</p>

                <div class="row">
                    <div class="col-md-3">
                        <div class="summary-card">
                            <div class="summary-icon bg-primary-soft text-primary"><i class="fas fa-users"></i></div>
                            <div class="summary-details">
                                <span class="summary-label">Total Users</span>
                                <h2 class="summary-count"><?php echo count($users); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="summary-card">
                            <div class="summary-icon bg-success-soft text-success"><i class="fas fa-user-tie"></i></div>
                            <div class="summary-details">
                                <span class="summary-label">Total Clients</span>
                                <h2 class="summary-count"><?php echo count($clients); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="summary-card">
                            <div class="summary-icon bg-info-soft text-info"><i class="fas fa-project-diagram"></i></div>
                            <div class="summary-details">
                                <span class="summary-label">Total Projects</span>
                                <h2 class="summary-count"><?php echo count($projects); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="summary-card">
                            <div class="summary-icon bg-warning-soft text-warning"><i class="fas fa-envelope"></i></div>
                            <div class="summary-details">
                                <span class="summary-label">Messages</span>
                                <h2 class="summary-count"><?php echo count($messages); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Project Status</h6></div>
                            <div class="card-body"><div class="chart-container"><canvas id="projectStatusChart"></canvas></div></div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Project Budgets</h6></div>
                            <div class="card-body"><div class="chart-container"><canvas id="projectBudgetChart"></canvas></div></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Clients by Industry</h6></div>
                            <div class="card-body"><div class="chart-container"><canvas id="industryChart"></canvas></div></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Users Section -->
            <div id="users-content">
                <h2>Users Management</h2>
                <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">Add New User</button>
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($user['role']); ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal" 
                                    data-id="<?php echo (int)$user['id']; ?>" data-name="<?php echo htmlspecialchars($user['name']); ?>" 
                                    data-email="<?php echo htmlspecialchars($user['email']); ?>" data-role="<?php echo htmlspecialchars($user['role']); ?>">Edit</button>
                                <form class="d-inline" method="POST" action="user_crud.php" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Projects Section -->
            <div id="projects-content">
                <h2>Projects Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Add New Project</h5>
                    <form action="project_crud.php" method="POST" class="row g-3">
                        <input type="hidden" name="action" value="create">
                        <div class="col-md-6"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
                        <div class="col-md-6"><label class="form-label">Client</label>
                            <select class="form-select" name="client_id" required><option value="">Select Client</option>
                                <?php foreach ($clients as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Status</label>
                            <select class="form-select" name="status"><option value="not_started">Not Started</option><option value="in_progress">In Progress</option><option value="on_hold">On Hold</option><option value="completed">Completed</option></select></div>
                        <div class="col-md-4"><label class="form-label">Start Date</label><input type="date" class="form-control" name="start_date"></div>
                        <div class="col-md-4"><label class="form-label">End Date</label><input type="date" class="form-control" name="end_date"></div>
                        <div class="col-md-12"><label class="form-label">Budget (RWF)</label><input type="number" step="1" class="form-control" name="budget"></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Add Project</button></div>
                    </form>
                </div>
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Title</th><th>Client</th><th>Status</th><th>Dates</th><th>Budget</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['title'] ?? 'Untitled Project'); ?></td>
                            <td><?php echo htmlspecialchars($p['client_name'] ?? 'N/A'); ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($p['status'] ?? 'unknown'); ?></span></td>
                            <td><small><?php echo htmlspecialchars($p['start_date'] ?? ''); ?> to <?php echo htmlspecialchars($p['end_date'] ?? ''); ?></small></td>
                            <td>RWF <?php echo number_format((float)($p['budget'] ?? 0), 0); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProjectModal" 
                                    data-id="<?php echo (int)($p['id'] ?? 0); ?>" data-title="<?php echo htmlspecialchars($p['title'] ?? ''); ?>" 
                                    data-client-id="<?php echo (int)($p['client_id'] ?? 0); ?>" data-status="<?php echo htmlspecialchars($p['status'] ?? ''); ?>" 
                                    data-start-date="<?php echo htmlspecialchars($p['start_date'] ?? ''); ?>" data-end-date="<?php echo htmlspecialchars($p['end_date'] ?? ''); ?>" 
                                    data-budget="<?php echo htmlspecialchars($p['budget'] ?? ''); ?>">Edit</button>
                                <form class="d-inline" method="POST" action="project_crud.php" onsubmit="return confirm('Delete this project?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Clients Section -->
            <div id="clients-content">
                <h2>Clients Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Add New Client</h5>
                    <form action="client_crud.php" method="POST" class="row g-3">
                        <input type="hidden" name="action" value="create">
                        <div class="col-md-6"><label class="form-label">Name</label><input type="text" class="form-control" name="name" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone"></div>
                        <div class="col-md-6"><label class="form-label">Industry</label><input type="text" class="form-control" name="industry"></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Add Client</button></div>
                    </form>
                </div>
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Industry</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['name']); ?></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><?php echo htmlspecialchars($c['phone']); ?></td>
                            <td><?php echo htmlspecialchars($c['industry']); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editClientModal" 
                                    data-id="<?php echo (int)$c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" 
                                    data-email="<?php echo htmlspecialchars($c['email']); ?>" data-phone="<?php echo htmlspecialchars($c['phone']); ?>" 
                                    data-industry="<?php echo htmlspecialchars($c['industry']); ?>">Edit</button>
                                <form class="d-inline" method="POST" action="client_crud.php" onsubmit="return confirm('Delete this client?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Events Section -->
            <div id="events-content">
                <h2>Events Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Add New Event</h5>
                    <form action="event_crud.php" method="POST" class="row g-3">
                        <input type="hidden" name="action" value="create">
                        <div class="col-md-12"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
                        <div class="col-md-6"><label class="form-label">Start Date</label><input type="datetime-local" class="form-control" name="start_date" required></div>
                        <div class="col-md-6"><label class="form-label">End Date</label><input type="datetime-local" class="form-control" name="end_date" required></div>
                        <div class="col-md-4">
                            <label class="form-label">Venue Type</label>
                            <select class="form-select" name="venue_type" onchange="toggleAddVenueFields(this.value)">
                                <option value="physical">Physical Location</option>
                                <option value="online">Online Meeting</option>
                            </select>
                        </div>
                        <div class="col-md-8" id="addLocationField">
                            <label class="form-label">Place Name / Address</label>
                            <input type="text" class="form-control" name="location_name">
                        </div>
                        <div class="col-md-8" id="addLinkField" style="display:none;">
                            <label class="form-label">Meeting Link</label>
                            <input type="url" class="form-control" name="meeting_link" placeholder="https://zoom.us/j/...">
                        </div>
                        <div class="col-md-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Add Event</button></div>
                    </form>
                </div>
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Title</th><th>Start</th><th>Venue</th><th>Description</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $e): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($e['title']); ?></td>
                            <td><small><?php echo date('M d, H:i', strtotime($e['start_date'])); ?></small></td>
                            <td>
                                <?php if (($e['venue_type'] ?? 'physical') === 'online'): ?>
                                    <span class="badge bg-success">Online</span>
                                    <?php if (!empty($e['meeting_link'])): ?>
                                        <br><a href="<?php echo htmlspecialchars($e['meeting_link']); ?>" target="_blank" class="small">Join Link</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Physical</span>
                                    <?php if (!empty($e['location_name'])): ?>
                                        <br><small><?php echo htmlspecialchars($e['location_name']); ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><small><?php echo htmlspecialchars($e['description'] ?? ''); ?></small></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEventModal" 
                                    data-id="<?php echo (int)$e['id']; ?>" data-title="<?php echo htmlspecialchars($e['title']); ?>" 
                                    data-start-date="<?php echo $e['start_date']; ?>" data-end-date="<?php echo $e['end_date']; ?>" 
                                    data-venue-type="<?php echo htmlspecialchars($e['venue_type'] ?? 'physical'); ?>"
                                    data-location-name="<?php echo htmlspecialchars($e['location_name'] ?? ''); ?>"
                                    data-meeting-link="<?php echo htmlspecialchars($e['meeting_link'] ?? ''); ?>"
                                    data-description="<?php echo htmlspecialchars($e['description'] ?? ''); ?>">Edit</button>
                                <form class="d-inline" method="POST" action="event_crud.php" onsubmit="return confirm('Delete event?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quotations Section -->
            <div id="quotations-content">
                <h2>Quotations Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Create New Quotation</h5>
                    <form action="quotation_crud.php" method="POST" id="quotationForm">
                        <input type="hidden" name="action" value="create">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Client</label>
                                <select class="form-select" name="client_id" required>
                                    <option value="">Select Client</option>
                                    <?php foreach ($clients as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Quotation #</label>
                                <input type="text" class="form-control" name="quotation_number" value="QUO-<?php echo time(); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Issue Date</label>
                                <input type="date" class="form-control" name="issue_date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div id="quotationItems" class="mt-4">
                            <div class="row g-2 mb-2 align-items-center">
                                <div class="col-md-5 d-flex align-items-center">
                                    <h6 class="mb-0">Items</h6>
                                    <button type="button" class="btn btn-sm btn-primary rounded-circle ms-2" style="width: 24px; height: 24px; padding: 0; line-height: 24px;" onclick="addQuotationItem()" title="Add Item">
                                        <i class="fas fa-plus fa-xs"></i>
                                    </button>
                                </div>
                                <div class="col-md-2"><h6>Qty</h6></div>
                                <div class="col-md-2"><h6>Unit Price</h6></div>
                                <div class="col-md-2"><h6>Amount</h6></div>
                                <div class="col-md-1"></div>
                            </div>
                            <div class="item-row row g-2 mb-2">
                                <div class="col-md-5"><input type="text" class="form-control" name="items[0][description]" placeholder="Item" required></div>
                                <div class="col-md-2"><input type="number" class="form-control" name="items[0][quantity]" placeholder="Qty" value="1" step="0.1" oninput="calculateQuotationTotals()" required></div>
                                <div class="col-md-2"><input type="number" class="form-control" name="items[0][unit_price]" placeholder="Price (RWF)" step="1" oninput="calculateQuotationTotals()" required></div>
                                <div class="col-md-2"><input type="text" class="form-control item-total" value="0" readonly></div>
                                <div class="col-md-1"></div>
                            </div>
                        </div>
                        <div class="mt-2 mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-circle" style="width: 30px; height: 30px; padding: 0; line-height: 30px;" onclick="addQuotationItem()" title="Add Item">
                                <i class="fas fa-plus"></i>
                            </button>
                            <span class="ms-2 text-muted small">Add more items</span>
                        </div>
                        <div class="d-flex justify-content-end align-items-center mt-3">
                            <div class="h5 mb-0">Grand Total: <span id="quotationGrandTotal" class="text-primary">RWF 0</span></div>
                        </div>
                        
                        <div class="mt-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2"></textarea>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Generate Quotation</button>
                        </div>
                    </form>
                </div>

                <table class="table table-hover mt-4">
                    <thead class="table-dark">
                        <tr><th>#</th><th>Client</th><th>Date</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quotations as $q): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($q['quotation_number']); ?></td>
                            <td><?php echo htmlspecialchars($q['client_name']); ?></td>
                            <td><?php echo htmlspecialchars($q['issue_date']); ?></td>
                            <td>RWF <?php echo number_format((float)$q['total_amount'], 0); ?></td>
                            <td><span class="badge bg-info"><?php echo ucfirst($q['status']); ?></span></td>
                            <td>
                                <a href="generate_pdf.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-outline-danger" target="_blank">
                                    <i class="fas fa-file-pdf me-1"></i>PDF
                                </a>
                                <form class="d-inline" method="POST" action="quotation_crud.php">
                                    <input type="hidden" name="action" value="send_email">
                                    <input type="hidden" name="id" value="<?php echo $q['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('Send this quotation to <?php echo htmlspecialchars($q['client_email']); ?>?')">
                                        <i class="fas fa-paper-plane me-1"></i>Send
                                    </button>
                                </form>
                                <form class="d-inline" method="POST" action="quotation_crud.php" onsubmit="return confirm('Delete quotation?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $q['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Publications Section -->
            <div id="publications-content">
                <h2>Publications Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Add New Publication</h5>
                    <form action="publication_crud.php" method="POST" class="row g-3" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="create">
                        <div class="col-md-12"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
                        <div class="col-md-12"><label class="form-label">Content</label><textarea class="form-control richtext" name="content" rows="4" required></textarea></div>
                        <div class="col-md-6"><label class="form-label">Image</label><input type="file" class="form-control" name="image" accept="image/*"></div>
                        <div class="col-md-6"><label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Add Publication</button></div>
                    </form>
                </div>
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Title</th><th>Author</th><th>Status</th><th>Created</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($publications as $pub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pub['title']); ?></td>
                            <td><?php echo htmlspecialchars($pub['author_name']); ?></td>
                            <td>
                                <span class="badge <?php echo $pub['status'] === 'published' ? 'bg-success' : 'bg-warning'; ?>">
                                    <?php echo ucfirst($pub['status']); ?>
                                </span>
                            </td>
                            <td><small><?php echo date('M d, Y', strtotime($pub['created_at'])); ?></small></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPublicationModal" 
                                    data-id="<?php echo (int)$pub['id']; ?>" data-title="<?php echo htmlspecialchars($pub['title']); ?>" 
                                    data-content="<?php echo htmlspecialchars($pub['content']); ?>" 
                                    data-status="<?php echo htmlspecialchars($pub['status']); ?>">Edit</button>
                                <form class="d-inline" method="POST" action="publication_crud.php" onsubmit="return confirm('Delete publication?');">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$pub['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Subscribers Section -->
            <div id="subscribers-content">
                <h2>Newsletter Subscribers</h2>
                <div class="card p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div><span class="badge bg-primary">Total: <?php echo (int)$subscribers_count; ?></span></div>
                        <div>
                            <a href="newsletter_admin.php?action=export" class="btn btn-sm btn-outline-success"><i class="fas fa-file-export me-1"></i>Export CSV</a>
                        </div>
                    </div>
                </div>
                <div class="card p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr><th>Email</th><th>Subscribed</th><th style="width: 120px;">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscribers as $s): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($s['email']); ?></td>
                                <td><small><?php echo date('M d, Y H:i', strtotime($s['created_at'])); ?></small></td>
                                <td>
                                    <form class="d-inline" method="POST" action="newsletter_admin.php" onsubmit="return confirm('Delete this subscriber?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($subscribers)): ?>
                            <tr><td colspan="3" class="text-muted">No subscribers yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Queries Section -->
            <div id="queries-content">
                <h2>Queries Management</h2>
                <div class="card p-3 mb-4">
                    <h5>Latest Queries</h5>
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($queries as $q): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($q['name']); ?></td>
                                <td><?php echo htmlspecialchars($q['email']); ?></td>
                                <td><?php echo htmlspecialchars($q['subject']); ?></td>
                                <td>
                                    <div class="message-snippet" title="<?php echo htmlspecialchars($q['message']); ?>">
                                        <?php 
                                            $allowed = '<strong><b><em><i><u><br><p><ul><ol><li><a>';
                                            echo strip_tags($q['message'], $allowed); 
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?php 
                                        echo ($q['status'] ?? 'new') === 'new' ? 'bg-warning text-dark' : 
                                             (($q['status'] ?? '') === 'read' ? 'bg-info text-dark' : 
                                             (($q['status'] ?? '') === 'replied' ? 'bg-success' : 'bg-secondary')); 
                                    ?>">
                                        <?php echo ucfirst($q['status'] ?? 'new'); ?>
                                    </span>
                                </td>
                                <td><small><?php echo isset($q['created_at']) ? date('M d, Y H:i', strtotime($q['created_at'])) : ''; ?></small></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#viewQueryModal"
                                        data-name="<?php echo htmlspecialchars($q['name']); ?>"
                                        data-email="<?php echo htmlspecialchars($q['email']); ?>"
                                        data-subject="<?php echo htmlspecialchars($q['subject']); ?>"
                                        data-message="<?php echo htmlspecialchars($q['message']); ?>">
                                        View
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#replyQueryModal"
                                        data-id="<?php echo (int)$q['id']; ?>"
                                        data-email="<?php echo htmlspecialchars($q['email']); ?>"
                                        data-subject="<?php echo htmlspecialchars($q['subject']); ?>">
                                        Reply
                                    </button>
                                    <?php if (($q['status'] ?? 'new') === 'new'): ?>
                                    <form class="d-inline" method="POST" action="contact_crud.php">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
                                    </form>
                                    <?php endif; ?>
                                    <form class="d-inline" method="POST" action="contact_crud.php" onsubmit="return confirm('Delete this query?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($queries)): ?>
                            <tr><td colspan="7" class="text-muted">No queries found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Messages Section -->
            <div id="messages-content">
                <h2>Messages & Chat</h2>
                <div class="row">
                    <div class="col-md-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Send Message</h6></div>
                            <div class="card-body">
                                <form action="message_crud.php" method="POST">
                                    <input type="hidden" name="action" value="send">
                                    <div class="mb-3"><label class="form-label">Recipient</label>
                                        <select class="form-select" name="recipient_id">
                                            <option value="">Broadcast to All</option>
                                            <?php foreach ($users as $u): if ($u['id'] != $_SESSION['user_id']): ?>
                                                <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                                            <?php endif; endforeach; ?>
                                        </select></div>
                                    <div class="mb-3"><label class="form-label">Message</label><textarea class="form-control" name="content" rows="3" required></textarea></div>
                                    <button type="submit" class="btn btn-primary w-100">Send Message</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Inbox</h6></div>
                            <div class="card-body overflow-auto" style="max-height: 500px;">
                                <div class="list-group">
                                    <?php if (empty($messages)): ?><p class="text-muted">No messages yet.</p>
                                    <?php else: foreach ($messages as $m): ?>
                                        <div class="list-group-item list-group-item-action">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1 text-primary"><?php echo htmlspecialchars($m['sender_name']); ?></h6>
                                                <small class="text-muted"><?php echo date('M d, H:i', strtotime($m['created_at'])); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars($m['content'])); ?></p>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Navigation
            const navLinks = document.querySelectorAll('.sidebar-nav a');
            const contentSections = document.querySelectorAll('.main-content > div');
            function showSection(id) {
                contentSections.forEach(s => s.style.display = 'none');
                const target = document.getElementById(id + '-content');
                if (target) target.style.display = 'block';
            }
            navLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    const href = this.getAttribute('href');
                    if (href.startsWith('#')) {
                        e.preventDefault();
                        
                        // Update active state in sidebar
                        navLinks.forEach(l => l.parentElement.classList.remove('active'));
                        this.parentElement.classList.add('active');
                        
                        showSection(href.substring(1));
                        window.location.hash = href;
                    }
                });
            });

            // Set active state based on current hash or default
            const currentHash = window.location.hash || '#home';
            const activeLink = document.querySelector(`.sidebar-nav a[href="${currentHash}"]`);
            if (activeLink) {
                activeLink.parentElement.classList.add('active');
                showSection(currentHash.substring(1));
            } else {
                showSection('home');
            }

            // Modals logic
            const setupModal = (modalId, fields) => {
                const modal = document.getElementById(modalId);
                if (modal) modal.addEventListener('show.bs.modal', e => {
                    const btn = e.relatedTarget;
                    fields.forEach(f => {
                        const input = modal.querySelector('#' + f.id);
                        let val = btn.getAttribute(f.attr);
                        if (f.format) val = f.format(val);
                        if (input) {
                            const tag = input.tagName.toUpperCase();
                            if (tag === 'INPUT' || tag === 'TEXTAREA') {
                                input.value = val;
                            } else {
                                const decodeEntities = (str) => {
                                    const txt = document.createElement('textarea');
                                    txt.innerHTML = str || '';
                                    return txt.value;
                                };
                                const sanitizeBasic = (html) => {
                                    try {
                                        const raw = decodeEntities(html);
                                        const parser = new DOMParser();
                                        const doc = parser.parseFromString('<div>'+ (raw || '') +'</div>', 'text/html');
                                        const root = doc.body.firstElementChild;
                                        const allowed = new Set(['B','STRONG','I','EM','U','BR','UL','OL','LI','A','P']);
                                        const traverse = (el) => {
                                            Array.from(el.children).forEach(child => {
                                                if (!allowed.has(child.tagName)) {
                                                    child.replaceWith(...Array.from(child.childNodes));
                                                } else {
                                                    if (child.tagName === 'A') {
                                                        const href = child.getAttribute('href') || '#';
                                                        if (!/^https?:\/\//i.test(href)) child.setAttribute('href', '#');
                                                        child.setAttribute('rel','noopener noreferrer');
                                                    }
                                                    traverse(child);
                                                }
                                            });
                                        };
                                        traverse(root);
                                        return root.innerHTML;
                                    } catch { return ''; }
                                };
                                input.innerHTML = sanitizeBasic(val);
                            }
                        }
                    });
                });
            };

            setupModal('editUserModal', [{id:'editUserId', attr:'data-id'}, {id:'editName', attr:'data-name'}, {id:'editEmail', attr:'data-email'}, {id:'editRole', attr:'data-role'}]);
            setupModal('editClientModal', [{id:'editClientId', attr:'data-id'}, {id:'editClientName', attr:'data-name'}, {id:'editClientEmail', attr:'data-email'}, {id:'editClientPhone', attr:'data-phone'}, {id:'editClientIndustry', attr:'data-industry'}]);
            setupModal('editProjectModal', [{id:'editProjectId', attr:'data-id'}, {id:'editProjectTitle', attr:'data-title'}, {id:'editProjectClient', attr:'data-client-id'}, {id:'editProjectStatus', attr:'data-status'}, {id:'editProjectStartDate', attr:'data-start-date'}, {id:'editProjectEndDate', attr:'data-end-date'}, {id:'editProjectBudget', attr:'data-budget'}]);
            setupModal('editEventModal', [
                {id:'editEventId', attr:'data-id'}, 
                {id:'editEventTitle', attr:'data-title'}, 
                {id:'editEventStartDate', attr:'data-start-date', format:v=>v.replace(' ','T')}, 
                {id:'editEventEndDate', attr:'data-end-date', format:v=>v.replace(' ','T')}, 
                {id:'editEventVenueType', attr:'data-venue-type'},
                {id:'editEventLocation', attr:'data-location-name'},
                {id:'editEventLink', attr:'data-meeting-link'},
                {id:'editEventDescription', attr:'data-description'}
            ]);
            setupModal('editPublicationModal', [
                {id:'editPublicationId', attr:'data-id'},
                {id:'editPublicationTitle', attr:'data-title'},
                {id:'editPublicationContent', attr:'data-content'},
                {id:'editPublicationStatus', attr:'data-status'}
            ]);
            setupModal('viewQueryModal', [
                {id:'viewQueryName', attr:'data-name'},
                {id:'viewQueryEmail', attr:'data-email'},
                {id:'viewQuerySubject', attr:'data-subject'},
                {id:'viewQueryMessage', attr:'data-message'}
            ]);
            setupModal('replyQueryModal', [
                {id:'replyQueryId', attr:'data-id'},
                {id:'replyRecipientEmail', attr:'data-email'},
                {id:'replyOriginalSubject', attr:'data-subject'}
            ]);

            // Add listener to handle venue field visibility in edit modal
            const editEventModal = document.getElementById('editEventModal');
            if (editEventModal) {
                editEventModal.addEventListener('show.bs.modal', function() {
                    setTimeout(() => {
                        toggleEditVenueFields(document.getElementById('editEventVenueType').value);
                    }, 100);
                });
            }

            // Helper functions for venue fields
            window.toggleAddVenueFields = function(val) {
                document.getElementById('addLocationField').style.display = (val === 'physical') ? 'block' : 'none';
                document.getElementById('addLinkField').style.display = (val === 'online') ? 'block' : 'none';
            };
            window.toggleEditVenueFields = function(val) {
                document.getElementById('editLocationField').style.display = (val === 'physical') ? 'block' : 'none';
                document.getElementById('editLinkField').style.display = (val === 'online') ? 'block' : 'none';
            };

            // Quotation Items Dynamic Rows
            let itemIndex = 1;
            window.addQuotationItem = function() {
                const container = document.getElementById('quotationItems');
                const row = document.createElement('div');
                row.className = 'item-row row g-2 mb-2';
                row.innerHTML = `
                    <div class="col-md-5"><input type="text" class="form-control" name="items[${itemIndex}][description]" placeholder="Item" required></div>
                    <div class="col-md-2"><input type="number" class="form-control" name="items[${itemIndex}][quantity]" placeholder="Qty" value="1" step="0.1" oninput="calculateQuotationTotals()" required></div>
                    <div class="col-md-2"><input type="number" class="form-control" name="items[${itemIndex}][unit_price]" placeholder="Price (RWF)" step="1" oninput="calculateQuotationTotals()" required></div>
                    <div class="col-md-2"><input type="text" class="form-control item-total" value="0" readonly></div>
                    <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.parentElement.parentElement.remove(); calculateQuotationTotals();"><i class="fas fa-times"></i></button></div>
                `;
                container.appendChild(row);
                itemIndex++;
                calculateQuotationTotals();
            };

            window.calculateQuotationTotals = function() {
                const rows = document.querySelectorAll('.item-row');
                let grandTotal = 0;
                
                rows.forEach(row => {
                    const qtyInput = row.querySelector('input[name*="[quantity]"]');
                    const priceInput = row.querySelector('input[name*="[unit_price]"]');
                    const totalInput = row.querySelector('.item-total');
                    
                    const qty = parseFloat(qtyInput.value) || 0;
                    const price = parseFloat(priceInput.value) || 0;
                    const total = qty * price;
                    
                    totalInput.value = total.toLocaleString();
                    grandTotal += total;
                });
                
                document.getElementById('quotationGrandTotal').innerText = 'RWF ' + grandTotal.toLocaleString();
            };

            // Initialize calculation on load
            setTimeout(calculateQuotationTotals, 100);

            // Notifications
            const notificationIcon = document.querySelector('.notification-icon');
            const notificationDropdown = document.querySelector('.notification-dropdown');

            notificationIcon.addEventListener('click', () => {
                notificationDropdown.style.display = notificationDropdown.style.display === 'block' ? 'none' : 'block';
            });

            document.addEventListener('click', (e) => {
                if (!notificationIcon.contains(e.target) && !notificationDropdown.contains(e.target)) {
                    notificationDropdown.style.display = 'none';
                }
            });

            // Charts
            const statusCtx = document.getElementById('projectStatusChart');
            const budgetCtx = document.getElementById('projectBudgetChart');
            const industryCtx = document.getElementById('industryChart');
            const paintCharts = function(){
                if (!window.Chart) return;
                new Chart(statusCtx, {
                type: 'pie',
                data: {
                    labels: ['Not Started', 'In Progress', 'On Hold', 'Completed'],
                    datasets: [{
                        data: [<?php echo $project_status_counts['not_started']; ?>, <?php echo $project_status_counts['in_progress']; ?>, <?php echo $project_status_counts['on_hold']; ?>, <?php echo $project_status_counts['completed']; ?>],
                        backgroundColor: ['#f6c23e', '#4e73df', '#858796', '#1cc88a']
                    }]
                },
                options: { maintainAspectRatio: false }
                });
                new Chart(budgetCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($project_titles); ?>,
                    datasets: [{ label: 'Budget ($)', data: <?php echo json_encode($project_budgets); ?>, backgroundColor: '#337A83' }]
                },
                options: { scales: { y: { beginAtZero: true } }, maintainAspectRatio: false }
                });
                new Chart(industryCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_keys($industry_counts)); ?>,
                    datasets: [{ label: 'Clients', data: <?php echo json_encode(array_values($industry_counts)); ?>, backgroundColor: '#36b9cc' }]
                },
                options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }, maintainAspectRatio: false, indexAxis: 'y' }
                });
            };
            if (document.startViewTransition) {
                requestAnimationFrame(paintCharts);
            } else {
                setTimeout(paintCharts, 0);
            }
        });
    </script>
    <script>
        (function () {
            var tinyLoaded = false;
            function startTinyTarget(ta) {
                if (!window.tinymce || !ta) return;
                if (ta.dataset.tinified === '1') return;
                ta.dataset.tinified = '1';
                tinymce.init({
                    target: ta,
                    menubar: false,
                    plugins: 'lists link table',
                    toolbar: 'undo redo | formatselect | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link table | removeformat',
                    branding: false,
                    height: Math.max(ta.rows ? ta.rows * 24 : 260, 200)
                });
            }
            function loadTiny(cb) {
                if (tinyLoaded) return cb && cb();
                var s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js';
                s.referrerPolicy = 'origin';
                s.onload = function(){ tinyLoaded = true; cb && cb(); };
                document.head.appendChild(s);
            }
            document.addEventListener('focusin', function(e){
                var ta = e.target;
                if (ta && ta.tagName === 'TEXTAREA' && ta.classList.contains('richtext')) {
                    if (window.tinymce) {
                        startTinyTarget(ta);
                    } else {
                        loadTiny(function(){ startTinyTarget(ta); });
                    }
                }
            });
        })();
    </script>
</body>
</html>

<?php
declare(strict_types=1);

$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'consultancy_db';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    // Ensure users table exists
    try {
        $tblUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        if (!$tblUsers) {
            $pdo->exec("
                CREATE TABLE users (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(120) NOT NULL,
                    email VARCHAR(180) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    role VARCHAR(20) NOT NULL DEFAULT 'viewer',
                    avatar_path VARCHAR(255) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
        if (!$col) {
            $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'viewer'");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'projects'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE projects (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    client_id INT UNSIGNED NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    status ENUM('not_started','in_progress','on_hold','completed') NOT NULL DEFAULT 'not_started',
                    start_date DATE NULL,
                    end_date DATE NULL,
                    budget DECIMAL(12,2) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                    INDEX(client_id),
                    INDEX(status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            // Check if name column exists and rename it to title
            $colName = $pdo->query("SHOW COLUMNS FROM projects LIKE 'name'")->fetch();
            $colTitle = $pdo->query("SHOW COLUMNS FROM projects LIKE 'title'")->fetch();
            if ($colName && !$colTitle) {
                $pdo->exec("ALTER TABLE projects CHANGE COLUMN name title VARCHAR(200) NOT NULL");
            }
            // Ensure other columns are correct
            $colBudget = $pdo->query("SHOW COLUMNS FROM projects LIKE 'budget'")->fetch();
            if ($colBudget && strpos(strtolower($colBudget['Type']), 'decimal(12,2)') === false) {
                $pdo->exec("ALTER TABLE projects MODIFY COLUMN budget DECIMAL(12,2) NULL DEFAULT 0.00");
            }
        }
    } catch (Throwable $e) {
    }
    try {
        $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar_path'")->fetch();
        if (!$col) {
            $pdo->exec("ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) NULL");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'invoices'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE invoices (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    number VARCHAR(30) NOT NULL UNIQUE,
                    client_id INT UNSIGNED NOT NULL,
                    currency VARCHAR(10) NOT NULL DEFAULT 'USD',
                    issue_date DATE NOT NULL,
                    due_date DATE NULL,
                    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    status ENUM('draft','sent','paid','overdue') NOT NULL DEFAULT 'draft',
                    notes TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_invoices_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        $tbl2 = $pdo->query("SHOW TABLES LIKE 'invoice_items'")->fetch();
        if (!$tbl2) {
            $pdo->exec("
                CREATE TABLE invoice_items (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    invoice_id INT UNSIGNED NOT NULL,
                    description VARCHAR(255) NOT NULL,
                    quantity DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    CONSTRAINT fk_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
                    INDEX(invoice_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'clients'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE clients (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(200) NOT NULL,
                    email VARCHAR(180) NOT NULL,
                    phone VARCHAR(50) NULL,
                    industry VARCHAR(100) NULL,
                    status ENUM('active','pending','inactive') NOT NULL DEFAULT 'active',
                    projects_count INT UNSIGNED NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            $col = $pdo->query("SHOW COLUMNS FROM clients LIKE 'image_path'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE clients ADD COLUMN image_path VARCHAR(255) NULL");
            }
            // Add unique index for email to prevent duplicates
            try {
                $idx = $pdo->query("SHOW INDEX FROM clients WHERE Key_name = 'idx_clients_email'")->fetch();
                if ($idx && $idx['Non_unique'] == 1) {
                    $pdo->exec("DROP INDEX idx_clients_email ON clients");
                }
                $uIdx = $pdo->query("SHOW INDEX FROM clients WHERE Key_name = 'uq_clients_email'")->fetch();
                if (!$uIdx) {
                    $pdo->exec("CREATE UNIQUE INDEX uq_clients_email ON clients(email)");
                }
            } catch (Throwable $e) {}

            // Add composite unique index for name AND email to fulfill the request strictly
            try {
                $compIdx = $pdo->query("SHOW INDEX FROM clients WHERE Key_name = 'uq_clients_name_email'")->fetch();
                if (!$compIdx) {
                    $pdo->exec("CREATE UNIQUE INDEX uq_clients_name_email ON clients(name, email)");
                }
            } catch (Throwable $e) {}

            try {
                $reassign = function(int $from, int $to) use ($pdo) {
                    $upd = $pdo->prepare("UPDATE projects SET client_id=? WHERE client_id=?");
                    $upd->execute([$to, $from]);
                    $upd = $pdo->prepare("UPDATE invoices SET client_id=? WHERE client_id=?");
                    $upd->execute([$to, $from]);
                    $upd = $pdo->prepare("UPDATE quotations SET client_id=? WHERE client_id=?");
                    $upd->execute([$to, $from]);
                };
                $rows = $pdo->query("SELECT LOWER(TRIM(name)) n, LOWER(TRIM(email)) e, MIN(id) keep_id, GROUP_CONCAT(id) ids, COUNT(*) c FROM clients GROUP BY n, e HAVING c > 1")->fetchAll();
                foreach ($rows as $r) {
                    $keep = (int)$r['keep_id'];
                    $ids = array_map('intval', explode(',', (string)$r['ids']));
                    foreach ($ids as $id) {
                        if ($id === $keep) continue;
                        $reassign($id, $keep);
                        $del = $pdo->prepare("DELETE FROM clients WHERE id=?");
                        $del->execute([$id]);
                    }
                }
                $rows2 = $pdo->query("SELECT LOWER(TRIM(email)) e, MIN(id) keep_id, GROUP_CONCAT(id) ids, COUNT(*) c FROM clients GROUP BY e HAVING c > 1")->fetchAll();
                foreach ($rows2 as $r) {
                    $keep = (int)$r['keep_id'];
                    $ids = array_map('intval', explode(',', (string)$r['ids']));
                    foreach ($ids as $id) {
                        if ($id === $keep) continue;
                        $reassign($id, $keep);
                        $del = $pdo->prepare("DELETE FROM clients WHERE id=?");
                        $del->execute([$id]);
                    }
                }
            } catch (Throwable $e) {}
        }
        // Ensure unique indexes exist even on fresh table creation
        try {
            $uIdx = $pdo->query("SHOW INDEX FROM clients WHERE Key_name = 'uq_clients_email'")->fetch();
            if (!$uIdx) {
                $pdo->exec("CREATE UNIQUE INDEX uq_clients_email ON clients(email)");
            }
        } catch (Throwable $e) {}
        try {
            $compIdx = $pdo->query("SHOW INDEX FROM clients WHERE Key_name = 'uq_clients_name_email'")->fetch();
            if (!$compIdx) {
                $pdo->exec("CREATE UNIQUE INDEX uq_clients_name_email ON clients(name, email)");
            }
        } catch (Throwable $e) {}
        try {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
            if ($count === 0) {
                $stmt = $pdo->prepare("INSERT INTO clients (name, email, phone, industry, status, projects_count) VALUES (?, ?, ?, ?, 'active', ?)");
                $stmt->execute([
                    'Acme Development Partners',
                    'partners@example.com',
                    '+250 788 000 000',
                    'Development',
                    2
                ]);
            }
        } catch (Throwable $e) {}
        try {
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ? LIMIT 1");
            $stmt->execute(['contact@greentechsolutions.com']);
            $exists = $stmt->fetch();
            if (!$exists) {
                $ins = $pdo->prepare("INSERT INTO clients (name, email, phone, industry, status, projects_count) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    'GreenTech Solutions',
                    'contact@greentechsolutions.com',
                    '+1 (555) 123-4567',
                    'Renewable Energy',
                    'active',
                    2
                ]);
            }
        } catch (Throwable $e) {}
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'blogs'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE blogs (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NOT NULL,
                    slug VARCHAR(220) NOT NULL UNIQUE,
                    content MEDIUMTEXT NOT NULL,
                    author_id INT UNSIGNED NOT NULL,
                    image_path VARCHAR(255) NULL,
                    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    published_at TIMESTAMP NULL,
                    INDEX(author_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            $col = $pdo->query("SHOW COLUMNS FROM blogs LIKE 'image_path'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE blogs ADD COLUMN image_path VARCHAR(255) NULL");
            }
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'ideas'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE ideas (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(120) NOT NULL,
                    email VARCHAR(180) NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    content MEDIUMTEXT NOT NULL,
                    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    approved_at TIMESTAMP NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'telemetry'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE telemetry (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    t FLOAT NOT NULL,
                    h FLOAT NOT NULL,
                    al TINYINT(1) NOT NULL,
                    source VARCHAR(50) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX(created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'comments'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE comments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    blog_id INT UNSIGNED NOT NULL,
                    name VARCHAR(120) NOT NULL,
                    email VARCHAR(180) NOT NULL,
                    content MEDIUMTEXT NOT NULL,
                    image_path VARCHAR(255) NULL,
                    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    approved_at TIMESTAMP NULL,
                    CONSTRAINT fk_comments_blog FOREIGN KEY (blog_id) REFERENCES blogs(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            // Ensure image_path column exists
            $col = $pdo->query("SHOW COLUMNS FROM comments LIKE 'image_path'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE comments ADD COLUMN image_path VARCHAR(255) NULL");
            }
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'publications'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE publications (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NOT NULL,
                    content MEDIUMTEXT NOT NULL,
                    author_id INT UNSIGNED NOT NULL,
                    image_path VARCHAR(255) NULL,
                    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    published_at TIMESTAMP NULL,
                    CONSTRAINT fk_publications_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX(author_id),
                    INDEX(status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'messages'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE messages (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    sender_id INT UNSIGNED NOT NULL,
                    recipient_id INT UNSIGNED NULL,
                    content TEXT NOT NULL,
                    is_read TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'events'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE events (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    start_date DATETIME NOT NULL,
                    end_date DATETIME NOT NULL,
                    venue_type ENUM('physical', 'online') NOT NULL DEFAULT 'physical',
                    location_name VARCHAR(255) NULL,
                    meeting_link VARCHAR(255) NULL,
                    description TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            // Check for new columns
            $colVenue = $pdo->query("SHOW COLUMNS FROM events LIKE 'venue_type'")->fetch();
            if (!$colVenue) {
                $pdo->exec("ALTER TABLE events ADD COLUMN venue_type ENUM('physical', 'online') NOT NULL DEFAULT 'physical'");
            }
            $colLoc = $pdo->query("SHOW COLUMNS FROM events LIKE 'location_name'")->fetch();
            if (!$colLoc) {
                $pdo->exec("ALTER TABLE events ADD COLUMN location_name VARCHAR(255) NULL");
            }
            $colLink = $pdo->query("SHOW COLUMNS FROM events LIKE 'meeting_link'")->fetch();
            if (!$colLink) {
                $pdo->exec("ALTER TABLE events ADD COLUMN meeting_link VARCHAR(255) NULL");
            }
        }
    } catch (Throwable $e) {
    }

    // Quotations Table
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'quotations'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE quotations (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    client_id INT UNSIGNED NOT NULL,
                    quotation_number VARCHAR(50) NOT NULL UNIQUE,
                    issue_date DATE NOT NULL,
                    expiry_date DATE NULL,
                    total_amount DECIMAL(15,2) DEFAULT 0.00,
                    status ENUM('pending', 'sent', 'accepted', 'rejected') DEFAULT 'pending',
                    notes TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_quotations_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        $tbl2 = $pdo->query("SHOW TABLES LIKE 'quotation_items'")->fetch();
        if (!$tbl2) {
            $pdo->exec("
                CREATE TABLE quotation_items (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    quotation_id INT UNSIGNED NOT NULL,
                    description VARCHAR(255) NOT NULL,
                    quantity DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    CONSTRAINT fk_items_quotation FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
                    INDEX(quotation_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    } catch (Throwable $e) {
    }

    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'contacts'")->fetch();
        if (!$tbl) {
            $pdo->exec("
                CREATE TABLE contacts (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(150) NOT NULL,
                    email VARCHAR(180) NOT NULL,
                    subject VARCHAR(200) NOT NULL,
                    message TEXT NOT NULL,
                    status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            $col = $pdo->query("SHOW COLUMNS FROM contacts LIKE 'status'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE contacts ADD COLUMN status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new'");
            }
        }
    } catch (Throwable $e) {
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Database connection error.';
    exit;
}

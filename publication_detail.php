<?php
require_once __DIR__ . '/db.php';
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: publications.php');
    exit;
}
$pub = null;
try {
    $stmt = $pdo->prepare("SELECT p.*, u.name AS author_name FROM publications p JOIN users u ON p.author_id = u.id WHERE p.id = ? AND p.status = 'published' LIMIT 1");
    $stmt->execute([$id]);
    $pub = $stmt->fetch();
} catch (Throwable $e) {
    $pub = null;
}
if (!$pub) {
    header('Location: publications.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($pub['title']); ?> - CONSULT</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Consultancy, Publications, Business" name="keywords">
    <meta content="<?php echo htmlspecialchars($pub['title']); ?>" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet"> 

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
</head>

<body>
    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow-sm px-5 py-3 py-lg-0">
        <a href="index.php" class="navbar-brand p-0">
            <img src="img/logo.jpg" alt="Consult Logo" style="height: 60px;">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto py-0">
                <a href="index.php" class="nav-item nav-link">Home</a>
                <a href="about.php" class="nav-item nav-link">About Us</a>
                <a href="service.php" class="nav-item nav-link">Services</a>
                <a href="publications.php" class="nav-item nav-link active">Publications</a>
                <a href="contact.php" class="nav-item nav-link">Contact</a>
                <a href="login.php" class="nav-item nav-link text-primary fw-bold">Staff Portal</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->

    <!-- Header Start -->
    <div class="container-fluid bg-primary p-5 mb-5">
        <div class="row">
            <div class="col-12 text-center">
                <h1 class="display-4 text-white"><?php echo htmlspecialchars($pub['title']); ?></h1>
                <a href="index.php" class="text-white">Home</a>
                <i class="far fa-circle text-white px-2"></i>
                <a href="publications.php" class="text-white">Publications</a>
                <i class="far fa-circle text-white px-2"></i>
                <span class="text-white">Detail</span>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Publication Detail Start -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="d-flex mb-4">
                    <div class="d-flex align-items-center me-4">
                        <i class="fa fa-user text-primary me-2"></i>
                        <span class="text-muted">By <?php echo htmlspecialchars($pub['author_name']); ?></span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fa fa-calendar-alt text-primary me-2"></i>
                        <span class="text-muted"><?php echo date('M d, Y', strtotime($pub['published_at'])); ?></span>
                    </div>
                </div>
                
                <?php if ($pub['image_path']): ?>
                    <div class="mb-5 text-center">
                        <img src="<?php echo htmlspecialchars($pub['image_path']); ?>" class="img-fluid rounded shadow-sm" alt="<?php echo htmlspecialchars($pub['title']); ?>" style="max-height: 500px; width: auto;">
                    </div>
                <?php endif; ?>

                <div class="content mb-5" style="line-height: 1.8; font-size: 1.1rem; color: #444;">
                    <?php 
                        $allowed = '<p><br><strong><em><u><ol><ul><li><h1><h2><h3><h4><h5><h6><blockquote><a><span><div><table><thead><tbody><tr><th><td>';
                        echo strip_tags($pub['content'], $allowed); 
                    ?>
                </div>

                <div class="border-top pt-4">
                    <a href="publications.php" class="btn btn-primary rounded-pill px-4"><i class="fa fa-arrow-left me-2"></i>Back to Publications</a>
                </div>
            </div>
        </div>
    </div>
    <!-- Publication Detail End -->

    <!-- Footer Start -->
    <div class="container-fluid bg-dark text-secondary p-5 mt-5">
        <div class="row g-5">
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Quick Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="about.php"><i class="bi bi-arrow-right text-primary me-2"></i>About Us</a>
                    <a class="text-secondary mb-2" href="publications.php"><i class="bi bi-arrow-right text-primary me-2"></i>Publications</a>
                    <a class="text-secondary" href="contact.php"><i class="bi bi-arrow-right text-primary me-2"></i>Contact Us</a>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>

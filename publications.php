<?php
require_once __DIR__ . '/db.php';
$publications = [];
try {
    $q = $pdo->query("SELECT p.*, u.name AS author_name FROM publications p JOIN users u ON p.author_id = u.id WHERE p.status = 'published' ORDER BY p.published_at DESC");
    $publications = $q->fetchAll();
} catch (Throwable $e) {
    $publications = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Publications - CONSULT</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Consultancy, Publications, Business" name="keywords">
    <meta content="Our latest publications and insights" name="description">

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
    <link href="css/enhancements.css" rel="stylesheet">
    <link href="css/premium.css" rel="stylesheet">
    <style>
        .navbar{background:#ffffff!important;box-shadow:0 2px 15px rgba(0,0,0,.08)!important;padding:10px 0!important;transition:all .3s ease!important}
        .navbar.sticky-top{background:rgba(255,255,255,.98)!important;backdrop-filter:blur(10px)!important;-webkit-backdrop-filter:blur(10px)!important;box-shadow:0 5px 20px rgba(0,0,0,.1)!important;padding:8px 0!important}
        .navbar-light .navbar-nav{gap:2px!important}
        .navbar-light .navbar-nav .nav-link{font-family:'Barlow',sans-serif!important;padding:12px 16px!important;margin:0 2px!important;font-size:15px!important;font-weight:500!important;color:#2d3436!important;border-radius:6px!important;transition:all .3s ease!important;position:relative!important;text-transform:capitalize!important}
        .navbar-light .navbar-nav .nav-link:hover,.navbar-light .navbar-nav .nav-link:focus{color:var(--primary)!important;background:rgba(51,122,131,.08)!important}
        .navbar-light .navbar-nav .nav-link.active{color:var(--primary)!important;font-weight:600!important;position:relative!important}
        .navbar-light .navbar-nav .nav-link.active::after{content:''!important;position:absolute!important;bottom:8px!important;left:50%!important;transform:translateX(-50%)!important;width:20px!important;height:2px!important;background:var(--primary)!important;border-radius:2px!important}
        .navbar-light .navbar-nav .dropdown-menu{border:none!important;border-radius:8px!important;padding:8px 0!important;margin-top:8px!important;box-shadow:0 10px 30px rgba(0,0,0,.1)!important;border-top:3px solid var(--primary)!important}
        .navbar-light .navbar-nav .dropdown-item{padding:8px 20px!important;font-size:14px!important;color:#4a4a4a!important;transition:all .2s ease!important}
        .navbar-light .navbar-nav .dropdown-item:hover,.navbar-light .navbar-nav .dropdown-item:focus{background:rgba(51,122,131,.05)!important;color:var(--primary)!important;padding-left:25px!important}
        @media (max-width:991.98px){.navbar-collapse{background:#fff!important;border-radius:8px!important;padding:10px!important;margin-top:10px!important;box-shadow:0 5px 15px rgba(0,0,0,.1)!important}.navbar-light .navbar-nav .nav-link{padding:10px 15px!important;margin:2px 0!important}.navbar-light .dropdown-menu{border:none!important;box-shadow:none!important;padding-left:15px!important;margin:5px 0!important}}
    </style>
</head>

<body>
    <div class="container-fluid bg-secondary ps-5 pe-0 d-none d-lg-block">
        <div class="row gx-0">
            <div class="col-md-6 text-center text-lg-start mb-2 mb-lg-0">
                <div class="d-inline-flex align-items-center">
                    <a class="text-body py-2 pe-3 border-end" href="faqs.php"><small>FAQs</small></a>
                    <a class="text-body py-2 px-3 border-end" href="#"><small>Support</small></a>
                    <a class="text-body py-2 px-3 border-end" href="#"><small>Privacy</small></a>
                    <a class="text-body py-2 px-3 border-end" href="#"><small>Policy</small></a>
                    <a class="text-body py-2 ps-3" href="#"><small>Career</small></a>
                </div>
            </div>
            <div class="col-md-6 text-center text-lg-end">
                <div class="position-relative d-inline-flex align-items-center bg-primary text-white top-shape px-5">
                    <div class="me-3 pe-3 border-end py-2">
                        <p class="m-0"><i class="fa fa-envelope-open me-2"></i>info@example.com</p>
                    </div>
                    <div class="py-2">
                        <p class="m-0"><i class="fa fa-phone-alt me-2"></i>+012 345 6789</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow-sm px-5 py-3 py-lg-0">
        <a href="index.php" class="navbar-brand p-0">
            <img src="img/logo.jpg" alt="Consult Logo" class="logo-img me-2">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto py-0 me-n3">
                <a href="index.php" class="nav-item nav-link">Home</a>
                <a href="about.php" class="nav-item nav-link">About Us</a>
                <a href="service.php" class="nav-item nav-link">Services</a>
                <a href="feature.php" class="nav-item nav-link">Why Choose Us</a>
                <a href="team.php" class="nav-item nav-link">Our Team</a>
                <a href="publications.php" class="nav-item nav-link active">Publications</a>
                <a href="quote.php" class="nav-item nav-link">Get a Quote</a>
                <a href="faqs.php" class="nav-item nav-link">FAQs</a>
                <a href="contact.php" class="nav-item nav-link">Contact</a>
                <a href="login.php" class="nav-item nav-link text-primary fw-bold">Staff Portal</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid bg-dark p-5">
        <div class="row">
            <div class="col-12 text-center">
                <h1 class="display-4 text-white">Publications</h1>
                <a href="index.php">Home</a>
                <i class="far fa-square text-primary px-2"></i>
                Publications
            </div>
        </div>
    </div>

    <div class="container-fluid py-6 px-5">
        <div class="row g-5">
            <?php if (empty($publications)): ?>
                <div class="col-12 text-center">
                    <h3>No publications available at the moment.</h3>
                </div>
            <?php else: ?>
                <?php foreach ($publications as $pub): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100 shadow-sm border-0 overflow-hidden">
                            <?php if ($pub['image_path']): ?>
                                <img src="<?php echo htmlspecialchars($pub['image_path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($pub['title']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fa fa-book-open fa-3x text-primary"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <div class="d-flex mb-3">
                                    <small class="text-primary me-3"><i class="fa fa-user me-2"></i><?php echo htmlspecialchars($pub['author_name']); ?></small>
                                    <small class="text-muted"><i class="fa fa-calendar me-2"></i><?php echo date('M d, Y', strtotime($pub['published_at'])); ?></small>
                                </div>
                                <h4 class="card-title mb-3"><?php echo htmlspecialchars($pub['title']); ?></h4>
                                <p class="card-text text-muted"><?php echo substr(strip_tags($pub['content']), 0, 150); ?>...</p>
                            </div>
                            <div class="card-footer bg-white border-0 p-4">
                                <a href="publication_detail.php?id=<?php echo (int)$pub['id']; ?>" class="btn btn-outline-primary rounded-pill px-4">Read More</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="container-fluid bg-primary text-white p-5">
        <div class="row g-5">
            <div class="col-12 text-center">
                <h1 class="display-5 mb-4 text-white">Stay Update!!!</h1>
                <form class="mx-auto" style="max-width: 600px;">
                    <div class="input-group">
                        <input type="text" class="form-control border-white p-3" placeholder="Your Email">
                        <button class="btn btn-dark px-4">Sign Up</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="container-fluid bg-dark text-secondary p-5">
        <div class="row g-5">
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Quick Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>About Us</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Our Services</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Latest Publications</a>
                    <a class="text-secondary" href="contact.php"><i class="bi bi-arrow-right text-primary me-2"></i>Contact Us</a>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Popular Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>About Us</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Our Services</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Latest Publications</a>
                    <a class="text-secondary" href="contact.php"><i class="bi bi-arrow-right text-primary me-2"></i>Contact Us</a>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Get In Touch</h3>
                <p class="mb-2"><i class="bi bi-geo-alt text-primary me-2"></i>123 Street, New York, USA</p>
                <p class="mb-2"><i class="bi bi-envelope-open text-primary me-2"></i>info@example.com</p>
                <p class="mb-0"><i class="bi bi-telephone text-primary me-2"></i>+012 345 67890</p>
            </div>
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Follow Us</h3>
                <div class="d-flex">
                    <a class="btn btn-lg btn-primary btn-lg-square rounded-circle me-2" href="#"><i class="fab fa-twitter fw-normal"></i></a>
                    <a class="btn btn-lg btn-primary btn-lg-square rounded-circle me-2" href="#"><i class="fab fa-facebook-f fw-normal"></i></a>
                    <a class="btn btn-lg btn-primary btn-lg-square rounded-circle me-2" href="#"><i class="fab fa-linkedin-in fw-normal"></i></a>
                    <a class="btn btn-lg btn-primary btn-lg-square rounded-circle" href="#"><i class="fab fa-instagram fw-normal"></i></a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <a href="#" class="btn btn-lg btn-primary btn-lg-square rounded-circle back-to-top"><i class="bi bi-arrow-up"></i></a>
</body>

</html>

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
    <title>CONSULT</title>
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
    </head>

<body>
    <!-- Page Loading Spinner -->
    <div class="page-loading" role="status" aria-live="polite" aria-label="Loading">
        <div class="spinner">
            <span class="spinner-text">C</span>
        </div>
    </div>
    </div>
<style>/* =====================
   ENHANCED NAVIGATION STYLES
   ===================== */
.navbar {
    background: #ffffff !important;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08) !important;
    padding: 10px 0 !important;
    transition: all 0.3s ease !important;
}

.navbar.sticky-top {
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(10px) !important;
    -webkit-backdrop-filter: blur(10px) !important;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1) !important;
    padding: 8px 0 !important;
}

.navbar-light .navbar-nav {
    gap: 2px !important;
}

.navbar-light .navbar-nav .nav-link {
    font-family: 'Barlow', sans-serif !important;
    padding: 12px 16px !important;
    margin: 0 2px !important;
    font-size: 15px !important;
    font-weight: 500 !important;
    color: #2d3436 !important;
    border-radius: 6px !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    text-transform: capitalize !important;
}

.navbar-light .navbar-nav .nav-link:hover,
.navbar-light .navbar-nav .nav-link:focus {
    color: var(--primary) !important;
    background: rgba(51, 122, 131, 0.08) !important;
}

.navbar-light .navbar-nav .nav-link.active {
    color: var(--primary) !important;
    font-weight: 600 !important;
    position: relative !important;
}

.navbar-light .navbar-nav .nav-link.active::after {
    content: '' !important;
    position: absolute !important;
    bottom: 8px !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    width: 20px !important;
    height: 2px !important;
    background: var(--primary) !important;
    border-radius: 2px !important;
}

/* Dropdown Menu */
.navbar-light .navbar-nav .dropdown-menu {
    border: none !important;
    border-radius: 8px !important;
    padding: 8px 0 !important;
    margin-top: 8px !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1) !important;
    border-top: 3px solid var(--primary) !important;
}

.navbar-light .navbar-nav .dropdown-item {
    padding: 8px 20px !important;
    font-size: 14px !important;
    color: #4a4a4a !important;
    transition: all 0.2s ease !important;
}

.navbar-light .navbar-nav .dropdown-item:hover,
.navbar-light .navbar-nav .dropdown-item:focus {
    background: rgba(51, 122, 131, 0.05) !important;
    color: var(--primary) !important;
    padding-left: 25px !important;
}

/* Mobile Menu */
@media (max-width: 991.98px) {
    .navbar-collapse {
        background: #fff !important;
        border-radius: 8px !important;
        padding: 10px !important;
        margin-top: 10px !important;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1) !important;
    }
    
    .navbar-light .navbar-nav .nav-link {
        padding: 10px 15px !important;
        margin: 2px 0 !important;
    }
    
    .navbar-light .dropdown-menu {
        border: none !important;
        box-shadow: none !important;
        padding-left: 15px !important;
        margin: 5px 0 !important;
    }
}</style></head>

<div>
    <!-- Topbar Start -->
    <div class="container-fluid bg-secondary ps-5 pe-0 d-none d-lg-block">
        <div class="row gx-0">
            <div class="col-md-6 text-center text-lg-start mb-2 mb-lg-0">
                <div class="d-inline-flex align-items-center">
                    <a class="text-body py-2 pe-3 border-end" href="faqs.php"><small>FAQs</small></a>
                    <a class="text-body py-2 px-3 border-end" href=""><small>Support</small></a>
                    <a class="text-body py-2 px-3 border-end" href=""><small>Privacy</small></a>
                    <a class="text-body py-2 px-3 border-end" href=""><small>Policy</small></a>
                    <a class="text-body py-2 ps-3" href=""><small>Career</small></a>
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
    <!-- Topbar End -->


    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow-sm px-5 py-3 py-lg-0">
        <a href="index.php" class="navbar-brand p-0 d-flex align-items-center">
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
                <a href="publications.php" class="nav-item nav-link">Publications</a>
                <a href="quote.php" class="nav-item nav-link">Get a Quote</a>
                <a href="faqs.php" class="nav-item nav-link">FAQs</a>
                <a href="contact.php" class="nav-item nav-link">Contact</a>
                <a href="login.php" class="nav-item nav-link text-primary fw-bold">Staff Portal</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->


    <!-- Carousel Start -->
    <div class="container-fluid p-0 mb-5">
        <div id="header-carousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
            <!-- Indicators -->
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#header-carousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#header-carousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            </div>
            
            <div class="carousel-inner">
                <!-- Slide 1 -->
                <div class="carousel-item active">
                    <div class="carousel-img">
                        <img class="w-100" src="img/new-carousel.jpg" alt="Business Consultancy">
                    </div>
                    <div class="carousel-caption">
                        <div class="container">
                            <div class="row justify-content-center">
                                <div class="col-lg-10 pt-5">
                                    <h5 class="text-white text-uppercase mb-3 animated slideInDown">Business Consultancy</h5>
                                    <h1 class="display-4 text-white mb-4 animated slideInDown">We Provide Innovative Solutions For Your Business</h1>
                                    <div class="d-flex justify-content-center gap-3">
                                        <a href="quote.php" class="btn btn-primary py-3 px-5 me-3 animated slideInLeft">Get Quote</a>
                                        <a href="contact.php" class="btn btn-light py-3 px-5 animated slideInRight">Contact Us</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Slide 2 -->
                <div class="carousel-item">
                    <div class="carousel-img">
                        <img class="w-100" src="img/pexels-rodeo-software-515182715-16677004.jpg" alt="Professional Services">
                    </div>
                    <div class="carousel-caption">
                        <div class="container">
                            <div class="row justify-content-center">
                                <div class="col-lg-10 pt-5">
                                    <h5 class="text-white text-uppercase mb-3 animated slideInDown">Expert Solutions</h5>
                                    <h1 class="display-4 text-white mb-4 animated slideInDown">Transforming Your Business with Our Expertise</h1>
                                    <div class="d-flex justify-content-center gap-3">
                                        <a href="services.php" class="btn btn-primary py-3 px-5 me-3 animated slideInLeft">Our Services</a>
                                        <a href="about.php" class="btn btn-light py-3 px-5 animated slideInRight">Learn More</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Navigation Arrows -->
            <button class="carousel-control-prev" type="button" data-bs-target="#header-carousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#header-carousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>
    
    <style>
    /* Carousel Styling */
    .carousel {
        position: relative;
    }
    
    .carousel-inner {
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }
    
    .carousel-item {
        height: 100vh;
        min-height: 600px;
    }
    
    .carousel-img {
        position: relative;
        height: 100%;
    }
    
    .carousel-img::before {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1;
    }
    
    .carousel-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .carousel-caption {
        position: absolute;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 2;
        padding-top: 1.25rem;
        padding-bottom: 6rem;
        color: #fff;
        text-align: center;
    }
    
    .carousel-indicators {
        z-index: 2;
        margin-bottom: 2rem;
    }
    
    .carousel-indicators [data-bs-target] {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin: 0 5px;
        background-color: rgba(255, 255, 255, 0.5);
        border: none;
    }
    
    .carousel-indicators .active {
        background-color: var(--primary);
        width: 30px;
        border-radius: 10px;
    }
    
    .carousel-control-prev,
    .carousel-control-next {
        width: 5%;
        opacity: 0;
        transition: all 0.3s ease;
    }
    
    .carousel:hover .carousel-control-prev,
    .carousel:hover .carousel-control-next {
        opacity: 1;
    }
    
    .carousel-control-prev-icon,
    .carousel-control-next-icon {
        width: 3rem;
        height: 3rem;
        background-color: rgba(0, 0, 0, 0.3);
        border-radius: 50%;
        background-size: 1.5rem;
    }
    
    .carousel-control-prev {
        left: 2rem;
    }
    
    .carousel-control-next {
        right: 2rem;
    }
    
    @media (max-width: 768px) {
        .carousel-item {
            height: 80vh;
            min-height: 500px;
        }
        
        .carousel-caption h1 {
            font-size: 2.5rem !important;
        }
        
        .carousel-caption .btn {
            padding: 0.75rem 1.5rem !important;
            font-size: 0.9rem;
        }
    }
    </style>
    <!-- Carousel End -->


    <!-- About Start -->
    <div id="welcome" class="container-fluid bg-secondary p-0">
        <div class="row g-0">
            <div class="col-lg-6 py-6 px-5">
                <h1 class="display-4 fw-bold mb-4" style="font-weight: 600; letter-spacing: 0.5px; line-height: 1.3;"><span style="color: #000000;">Welcome to</span> <span class="text-primary" style="position: relative;">CiMEL Rwanda<span style="position: absolute; bottom: -8px; left: 0; width: 100%; height: 3px; background: linear-gradient(90deg, var(--bs-primary) 0%, rgba(0,0,0,0.1) 100%);"></span></span></h1>
                <p class="mb-4">Welcome to CiMEL Rwanda (Center for Integrated Monitoring, Evaluation, and Learning), a professional consultancy dedicated to strengthening evidence-based decision-making for organizations, projects, and programs. We support government institutions, NGOs, development partners, and private sector organizations through high-quality monitoring and evaluation, research, data analytics, and learning solutions.

At CiMEL Rwanda, we combine technical expertise, local context, and innovative methodologies to deliver reliable insights that improve performance, accountability, and impact. Our team is committed to supporting sustainable development through data-driven planning, effective implementation, and continuous learning.

We strive to be a trusted partner in transforming data into knowledge and knowledge into action for sustainable and inclusive development in Rwanda and beyond.</p>
                <a href="" class="btn btn-primary py-md-3 px-md-5 rounded-pill">Get A Quote</a>
            </div>
            <div class="col-lg-6">
                <div class="h-100 d-flex flex-column justify-content-center bg-primary p-5">
                    <div class="d-flex text-white mb-5">
                        <div class="d-flex flex-shrink-0 align-items-center justify-content-center bg-white text-primary rounded-circle mx-auto mb-4" style="width: 60px; height: 60px;">
                            <i class="fa fa-user-tie fs-4"></i>
                        </div>
                        <div class="ps-4">
                            <h3>Business Planning</h3>
                            <p class="mb-0">We support organizations and entrepreneurs to develop practical, results-oriented business plans that guide growth and sustainability. Our services include business model development, strategic planning, market analysis, operational planning, and performance frameworks. We help transform ideas into structured plans that attract investment, improve efficiency, and support informed decision-making.</p>
                        </div>
                    </div>
                    <div class="d-flex text-white mb-5">
                        <div class="d-flex flex-shrink-0 align-items-center justify-content-center bg-white text-primary rounded-circle mx-auto mb-4" style="width: 60px; height: 60px;">
                            <i class="fa fa-chart-line fs-4"></i>
                        </div>
                        <div class="ps-4">
                            <h3>Financial Analaysis</h3>
                            <p class="mb-0">Our financial analysis services help organizations understand their financial health and make data-driven decisions. We provide budgeting and forecasting, cost–benefit analysis, financial modeling, cash-flow analysis, and financial risk assessment. By translating financial data into actionable insights, we support improved accountability, sustainability, and strategic planning.</p>
                        </div>
                    </div>
                    <div class="d-flex text-white">
                        <div class="d-flex flex-shrink-0 align-items-center justify-content-center bg-white text-primary rounded-circle mx-auto mb-4" style="width: 60px; height: 60px;">
                            <i class="fa fa-balance-scale fs-4"></i>
                        </div>
                        <div class="ps-4">
                            <h3>legal Advisory</h3>
                            <p class="mb-0">We offer advisory support on legal and regulatory matters relevant to organizations, projects, and programs. Our services include compliance guidance, contract review, institutional governance support, and policy interpretation. We help clients navigate legal requirements, manage risk, and ensure operations align with applicable laws and best practices.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- About End -->
    

    <!-- Services Start -->
    <div id="what-we-offer" class="container-fluid pt-6 px-5">
        <div class="text-center mx-auto mb-5" style="max-width: 600px;">
            <h1 class="display-5 mb-0">What We Offer</h1>
            <hr class="w-25 mx-auto bg-primary">
        </div>
        <div class="row g-5">
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-user-tie fa-2x"></i>
                    </div>
                    <h3 class="mb-3">Business Research</h3>
                    <p class="mb-0">We conduct evidence-based research to support informed decision-making, program improvement, and organizational growth.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-chart-pie fa-2x"></i>
                    </div>
                    <h3 class="mb-3">Stretagic Planning</h3>
                    <p class="mb-0">We support organizations to design clear strategies, results frameworks, and action plans aligned with their mission and goals.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-chart-line fa-2x"></i>
                    </div>
                    <h3 class="mb-3">Market Analysis</h3>
                    <p class="mb-0">We analyze market trends, stakeholder needs, and opportunities to guide investment, program design, and business positioning.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-chart-area fa-2x"></i>
                    </div>
                    <h3 class="mb-3">Financial Analaysis</h3>
                    <p class="mb-0">We provide financial assessments, budgeting support, and cost-effectiveness analysis to strengthen accountability and sustainability.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-balance-scale fa-2x"></i>
                    </div>
                    <h3 class="mb-3">legal Advisory</h3>
                    <p class="mb-0">We offer guidance on regulatory compliance, governance frameworks, and institutional policies to support operational integrity.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="service-item bg-secondary text-center px-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-circle mx-auto mb-4" style="width: 90px; height: 90px;">
                        <i class="fa fa-house-damage fa-2x"></i>
                    </div>
                    <h3 class="mb-3">Tax & Insurance</h3>
                    <p class="mb-0">We advise on tax compliance and insurance planning to help organizations manage risks and meet statutory requirements.</p>
                </div>
            </div>
        </div>
    </div>
    <!-- Services End -->


    <!-- Features Start -->
    <div id="why-choose-us" class="container-fluid py-6 px-5">
        <div class="text-center mx-auto mb-5" style="max-width: 600px;">
            <h1 class="display-5 mb-0">Why Choose Us!!!</h1>
            <hr class="w-25 mx-auto bg-primary">
        </div>
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="row g-5">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="fa fa-cubes text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Best in Monitoring & Evaluation</h3>
                        </div>
                        <p class="mb-0">We deliver high-quality, evidence-based monitoring, evaluation, and research services aligned with international standards and local context.</p>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="fa fa-percent text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Proven Success Rate</h3>
                        </div>
                        <p class="mb-0">Our approaches consistently support improved program performance, accountability, and informed decision-making.</p>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="fa fa-award text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Recognized Expertise</h3>
                        </div>
                        <p class="mb-0">Our team brings strong technical expertise and practical experience across development, governance, and private sector projects.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="d-block bg-primary h-100 text-center">
                    <img class="img-fluid" src="img/edouard-bg.png" alt="">
                    <div class="p-4">
                        <p class="text-white mb-4">CiMEL Rwanda is dedicated to turning data into practical, evidence-based insights. Through rigorous research methods, ethical standards, and continuous learning, we support organizations to strengthen performance, improve accountability, and achieve sustainable, measurable development outcomes.</p>
                        <a href="about.php" class="btn btn-light py-md-3 px-md-5 rounded-pill mb-2">Learn More</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="row g-5">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="far fa-smile-beam text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Client Satisfaction</h3>
                        </div>
                        <p class="mb-0">We prioritize client needs and deliver reliable, timely, and impactful solutions that build long-term partnerships.</p>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="fa fa-user-tie text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Professional Advisors</h3>
                        </div>
                        <p class="mb-0">Our multidisciplinary team provides expert guidance in research, strategic planning, financial analysis, and compliance.</p>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                <i class="fa fa-headset text-white"></i>
                            </div>
                            <h3 class="h5 mb-0" style="font-weight: 600; color: #2c3e50;">Responsive Support</h3>
                        </div>
                        <p class="mb-0">We provide reliable and timely support throughout project implementation to ensure smooth collaboration and success.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Features Start -->


    <!-- Quote Start -->
    <div id="free-quote" class="container-fluid bg-secondary px-0">
        <div class="row g-0">
            <div class="col-lg-6 py-6 px-5">
                <h1 class="display-5 mb-4">Request A Free Quote</h1>
                <p class="mb-4">Contact CiMEL Rwanda to discuss your project, program, or organizational needs. We offer tailored consultancy services in monitoring and evaluation, research, strategic planning, and advisory support. Our team will review your requirements, provide expert guidance, and propose cost-effective solutions aligned with your objectives. Reach out to us today to receive a customized quotation and begin a results-driven partnership.</p>
                <form>
                    <div class="row gx-3">
                        <div class="col-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="form-floating-1" placeholder="John Doe">
                                <label for="form-floating-1">Full Name</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="form-floating-2" placeholder="name@example.com">
                                <label for="form-floating-2">Email address</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-floating">
                                <select class="form-select" id="floatingSelect" aria-label="Financial Consultancy">
                                    <option selected>Financial Consultancy</option>
                                    <option value="1">Strategy Consultancy</option>
                                    <option value="2">Tax Consultancy</option>
                                </select>
                                <label for="floatingSelect">Select A Service</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-primary w-100 h-100" type="submit">Request A Quote</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-lg-6" style="min-height: 400px;">
                <div class="position-relative h-100">
                    <img class="position-absolute w-100 h-100" src="img/quote.jpg" style="object-fit: cover;">
                </div>
            </div>
        </div>
    </div>
    <!-- Quote End -->


    <!-- Team Start -->
    <div id="our-team" class="container-fluid py-6 px-5" style="padding-bottom: 1.5rem;">
        <div class="text-center mx-auto mb-4" style="max-width: 800px;">
            <h1 class="display-5 mb-0">Our Expert Team</h1>
            <hr class="w-25 mx-auto bg-primary">
            <p class="lead mt-3">Meet our dedicated team of professionals committed to your success</p>
        </div>
        
        <div class="team-carousel position-relative">
            <button class="team-prev position-absolute top-50 start-0 translate-middle-y bg-white rounded-circle border-0 p-3 shadow" style="z-index: 10; left: -20px;">
                <i class="fas fa-chevron-left text-primary"></i>
            </button>
            
            <div class="team-carousel-inner overflow-hidden">
                <div class="team-carousel-track">
                    <!-- Team Member 1 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/edouard.jpg" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Prof. Edouard MUSABANGANJI</h5>
                            <p class="text-uppercase text-primary">Founder & CEO</p>
                        </div>
                    </div>

                    <!-- Team Member 2 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture1.jpg" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Idrissa Ndizeye</h5>
                            <p class="text-uppercase text-primary">Board of Directors: Chairperson</p>
                        </div>
                    </div>

                    <!-- Team Member 3 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture2.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Dr. Polycarpe Nshimirimana</h5>
                            <p class="text-uppercase text-primary">Board of Directors: Vice-<br>Chairperson</p>
                        </div>
                    </div>

                    <!-- Team Member 4 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture4.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Dr. Etienne Ndemezo</h5>
                            <p class="text-uppercase text-primary">Board of Directors: Member</p>
                        </div>
                    </div>

                    <!-- Team Member 5 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture5.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Theogene Karangwa</h5>
                            <p class="text-uppercase text-primary">Board of Directors: Member</p>
                        </div>
                    </div>

                    <!-- Team Member 6 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/pascal.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Pascal Nkurunziza</h5>
                            <p class="text-uppercase text-primary">Board of Directors: Member</p>
                        </div>
                    </div>

                    <!-- Team Member 7 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/julienne.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Ms. Kampogo Julienne</h5>
                            <p class="text-uppercase text-primary">Head of Operations <br>Management Unit</p>
                        </div>
                    </div>

                    <!-- Team Member 8 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/pacifique.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Pacifique Hakizimana</h5>
                            <p class="text-uppercase text-primary">Head of Technology, Data - <br> Analytics and Learning (TDAL) Unit</p>
                        </div>
                    </div>

                    <!-- Team Member 9 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture9.jpg" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Placide Habumugisha</h5>
                            <p class="text-uppercase text-primary">Head of Business Development <br>(BD) Unit</p>
                        </div>
                    </div>

                    <!-- Team Member 10 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/Picture10.png" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Etienne Nsabuwera</h5>
                            <p class="text-uppercase text-primary">Head of MEL and Research<br> Unit </p>
                        </div>
                    </div>

                    <!-- Team Member 11 -->
                    <div class="team-item">
                        <div class="position-relative overflow-hidden rounded">
                            <img class="img-fluid w-100" src="img/team-2.jpg" alt="Team Member">
                            <div class="team-overlay">
                                <div class="d-flex justify-content-center">
                                    <a class="btn btn-linkedin" href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a class="btn btn-twitter" href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                                    <a class="btn btn-facebook" href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="text-center p-4">
                            <h5 class="mb-1">Mr. Ernest Ndayisaba</h5>
                            <p class="text-uppercase text-primary">Head of Administration <br>& Finance Unit</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <button class="team-next position-absolute top-50 end-0 translate-middle-y bg-white rounded-circle border-0 p-3 shadow" style="z-index: 10; right: -20px;">
                <i class="fas fa-chevron-right text-primary"></i>
            </button>
        </div>
        
        <style>
            .team-carousel {
                position: relative;
                padding: 0 40px;
            }
            
            .team-carousel-inner {
                overflow: hidden;
                position: relative;
            }
            
            .team-carousel-track {
                display: flex;
                transition: transform 0.5s ease;
                gap: 20px;
                padding: 20px 0;
            }
            
            .team-item {
                min-width: calc(33.333% - 14px);
                flex: 0 0 auto;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                background: #fff;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
                margin-bottom: 1.5rem;
                position: relative;
            }
            
            .team-item .position-relative {
                height: 200px;
                overflow: hidden;
                margin: 0;
                border-radius: 8px 8px 0 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #f8f9fa;
            }
            
            .team-item img {
                width: auto;
                height: 100%;
                object-fit: contain;
                transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
                border-radius: 8px 8px 0 0;
                padding: 10px;
            }
            
            .team-item:hover img {
                transform: scale(1.05);
            }
            
            .team-item:hover {
                transform: translateY(-5px);
                box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15);
            }
            
            .team-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(0deg, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.6) 100%);
                display: flex;
                align-items: flex-end;
                justify-content: center;
                opacity: 0;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                padding: 1.5rem;
                transform: translateY(10px);
            }
            
            .team-item:hover .team-overlay {
                opacity: 1;
                transform: translateY(0);
            }
            
            .team-overlay .btn {
                width: 36px;
                height: 36px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0;
                margin: 0 5px;
                border: none;
                border-radius: 50%;
                background: #337A83;
                color: #fff;
                font-size: 14px;
                transition: all 0.3s ease;
                box-shadow: 0 2px 5px rgba(0,0,0,0.2);
                border: 1px solid rgba(255,255,255,0.3);
            }
            
            .team-overlay .btn:hover {
                transform: translateY(-3px) scale(1.1);
                box-shadow: 0 4px 8px rgba(0,0,0,0.3);
                background: #337A83;
                opacity: 0.9;
                color: #fff;
                border-color: #fff;
            }
            
            .team-overlay .btn i {
                transition: all 0.3s ease;
                color: #fff;
            }
            
            .team-overlay .btn:hover i {
                transform: scale(1.2);
            }
            
            .team-overlay .btn-linkedin:hover {
                background: #0077B5 !important;
                border-color: #0077B5;
            }
            
            .team-overlay .btn-twitter:hover {
                background: #1DA1F2 !important;
                border-color: #1DA1F2;
            }
            
            .team-overlay .btn-facebook:hover {
                background: #4267B2 !important;
                border-color: #4267B2;
            }
            
            .team-item:hover .team-overlay {
                opacity: 1;
            }
            
            .team-prev, .team-next {
                transition: all 0.3s;
            }
            
            .team-prev:hover, .team-next:hover {
                background-color: var(--primary) !important;
                color: white !important;
            }
            
            .team-prev:hover i, .team-next:hover i {
                color: white !important;
            }
            
            @media (max-width: 991px) {
                .team-item {
                    min-width: calc(50% - 10px);
                }
            }
            
            @media (max-width: 575px) {
                .team-item {
                    min-width: 100%;
                }
            }
        </style>
        
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const track = document.querySelector('.team-carousel-track');
                const items = document.querySelectorAll('.team-item');
                const prevBtn = document.querySelector('.team-prev');
                const nextBtn = document.querySelector('.team-next');
                let currentIndex = 0;
                
                function getItemsPerPage() {
                    return window.innerWidth <= 575 ? 1 : window.innerWidth < 992 ? 2 : 3;
                }
                
                let itemsPerPage = getItemsPerPage();
                
                function updateCarousel() {
                    const itemWidth = items[0].offsetWidth + 20; // 20px for gap
                    track.style.transform = `translateX(-${currentIndex * itemWidth}px)`;
                    
                    // Disable/enable buttons based on current index
                    prevBtn.disabled = currentIndex === 0;
                    nextBtn.disabled = currentIndex >= items.length - itemsPerPage;
                }
                
                prevBtn.addEventListener('click', () => {
                    if (currentIndex > 0) {
                        currentIndex--;
                        updateCarousel();
                    }
                });
                
                nextBtn.addEventListener('click', () => {
                    if (currentIndex < items.length - itemsPerPage) {
                        currentIndex++;
                        updateCarousel();
                    }
                });
                
                // Handle window resize
                window.addEventListener('resize', () => {
                    const newItemsPerPage = getItemsPerPage();
                    if (newItemsPerPage !== itemsPerPage) {
                        itemsPerPage = newItemsPerPage;
                        currentIndex = 0;
                        updateCarousel();
                    }
                });
                
                // Initialize
                updateCarousel();
            });
        </script>
    </div>
    <!-- Team End -->

    <div style="height: 3px; width: 140px; margin: 0 auto; background: linear-gradient(90deg, rgba(0,0,0,0), var(--primary), rgba(0,0,0,0));"></div>


    <!-- Blog Start -->
    <div id="blog" class="container-fluid py-6 px-5" style="padding-top: 1.5rem;">
        <div class="text-center mx-auto mb-4" style="max-width: 600px;">
            <h1 class="display-5 mb-0">Latest Publications</h1>
            <hr class="w-25 mx-auto bg-primary">
        </div>
        
        <div class="publication-carousel position-relative">
            <button class="pub-prev position-absolute top-50 start-0 translate-middle-y bg-white rounded-circle border-0 p-3 shadow" style="z-index: 10; left: -20px;">
                <i class="fas fa-chevron-left text-primary"></i>
            </button>
            
            <div class="publication-carousel-inner overflow-hidden">
                <div class="publication-carousel-track d-flex" style="gap: 20px; transition: transform 0.5s ease;">
                    <?php if (empty($publications)): ?>
                        <div class="col-12 text-center">
                            <p class="lead">No publications available at the moment.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($publications as $pub): 
                            $date = new DateTime($pub['published_at'] ?? $pub['created_at']);
                            $day = $date->format('d');
                            $month = $date->format('M');
                            $year = $date->format('Y');
                        ?>
                            <div class="publication-item" style="min-width: calc(33.333% - 14px); flex: 0 0 auto;">
                                <div class="blog-item bg-light rounded overflow-hidden shadow-sm h-100">
                                    <div class="position-relative overflow-hidden" style="height: 250px;">
                                        <?php if ($pub['image_path']): ?>
                                            <img class="img-fluid w-100 h-100" src="<?php echo htmlspecialchars($pub['image_path']); ?>" alt="" style="object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                                <i class="fa fa-book-open fa-4x text-primary opacity-25"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bg-secondary d-flex">
                                        <div class="flex-shrink-0 d-flex flex-column justify-content-center text-center bg-primary text-white px-4">
                                            <span><?php echo $day; ?></span>
                                            <h5 class="text-uppercase m-0"><?php echo $month; ?></h5>
                                            <span><?php echo $year; ?></span>
                                        </div>
                                        <div class="d-flex flex-column justify-content-center py-3 px-4">
                                            <div class="d-flex mb-2">
                                                <small class="text-uppercase me-3"><i class="bi bi-person me-2"></i><?php echo htmlspecialchars($pub['author_name']); ?></small>
                                                <small class="text-uppercase"><i class="bi bi-bookmarks me-2"></i>Publication</small>
                                            </div>
                                            <a class="h4" href="publication_detail.php?id=<?php echo $pub['id']; ?>"><?php echo htmlspecialchars($pub['title']); ?></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <button class="pub-next position-absolute top-50 end-0 translate-middle-y bg-white rounded-circle border-0 p-3 shadow" style="z-index: 10; right: -20px;">
                <i class="fas fa-chevron-right text-primary"></i>
            </button>
        </div>

        <style>
            .publication-carousel {
                padding: 0 40px;
            }
            .pub-prev, .pub-next {
                transition: all 0.3s;
                width: 50px;
                height: 50px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .pub-prev:hover, .pub-next:hover {
                background-color: var(--primary) !important;
                color: white !important;
            }
            .pub-prev:hover i, .pub-next:hover i {
                color: white !important;
            }
            .blog-item {
                transition: all 0.3s ease;
            }
            .blog-item:hover {
                transform: translateY(-5px);
                box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1) !important;
            }
            @media (max-width: 991px) {
                .publication-item {
                    min-width: calc(50% - 10px) !important;
                }
            }
            @media (max-width: 575px) {
                .publication-item {
                    min-width: 100% !important;
                }
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const track = document.querySelector('.publication-carousel-track');
                const items = document.querySelectorAll('.publication-item');
                const prevBtn = document.querySelector('.pub-prev');
                const nextBtn = document.querySelector('.pub-next');
                
                if (items.length === 0) {
                    if (prevBtn) prevBtn.style.display = 'none';
                    if (nextBtn) nextBtn.style.display = 'none';
                    return;
                }

                let currentIndex = 0;
                
                function getItemsPerPage() {
                    return window.innerWidth <= 575 ? 1 : window.innerWidth < 992 ? 2 : 3;
                }
                
                let itemsPerPage = getItemsPerPage();
                
                function updateCarousel() {
                    const itemWidth = items[0].offsetWidth + 20; // 20px for gap
                    track.style.transform = `translateX(-${currentIndex * itemWidth}px)`;
                    
                    if (prevBtn) prevBtn.disabled = currentIndex === 0;
                    if (nextBtn) nextBtn.disabled = currentIndex >= items.length - itemsPerPage;
                    
                    if (items.length <= itemsPerPage) {
                        if (prevBtn) prevBtn.style.display = 'none';
                        if (nextBtn) nextBtn.style.display = 'none';
                    } else {
                        if (prevBtn) prevBtn.style.display = 'flex';
                        if (nextBtn) nextBtn.style.display = 'flex';
                    }
                }
                
                if (prevBtn) {
                    prevBtn.addEventListener('click', () => {
                        if (currentIndex > 0) {
                            currentIndex--;
                            updateCarousel();
                        }
                    });
                }
                
                if (nextBtn) {
                    nextBtn.addEventListener('click', () => {
                        if (currentIndex < items.length - itemsPerPage) {
                            currentIndex++;
                            updateCarousel();
                        }
                    });
                }
                
                window.addEventListener('resize', () => {
                    const newItemsPerPage = getItemsPerPage();
                    if (newItemsPerPage !== itemsPerPage) {
                        itemsPerPage = newItemsPerPage;
                        currentIndex = 0;
                        updateCarousel();
                    }
                });
                
                updateCarousel();
            });
        </script>
    </div>
    <!-- Blog End -->


    <!-- Footer Start -->
    <div class="container-fluid bg-primary p-5">
        <div class="row g-5">
            <div class="col-12 text-center">
                <h1 class="display-5 mb-4 text-white">Stay Update!!!</h1>
                <form class="mx-auto text-white" style="max-width: 600px;" action="newsletter_subscribe.php" method="POST">
                    <div class="input-group">
                        <input type="email" name="email" class="form-control border-1 border-white bg-transparent text-white p-3" placeholder="Your Email" required style="color: white !important;" onfocus="this.placeholder=''" onblur="this.placeholder='Your Email'">
                        <input type="hidden" name="redirect" value="index.php">
                        <button class="btn btn-dark px-4 text-white border-white" type="submit" style="background-color: rgba(0,0,0,0.2) !important;">Sign Up</button>
                    </div>
                    <style>
                        .form-control::placeholder {
                            color: rgba(255,255,255,0.7) !important;
                        }
                        .form-control:focus {
                            box-shadow: 0 0 0 0.25rem rgba(255,255,255,0.25) !important;
                            border-color: white !important;
                            background-color: rgba(255,255,255,0.1) !important;
                        }
                        .btn-dark:hover {
                            background-color: #000 !important;
                        }
                    </style>
                </form>
                <?php if (!empty($_GET['subscribed'])): ?>
                <div class="alert alert-success mt-3 d-inline-block px-4 py-2">
                <?php
                    $msg = 'You have been subscribed successfully.';
                    if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['subscription_flash'])) {
                        $msg = (string)$_SESSION['subscription_flash'];
                        unset($_SESSION['subscription_flash']);
                    }
                    echo htmlspecialchars($msg);
                ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="container-fluid bg-dark text-secondary p-5">
        <div class="row g-5">
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Quick Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>About Us</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Our Services</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Latest Publications</a>
                    <a class="text-secondary" href="contact.php"><i class="bi bi-arrow-right text-primary me-2"></i>Contact Us</a>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Popular Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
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
    
    <!-- Footer End -->


    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary btn-lg-square rounded-circle back-to-top"><i class="bi bi-arrow-up"></i></a>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
    <!-- Page Transitions -->
    <script src="js/page-transitions.js"></script>
    
    <!-- Chat Bot -->
    <div class="chat-bot-container">
        <div class="chat-bot-widget" id="chatBotWidget">
            <div class="chat-bot-header">
                <div class="chat-bot-info">
                    <div class="chat-bot-avatar">
                        <i class="bi bi-robot"></i>
                    </div>
                    <div class="chat-bot-details">
                        <h6>Consult Assistant</h6>
                        <span class="status-indicator online">Online</span>
                    </div>
                </div>
                <button class="chat-bot-close" id="closeChatBot">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            
            <div class="chat-bot-messages" id="chatMessages">
                <div class="chat-message bot-message">
                    <div class="message-content">
                        <p>Hello! Welcome to CiMEL Rwanda. I'm your virtual assistant. We specialize in Monitoring & Evaluation, Research, Strategic Planning, and Advisory Support. How can we help you achieve your organizational goals today?</p>
                    </div>
                    <div class="message-time">Just now</div>
                </div>
            </div>
            
            <div class="chat-bot-input-container">
                <div class="chat-bot-input-wrapper">
                    <input type="text" id="chatInput" placeholder="Ask any question..." style="padding: 10px; border-radius: 10px; border: none; width: 80%"/>
                    <button id="sendMessageBtn" style="padding: 10px; border-radius: 10px; border: none; width: 20%">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <button class="chat-bot-toggle" id="chatBotToggle">
            <i class="bi bi-chat-dots"></i>
            <span class="chat-badge">1</span>
        </button>
    </div>

    <!-- Chat Bot JavaScript -->
    <script>
        // Chat Bot functionality
        document.addEventListener('DOMContentLoaded', function() {
            const chatBotToggle = document.getElementById('chatBotToggle');
            const chatBotWidget = document.getElementById('chatBotWidget');
            const closeChatBot = document.getElementById('closeChatBot');
            const chatInput = document.getElementById('chatInput');
            const sendMessageBtn = document.getElementById('sendMessageBtn');
            const chatMessages = document.getElementById('chatMessages');
            const chatBadge = document.querySelector('.chat-badge');
            
            let isOpen = false;
            let messageCount = 1;
            
            // Toggle chat bot
            chatBotToggle.addEventListener('click', function() {
                isOpen = !isOpen;
                if (isOpen) {
                    chatBotWidget.style.display = 'block';
                    chatBadge.style.display = 'none';
                    chatInput.focus();
                } else {
                    chatBotWidget.style.display = 'none';
                }
            });
            
            // Close chat bot
            closeChatBot.addEventListener('click', function() {
                isOpen = false;
                chatBotWidget.style.display = 'none';
            });
            
            // Send message function
            function sendMessage() {
                const message = chatInput.value.trim();
                if (message) {
                    // Add user message
                    addMessage(message, true);
                    chatInput.value = '';
                    
                    // Simulate bot response
                    setTimeout(() => {
                        const botResponse = generateBotResponse(message);
                        addMessage(botResponse, false);
                    }, 1000);
                }
            }
            
            // Add message to chat
            function addMessage(content, isUser = false) {
                const messageDiv = document.createElement('div');
                messageDiv.className = `chat-message ${isUser ? 'user-message' : 'bot-message'}`;
                
                const messageContent = document.createElement('div');
                messageContent.className = 'message-content';
                
                const messageText = document.createElement('p');
                messageText.textContent = content;
                messageContent.appendChild(messageText);
                
                const messageTime = document.createElement('div');
                messageTime.className = 'message-time';
                const now = new Date();
                messageTime.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                
                messageDiv.appendChild(messageContent);
                messageDiv.appendChild(messageTime);
                
                chatMessages.appendChild(messageDiv);
                
                // Auto-scroll to bottom to show newest message
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
            
            // Check if chat is empty and restore default message
            function checkAndRestoreDefaultMessage() {
                const messages = chatMessages.querySelectorAll('.chat-message');
                if (messages.length === 0) {
                    const defaultMessageDiv = document.createElement('div');
                    defaultMessageDiv.className = 'chat-message bot-message';
                    
                    const defaultMessageContent = document.createElement('div');
                    defaultMessageContent.className = 'message-content';
                    
                    const defaultMessageText = document.createElement('p');
                    defaultMessageText.textContent = "Hello! Welcome to CiMEL Rwanda. I'm your virtual assistant. We specialize in Monitoring & Evaluation, Research, Strategic Planning, and Advisory Support. How can we help you achieve your organizational goals today?";
                    defaultMessageContent.appendChild(defaultMessageText);
                    
                    const defaultTime = document.createElement('div');
                    defaultTime.className = 'message-time';
                    defaultTime.textContent = "Just now";
                    
                    defaultMessageDiv.appendChild(defaultMessageContent);
                    defaultMessageDiv.appendChild(defaultTime);
                    
                    chatMessages.appendChild(defaultMessageDiv);
                }
            }
            
            // Generate bot responses
            function generateBotResponse(message) {
                const lowerMessage = message.toLowerCase();
                
                if (lowerMessage.includes('hello') || lowerMessage.includes('hi')) {
                    return "Hello! Thank you for visiting CiMEL Rwanda. We are here to support your project with expert monitoring, evaluation, and strategic insights. How may we assist you?";
                } else if (lowerMessage.includes('service') || lowerMessage.includes('what do you do')) {
                    return "CiMEL Rwanda offers tailored consultancy in: 1. Monitoring & Evaluation (M&E) 2. Research & Data Analysis 3. Strategic Planning 4. Advisory Support. We help organizations make evidence-based decisions.";
                } else if (lowerMessage.includes('price') || lowerMessage.includes('cost') || lowerMessage.includes('quote')) {
                    return "Our solutions are customized to your specific needs. Please visit our 'Get a Quote' page or contact us directly so we can understand your requirements and provide a cost-effective proposal.";
                } else if (lowerMessage.includes('contact') || lowerMessage.includes('phone') || lowerMessage.includes('email') || lowerMessage.includes('location')) {
                    return "You can reach us at +012 345 6789 or via email at info@example.com. We are available Monday-Friday, 9AM-6PM to discuss your project needs.";
                } else if (lowerMessage.includes('about') || lowerMessage.includes('who are you')) {
                    return "CiMEL Rwanda is a leading consultancy firm dedicated to turning data into practical insights. We partner with organizations to strengthen performance, improve accountability, and achieve sustainable development outcomes.";
                } else if (lowerMessage.includes('appointment') || lowerMessage.includes('meeting')) {
                    return "We'd love to discuss your project. Please let us know your preferred date and time, or reach out via our Contact page to schedule a consultation with our experts.";
                } else {
                    return "Thank you for your inquiry. To provide you with the best assistance regarding our M&E and research services, please contact our team directly at info@example.com.";
                }
            }
            
            // Event listeners
            sendMessageBtn.addEventListener('click', sendMessage);
            chatInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    sendMessage();
                }
            });
            
            // Show notification badge when closed and new messages would appear
            setInterval(() => {
                if (!isOpen && messageCount > 1) {
                    chatBadge.style.display = 'block';
                    chatBadge.textContent = messageCount;
                }
            }, 1000);
        });
    </script>

    <!-- Scroll to Top Button -->
    <button class="scroll-to-top" id="scrollToTopBtn" aria-label="Scroll to top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // Show/hide scroll-to-top button based on scroll position
        const scrollToTopBtn = document.getElementById('scrollToTopBtn');
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.add('visible');
            } else {
                scrollToTopBtn.classList.remove('visible');
            }
        });

        // Smooth scroll to top when button is clicked
        scrollToTopBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>

    <!-- Loading Spinner Script -->
    <script src="js/page-transitions.js"></script>
</body>

</html>


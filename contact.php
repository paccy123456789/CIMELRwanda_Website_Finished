<?php
session_start();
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
    <link href="css/style.css" rel="stylesheet">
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
}</style>
    <!-- Enhanced Styles -->
    <link href="css/enhancements.css" rel="stylesheet">
    
    <!-- Premium Styles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="css/premium.css" rel="stylesheet">
    </head>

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
                <a href="publications.php" class="nav-item nav-link">Publications</a>
                <a href="quote.php" class="nav-item nav-link">Get a Quote</a>
                <a href="faqs.php" class="nav-item nav-link">FAQs</a>
                <a href="contact.php" class="nav-item nav-link">Contact</a>
                <a href="login.php" class="nav-item nav-link text-primary fw-bold">Staff Portal</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->


    <!-- Page Header Start -->
    <div class="container-fluid bg-dark p-5">
        <div class="row">
            <div class="col-12 text-center">
                <h1 class="display-4 text-white">Contact Us</h1>
                <a href="index.php">Home</a>
                <i class="far fa-square text-primary px-2"></i>
                Contact
            </div>
        </div>
    </div>
    <!-- Page Header End -->


    <!-- Contact Start -->
    <div class="container-fluid bg-secondary px-0">
        <div class="row g-0">
            <div class="col-lg-6 py-6 px-5">
                <h1 class="display-5 mb-4">Contact For Any Queries</h1>
                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_SESSION['flash']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>
                <form action="contact_crud.php" method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="form-floating-1" name="name" placeholder="John Doe" required>
                                <label for="form-floating-1">Full Name</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-floating">
                                <input type="email" class="form-control" id="form-floating-2" name="email" placeholder="name@example.com" required>
                                <label for="form-floating-2">Email address</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="form-floating-3" name="subject" placeholder="Subject" required>
                                <label for="form-floating-3">Subject</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <textarea class="form-control richtext" placeholder="Message" id="form-floating-4" name="message" style="height: 150px" required></textarea>
                                <label for="form-floating-4">Message</label>
                                <small class="text-muted">Use bold, italic, lists, and links if needed.</small>
                              </div>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary w-100 py-3" type="submit">Submit</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-lg-6" style="min-height: 400px;">
                <div class="position-relative h-100">
                    <iframe class="position-relative w-100 h-100"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3987.6285907114!2d30.0586!3d-1.9443!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x19dca76b4b3b8c7b%3A0x8b7c3b3b3b3b3b3b!2sKigali%20City%20Tower!5e0!3m2!1sen!2srw!4v1603794290143!5m2!1sen!2srw"
                        frameborder="0" style="border:0;" allowfullscreen="" aria-hidden="false" tabindex="0"></iframe>
                </div>
            </div>
        </div>
    </div>
    <!-- Contact End -->


    <!-- Footer Start -->
    <div class="container-fluid bg-primary text-secondary p-5">
        <div class="row g-5">
            <div class="col-12 text-center">
                <h1 class="display-5 mb-4" style="color: #ffffff !important;">Stay Update!!!</h1>
                <form class="mx-auto" style="max-width: 600px;" action="newsletter_subscribe.php" method="POST">
                    <div class="input-group">
                        <input type="email" class="form-control border-white p-3" name="email" placeholder="Your Email" required>
                        <input type="hidden" name="redirect" value="contact.php">
                        <button class="btn btn-dark px-4" type="submit">Sign Up</button>
                    </div>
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
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Our Services</a>
                    <a class="text-secondary mb-2" href="#"><i class="bi bi-arrow-right text-primary me-2"></i>Latest Publications</a>
                    <a class="text-secondary" href="contact.php"><i class="bi bi-arrow-right text-primary me-2"></i>Contact Us</a>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h3 class="text-white mb-4">Popular Links</h3>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
                    <a class="text-secondary mb-2" href="index.php"><i class="bi bi-arrow-right text-primary me-2"></i>Home</a>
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
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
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
                        <p>Hello! I'm your consultation assistant. How can I help you today?</p>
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
                    defaultMessageText.textContent = "Hello! I'm your consultation assistant. How can I help you today?";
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
                    return "Hello! How can I assist you with our consultancy services today?";
                } else if (lowerMessage.includes('service')) {
                    return "We offer business consultancy, strategic planning, and operational optimization services. Would you like more details about any specific service?";
                } else if (lowerMessage.includes('price') || lowerMessage.includes('cost')) {
                    return "Our pricing varies based on your specific needs. I'd be happy to schedule a consultation to discuss your requirements and provide a custom quote.";
                } else if (lowerMessage.includes('contact') || lowerMessage.includes('phone') || lowerMessage.includes('email')) {
                    return "You can reach us at +012 345 6789 or info@example.com. We're available Monday-Friday, 9AM-6PM.";
                } else if (lowerMessage.includes('appointment') || lowerMessage.includes('meeting')) {
                    return "I can help you schedule a consultation. Please let me know your preferred date and time, and I'll arrange it for you.";
                } else {
                    return "Thank you for your message. For more detailed assistance, please contact our team directly at info@example.com or call +012 345 6789.";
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
        
        // Smooth scroll to top when clicked
        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>

    <!-- Loading Spinner Script -->
    <script src="js/page-transitions.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
    <script>
        (function () {
            function startTiny() {
                if (!window.tinymce) return;
            tinymce.init({
                selector: 'textarea.richtext',
                    menubar: false,
                    plugins: 'lists link table',
                    toolbar: 'undo redo | formatselect | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link table | removeformat',
                    branding: false,
                    height: 240
                });
            }
            function enableBasicEditors() {
                var tas = document.querySelectorAll('textarea.richtext');
                tas.forEach(function (ta) {
                    if (ta.dataset.enhanced === '1') return;
                    ta.dataset.enhanced = '1';
                    var tb = document.createElement('div');
                    tb.className = 'btn-group mb-2';
                    function addBtn(text, handler) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-sm btn-outline-secondary';
                        btn.innerHTML = text;
                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            handler();
                        });
                        tb.appendChild(btn);
                    }
                    function wrapSelection(prefix, suffix) {
                        var s = ta.selectionStart || 0, e = ta.selectionEnd || 0;
                        var v = ta.value; if (e < s) { var t = s; s = e; e = t; }
                        ta.value = v.slice(0, s) + prefix + v.slice(s, e) + suffix + v.slice(e);
                        ta.focus();
                        ta.setSelectionRange(s + prefix.length, e + prefix.length);
                    }
                    function prefixLines(marker) {
                        var s = ta.selectionStart || 0, e = ta.selectionEnd || 0;
                        var v = ta.value;
                        var before = v.slice(0, s);
                        var selected = v.slice(s, e);
                        var after = v.slice(e);
                        var block = selected || '';
                        var lines = block.split(/\r?\n/).map(function (ln) {
                            if (!ln.trim()) return ln;
                            return marker + ' ' + ln.replace(/^\s*([-*]|\d+\.)\s+/, '');
                        }).join('\n');
                        var startLineIdx = before.lastIndexOf('\n') + 1;
                        var endLineIdx = e + (lines.length - block.length);
                        ta.value = before + lines + after;
                        ta.focus();
                        ta.setSelectionRange(startLineIdx, endLineIdx);
                    }
                    addBtn('<strong>B</strong>', function () { wrapSelection('<strong>', '</strong>'); });
                    addBtn('<em>I</em>', function () { wrapSelection('<em>', '</em>'); });
                    addBtn('<u>U</u>', function () { wrapSelection('<u>', '</u>'); });
                    addBtn('•', function () { prefixLines('-'); });
                    addBtn('1.', function () { prefixLines('1.'); });
                    addBtn('Link', function () {
                        var url = prompt('Enter URL');
                        if (!url) return;
                        wrapSelection('<a href="' + url + '">', '</a>');
                    });
                    addBtn('Clear', function () {
                        var v = ta.value;
                        ta.value = v.replace(/<\/?(strong|em|u|a|ul|ol|li|br|div|span|table|thead|tbody|tr|th|td)[^>]*>/gi, '');
                    });
                    ta.parentNode.insertBefore(tb, ta);
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startTiny);
            } else {
                startTiny();
            }
            setTimeout(function () {
                if (!window.tinymce) {
                    var s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js';
                    s.referrerPolicy = 'origin';
                    s.onload = startTiny;
                    document.head.appendChild(s);
                }
                setTimeout(function(){ if (!window.tinymce) enableBasicEditors(); }, 1200);
            }, 800);
        })();
    </script>
</body>

</html>


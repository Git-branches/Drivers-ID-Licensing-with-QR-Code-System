<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver's ID License Application System</title>
    <link rel="icon" type="image/x-icon" href="driverslogo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="driverslogo.png" alt="Driver's ID Licensing Logo" width="65" height="65" onerror="this.style.display='none'">
                <i class=""></i> Driver's ID Licensing
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#process">Process</a>
                    </li>
                    <li class="nav-item">
                        <button class="btn-theme-toggle" id="themeToggle">
                            <i class="fas fa-moon" id="themeIcon"></i>
                        </button>
                    </li>
                    <li class="nav-item">
                        <a class="btn-gradient" href="auth/login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <div class="badge-new">
                        <i class="fas fa-sparkles"></i>
                        <span>Trusted by 15,000+ Applicants</span>
                    </div>
                    <h1>
                        Get Your Driver's ID License <span class="gradient-text">Online</span>
                    </h1>
                    <p style="margin-right: 10%;">Smooth, secure, and simple. Apply for your driver's license from anywhere, track your application in real-time, and get approved faster than ever.</p>
                    <div class="hero-buttons">
                        <a href="auth/register.php" class="btn-hero-primary">
                            Start Application <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="#process" class="btn-hero-secondary">
                            How It Works <i class="fas fa-play-circle"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image">
                        <img src="https://www.filepino.com/wp-content/uploads/2023/07/Copy-of-SLP-Featured-Photos-678-x-381-px-47.png" alt="Driver License">
                        <div class="floating-card floating-card-1">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div>
                                    <strong style="display: block;">Fast Approval</strong>
                                    <small style="color: var(--text-secondary);">24-48 hours</small>
                                </div>
                            </div>
                        </div>
                        <div class="floating-card floating-card-2">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div>
                                    <strong style="display: block;">100% Secure</strong>
                                    <small style="color: var(--text-secondary);">High-level encryption</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <span class="stat-number">15K</span>
                        <span class="stat-label">Applications Processed</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <span class="stat-number">24h</span>
                        <span class="stat-label">Average Response Time</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <span class="stat-number">95%</span>
                        <span class="stat-label">Success Rate</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <span class="stat-number">95★</span>
                        <span class="stat-label">User Rating</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Why Choose Us</span>
                <h2>Everything You Need in One Platform</h2>
                <p style="color: var(--text-secondary);">Powerful features designed to make your license application process seamless and efficient</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4>Lightning Fast</h4>
                        <p style="color: var(--text-secondary);">Get your application reviewed within 24-48 hours. Our automated system ensures quick processing times.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Secure & Private</h4>
                        <p style="color: var(--text-secondary);">Bank-level encryption protects your data. Your information is safe and confidential with us.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>Mobile Friendly</h4>
                        <p style="color: var(--text-secondary);">Apply from any device - desktop, tablet, or smartphone. Access your application anytime, anywhere.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h4>Easy Upload</h4>
                        <p style="color: var(--text-secondary);">Drag and drop your documents. We support all common file formats for maximum convenience.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Real-Time Tracking</h4>
                        <p style="color: var(--text-secondary);">Monitor your application status at every step. Get instant updates via email and dashboard.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>24/7 Support</h4>
                        <p style="color: var(--text-secondary);">Our dedicated support team is always ready to help. Get assistance whenever you need it.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Process Section -->
    <section class="process" id="process">
        <div class="container">
            <div class="section-header">
                <span class="section-badge"><b>Application Process</b></span>
                <h2>Simple Steps to Your License</h2>
                <p style="color: var(--text-secondary);">Follow our straightforward process to get your driver's license quickly and easily</p>
            </div>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-dot">1</div>
                    <div class="timeline-content">
                        <h4>Create Account</h4>
                        <p style="color: var(--text-secondary);">Sign up with your email and create a secure password. Fill in your basic information to get started.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot">2</div>
                    <div class="timeline-content">
                        <h4>Complete Application</h4>
                        <p style="color: var(--text-secondary);">Fill out the comprehensive form with your personal details, address, and driving preferences.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot">3</div>
                    <div class="timeline-content">
                        <h4>Upload Documents</h4>
                        <p style="color: var(--text-secondary);">Submit your ID, proof of address, and photo through our secure upload system. Multiple formats accepted.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot">4</div>
                    <div class="timeline-content">
                        <h4>Get Approved</h4>
                        <p style="color: var(--text-secondary);">Track your application status in real-time. Receive confirmation and next steps via email once approved.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to Get Your License?</h2>
                <p>Join thousands of satisfied applicants who have successfully obtained their driver's license through our platform. Start your application today!</p>
                <a href="auth/register.php" class="btn-cta">
                    Apply Now <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-id-card"></i> Driver's ID Licensing</h5>
                    <p style="color: var(--text-secondary); line-height: 1.8;">Making driver's license applications simple, fast, and accessible for everyone. Your trusted partner in licensing services.</p>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Platform</h5>
                    <ul class="footer-links">
                        <li><a href="#home">Home</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#process">Process</a></li>
                        <li><a href="auth/register.php">Apply Now</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Account</h5>
                    <ul class="footer-links">
                        <li><a href="auth/login.php">Login</a></li>
                        <li><a href="auth/register.php">Register</a></li>
                        <li><a href="#">Track Status</a></li>
                        <li><a href="#">Support</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5>Contact Us</h5>
                    <ul class="footer-links">
                        <li><i class="fas fa-envelope me-2"></i> support@Driver's ID Licensing.com</li>
                        <li><i class="fas fa-phone me-2"></i> +63 123 456 7890</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i> Kiamba, Philippines</li>
                        <li><i class="fas fa-clock me-2"></i> Mon-Fri, 8AM-6PM</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 Driver's ID Licensing. All rights reserved. | <a href="#" style="color: var(--text-secondary); text-decoration: none;">Privacy Policy</a> | <a href="#" style="color: var(--text-secondary); text-decoration: none;">Terms of Service</a></p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        try {
            // Theme Toggle
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const html = document.documentElement;

            // Check for saved theme preference or default to 'light'
            const currentTheme = localStorage.getItem('theme') || 'light';
            html.setAttribute('data-theme', currentTheme);
            updateThemeIcon(currentTheme);

            themeToggle.addEventListener('click', () => {
                const currentTheme = html.getAttribute('data-theme');
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                html.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                updateThemeIcon(newTheme);
            });

            function updateThemeIcon(theme) {
                if (theme === 'dark') {
                    themeIcon.classList.remove('fa-moon');
                    themeIcon.classList.add('fa-sun');
                } else {
                    themeIcon.classList.remove('fa-sun');
                    themeIcon.classList.add('fa-moon');
                }
            }

            // Navbar scroll effect
            window.addEventListener('scroll', function() {
                const navbar = document.querySelector('.navbar');
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            });

            // Smooth scrolling
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Animate elements on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                        entry.target.classList.add('animated');
                    }
                });
            }, observerOptions);

            // Observe feature cards, timeline items, and stat cards
            document.querySelectorAll('.feature-card, .timeline-item, .stat-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });

            // Add stagger animation to feature cards and stat cards
            document.querySelectorAll('.feature-card, .stat-card').forEach((card, index) => {
                card.style.transitionDelay = `${index * 0.1}s`;
            });

            // Counter animation for stats
            function animateCounter(element, target) {
                let current = 0;
                const increment = target / 100;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        element.textContent = target;
                        clearInterval(timer);
                    } else {
                        element.textContent = Math.floor(current);
                    }
                }, 20);
            }

            // Trigger counter animation when stats section is visible
            const statsObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                        entry.target.classList.add('animated');
                        const numbers = entry.target.querySelectorAll('.stat-number');
                        numbers.forEach(num => {
                            const text = num.textContent.replace(/[^0-9]/g, '');
                            const value = parseInt(text);
                            if (!isNaN(value)) {
                                num.textContent = '0';
                                setTimeout(() => {
                                    animateCounter(num, value);
                                }, 200);
                            }
                        });
                    }
                });
            }, { threshold: 0.5 });

            const statsSection = document.querySelector('.stats');
            if (statsSection) {
                statsObserver.observe(statsSection);
            }

            // Limit parallax effect to prevent overlap
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const hero = document.querySelector('.hero');
                const stats = document.querySelector('.stats');
                if (hero && stats) {
                    const heroHeight = hero.offsetHeight;
                    const maxTranslate = heroHeight * 0.3; // Limit translation to 30% of hero height
                    const translateY = Math.min(scrolled * 0.3, maxTranslate);
                    if (scrolled < heroHeight) {
                        hero.style.transform = `translateY(${translateY}px)`;
                    } else {
                        hero.style.transform = `translateY(${maxTranslate}px)`;
                    }
                }
            });

            // Add hover effect to timeline dots
            document.querySelectorAll('.timeline-dot').forEach(dot => {
                dot.addEventListener('mouseenter', function() {
                    this.style.transform = 'translate(-50%, -50%) scale(1.2)';
                });
                dot.addEventListener('mouseleave', function() {
                    this.style.transform = 'translate(-50%, -50%) scale(1)';
                });
            });
        } catch (error) {
            console.error('JavaScript error:', error);
        }
    </script>
</body>
</html>
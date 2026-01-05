<?php
session_start();
if (!isset($_SESSION['user_id']) && isset($_GET['redirect']) && $_GET['redirect'] == 'login') {
    header("Location: index.php?redirect=dashboard");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All-in-One EventConnect-Booking Platform</title>
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body style="background: url('event.jpeg') no-repeat center center fixed; background-size: cover;">
    <header class="header">
        <nav class="nav">
            <div class="logo">SNM-EventConnect</div>
            <ul class="nav-menu">
                <li><a href="#home">Home</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#how-it-works">How It Works</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <button class="cta-button" onclick="openLoginPage()">Book Now</button>
            <?php else: ?>
                <button class="cta-button" onclick="window.location.href='<?php echo $_SESSION['user_type'] === 'user' ? 'rough.html' : 'partner_dashboard.html'; ?>'">Dashboard</button>
            <?php endif; ?>
            <div class="hamburger">☰</div>
        </nav>
    </header>
    <section id="home" class="hero">
        <div class="hero-content">
            <h1>All-in-One EventConnect Booking Platform!</h1>
            <p>Plan, Book, and Celebrate Weddings, Birthdays, Corporate Events & More – Stress-Free!</p>
            <div class="search-form">
                <input type="text" placeholder="Search for Events, Venues, Services...">
                <button <?php echo isset($_SESSION['user_id']) ? 'onclick="window.location.href=\'' . ($_SESSION['user_type'] === 'user' ? 'rough.html' : 'partner_dashboard.html') . '\'"' : 'onclick="openLoginPage()"'; ?>>Get Started</button>
            </div>
        </div>
        <div class="hero-bg"></div>
    </section>
    <section id="services" class="services">
        <h2 class="section-title">Our Services <span class="brushstroke"></span></h2>
        <div class="services-container">
            <div class="service-card">
                <img src="event.jpeg" alt="Events" class="service-img">
                <div class="service-content">
                    <h3>Events</h3>
                    <p>From weddings and birthdays to corporate galas and music fests, we craft every event with passion and precision. Whatever the occasion, we bring the vibe, the team, and the magic to make it unforgettable. Let SNM-EventConnect handle the details while you enjoy the spotlight!</p>
                </div>
            </div>
            <div class="service-card">
                <img src="photo 1.webp" alt="Photographers" class="service-img">
                <div class="service-content">
                    <h3>Photography</h3>
                    <p>Be it a pre-wedding shoot, baby shower, birthday bash, or a grand event — we frame memories that last a lifetime. Our professional photographers turn emotions into timeless stories. Smile, pose, and let SNM-EventConnect make every shot picture-perfect!</p>
                </div>
            </div>
            <div class="service-card">
                <img src="catering 1.webp" alt="Caterers" class="service-img">
                <div class="service-content">
                    <h3>Catering</h3>
                    <p>From grand weddings to intimate gatherings, our catering services serve up delicious memories. Choose from diverse cuisines, live counters, and themed food stations — all crafted to impress. Let SNM-EventConnect bring flavor, freshness, and finesse to your event!</p>
                </div>
            </div>
        </div>
    </section>
    <section id="how-it-works" class="how-it-works">
        <h2>How It Works</h2>
        <div class="how-it-works-content">
            <h3>Your Seamless Journey with SNM-EventConnect</h3>
            <div class="step">
                <span class="step-number">1</span>
                <div class="step-content">
                    <h4>Browse & Select Your Service</h4>
                    <p>From weddings and birthdays to corporate functions and concerts — explore a wide range of event services like photography, catering, and full event planning, all in one place.</p>
                </div>
            </div>
            <div class="step">
                <span class="step-number">2</span>
                <div class="step-content">
                    <h4>Customize Your Booking</h4>
                    <p>Pick your date, set your budget, and choose the services you need. Whether it's an intimate celebration or a grand affair, we tailor it to your vision.</p>
                </div>
            </div>
            <div class="step">
                <span class="step-number">3</span>
                <div class="step-content">
                    <h4>Partner Match & Planning</h4>
                    <p>Get connected with verified event partners instantly. Discuss ideas, finalize details, and plan everything stress-free with our trusted professionals.</p>
                </div>
            </div>
            <div class="step">
                <span class="step-number">4</span>
                <div class="step-content">
                    <h4>Relax & Celebrate</h4>
                    <p>With everything planned and executed by our team, all you need to do is show up and enjoy your event. It ensures every moment is memorable!</p>
                </div>
            </div>
        </div>
    </section>
    <section id="contact" class="contact">
        <h2 class="section-title">Contact Us <span class="brushstroke"></span></h2>
        <div class="contact-container">
            <div class="contact-card">
                <h3>Contact Us</h3>
                <form class="contact-form" method="POST" action="contact.php">
                    <div class="form-group">
                        <input type="text" name="first_name" placeholder="First Name" required>
                    </div>
                    <div class="form-group">
                        <input type="text" name="last_name" placeholder="Last Name" required>
                    </div>
                    <div class="form-group">
                        <input type="tel" name="mobile_no" placeholder="Mobile No" pattern="[0-9]{10}" required>
                    </div>
                    <div class="form-group">
                        <input type="email" name="email" placeholder="Email" required>
                    </div>
                    <div class="form-group">
                        <textarea name="message" placeholder="Message" required></textarea>
                    </div>
                    <button type="submit" class="submit-button">Send Message</button>
                </form>
            </div>
        </div>
    </section>
    <section id="faq" class="faq">
        <h2 class="section-title">Frequently Asked Questions <span class="brushstroke"></span></h2>
        <div class="faq-container">
            <div class="faq-card">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>What is SNM-EventConnect and how does it work?</h3>
                    <span class="faq-toggle">+</span>
                </div>
                <p class="faq-answer">The SNM-EventConnect is an all-in-one platform where users can easily book services for events such as birthdays, weddings, corporate functions, and more. You can choose event types, select services like photography or catering, and manage everything from one place.</p>
            </div>
            <div class="faq-card">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>Can I book multiple services at once?</h3>
                    <span class="faq-toggle">+</span>
                </div>
                <p class="faq-answer">Yes, you can book multiple services at once through our platform by selecting your desired services during the booking process.</p>
            </div>
            <div class="faq-card">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>How do I become a SNM-EventConnect Partner?</h3>
                    <span class="faq-toggle">+</span>
                </div>
                <p class="faq-answer">To become a SNM-EventConnect Partner, please visit our partner registration page and fill out the application form with your business details.</p>
            </div>
            <div class="faq-card">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>How do I track my event booking status?</h3>
                    <span class="faq-toggle">+</span>
                </div>
                <p class="faq-answer">You can track your event booking status by logging into your SNM-EventConnect account and checking the 'My Bookings' section.</p>
            </div>
        </div>
    </section>
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <p>The SNM-EventConnect is online event booking service. SVN-EventConnect offers event booking through its website.</p>
            </div>
            <div class="footer-section">
                <h4>About SNM-EventConnect</h4>
                <ul>
                    <li><a href="#contact">Contact Us</a></li>
                    <li><a href="#mobile">Mobile Version</a></li>
                    <li><a href="admin_dashboard.html">Admin Login</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Info</h4>
                <ul>
                    <li><a href="#terms">T&C</a></li>
                    <li><a href="#privacy">Privacy Policy</a></li>
                    <li><a href="#careers">Careers</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Services</h4>
                <ul>
                    <li><a href="#events">Events</a></li>
                    <li><a href="#photography">Photography</a></li>
                    <li><a href="#catering">Catering</a></li>
                </ul>
            </div>
            <div class="footer-bottom">
                <p>© 2025 SNM-EventConnect Pvt Ltd. All rights reserved</p>
            </div>
        </div>
    </footer>
    <div id="modal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Start Your Event Planning</h2>
            <form>
                <input type="text" placeholder="Event Type">
                <input type="text" placeholder="Location">
                <input type="date" placeholder="Date">
                <button type="submit">Search</button>
            </form>
        </div>
    </div>
    <script>
        function openLoginPage() {
            sessionStorage.setItem('redirectUrl', 'rough.html');
            window.location.href = 'login.html';
        }

        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const toggle = element.querySelector('.faq-toggle');
            answer.classList.toggle('open');
            toggle.textContent = answer.classList.contains('open') ? '−' : '+';
        }

        function closeModal() {
            document.getElementById('modal').style.display = 'none';
        }
    </script>
    <script src="dashboard.js"></script>
</body>
</html>
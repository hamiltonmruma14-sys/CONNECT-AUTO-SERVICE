<?php
session_start();
// Check if user is logged in
$is_logged_in = isset($_SESSION['username']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connect Auto Service - Find Professional Vehicle Services</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="css/style.css">
  <style>
    :root {
      --primary-color: #0d6efd;
      --secondary-color: #6c757d;
      --dark-color: #212529;
      --light-color: #f8f9fa;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .navbar-brand img {
      height: 50px;
      transition: transform 0.3s;
    }
    
    .navbar-brand:hover img {
      transform: scale(1.05);
    }
    
    .main-nav {
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .secondary-nav {
      background-color: var(--dark-color) !important;
    }
    
    .hero-section {
      background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('images/hero-bg.jpg');
      background-size: cover;
      background-position: center;
      color: white;
      padding: 100px 0;
      text-align: center;
    }
    
    .service-card {
      transition: all 0.3s;
      margin-bottom: 20px;
      border-radius: 10px;
      overflow: hidden;
      border: none;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .service-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.2);
    }
    
    .service-icon {
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 15px;
    }
    
    .btn-primary {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
    }
    
    footer {
      background-color: var(--dark-color);
      color: white;
    }
    
    .search-box {
      max-width: 500px;
      margin: 0 auto;
    }
  </style>
</head>

<body>
  <!-- Navigation -->
  <div class="container-fluid p-0">
    <!-- Main Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white main-nav">
      <div class="container">
        <a class="navbar-brand" href="index.php">
          <img src="./images/logo.png" alt="Connect Auto Service" class="logo">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item">
              <a class="nav-link active" href="index.php">Home</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="services.php">Services</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="about.php">About Us</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="contact.php">Contact</a>
            </li>
          </ul>
          <form class="d-flex search-box">
            <div class="input-group">
              <input type="text" class="form-control" placeholder="Search services...">
              <button class="btn btn-primary" type="submit">
                <i class="fas fa-search"></i>
              </button>
            </div>
          </form>
        </div>
      </div>
    </nav>

    <!-- Secondary Navigation (User) -->
    <nav class="navbar navbar-expand-lg navbar-dark secondary-nav">
      <div class="container">
        <div class="collapse navbar-collapse" id="navbarUser">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <?php if($is_logged_in): ?>
              <li class="nav-item">
                <span class="nav-link">Welcome, <?php echo $_SESSION['username']; ?></span>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-user-circle"></i> Dashboard</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a>
              </li>
            <?php endif; ?>
          </ul>
         
        </div>
      </div>
    </nav>
  </div>

  <!-- Hero Section -->
  <section class="hero-section">
    <div class="container">
      <h1 class="display-4 fw-bold mb-4">Professional Auto Services</h1>
      <p class="lead mb-5">Find the best mechanics and service providers in your area</p>
      <a href="services.php" class="btn btn-primary btn-lg px-4 me-2">Browse Services</a>
      <?php if(!$is_logged_in): ?>
        <a href="register.php" class="btn btn-outline-light btn-lg px-4">Join Now</a>
      <?php endif; ?>
    </div>
  </section>

  <!-- Main Content -->
  <div class="container my-5">
    <div class="text-center mb-5">
      <h2>Our Popular Services</h2>
      <p class="lead text-muted">Quality service for all your vehicle needs</p>
    </div>

    <div class="row g-4">
      <!-- Service Card 1 -->
      <div class="col-md-4">
        <div class="card service-card h-100">
          <div class="card-body text-center p-4">
            <div class="service-icon">
              <i class="fas fa-oil-can"></i>
            </div>
            <h4 class="card-title">Oil Change</h4>
            <p class="card-text">Professional oil change service with premium quality oils and filters.</p>
            <p class="h5 text-primary">From TZS10000</p>
            <a href="service-detail.php?id=1" class="btn btn-outline-primary mt-3">View Details</a>
          </div>
        </div>
      </div>

      <!-- Service Card 2 -->
      <div class="col-md-4">
        <div class="card service-card h-100">
          <div class="card-body text-center p-4">
            <div class="service-icon">
              <i class="fas fa-car-battery"></i>
            </div>
            <h4 class="card-title">Battery Replacement</h4>
            <p class="card-text">Complete battery testing and replacement with warranty.</p>
            <p class="h5 text-primary">From TZS20000</p>
            <a href="service-detail.php?id=2" class="btn btn-outline-primary mt-3">View Details</a>
          </div>
        </div>
      </div>

      <!-- Service Card 3 -->
      <div class="col-md-4">
        <div class="card service-card h-100">
          <div class="card-body text-center p-4">
            <div class="service-icon">
              <i class="fas fa-tire"></i>
            </div>
            <h4 class="card-title">Tire Services</h4>
            <p class="card-text">Tire rotation, balancing, and replacement services.</p>
            <p class="h5 text-primary">From TZS 30000</p>
            <a href="service-detail.php?id=3" class="btn btn-outline-primary mt-3">View Details</a>
          </div>
        </div>
      </div>
    </div>

    <div class="text-center mt-5">
      <a href="services.php" class="btn btn-primary btn-lg">View All Services</a>
    </div>
  </div>

  <!-- How It Works Section -->
  <section class="bg-light py-5">
    <div class="container">
      <div class="text-center mb-5">
        <h2>How It Works</h2>
        <p class="lead text-muted">Get your vehicle serviced in 3 easy steps</p>
      </div>
      
      <div class="row g-4">
        <div class="col-md-4 text-center">
          <div class="p-4">
            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
              <i class="fas fa-search fa-2x"></i>
            </div>
            <h4 class="my-3">1. Find a Service</h4>
            <p>Browse our wide range of auto services and select what you need.</p>
          </div>
        </div>
        
        <div class="col-md-4 text-center">
          <div class="p-4">
            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
              <i class="fas fa-calendar-check fa-2x"></i>
            </div>
            <h4 class="my-3">2. Book Appointment</h4>
            <p>Choose your preferred date and time for the service.</p>
          </div>
        </div>
        
        <div class="col-md-4 text-center">
          <div class="p-4">
            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
              <i class="fas fa-car fa-2x"></i>
            </div>
            <h4 class="my-3">3. Get Serviced</h4>
            <p>Our professional mechanics will take care of your vehicle.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="py-5">
    <div class="container">
      <div class="row">
        <div class="col-md-4 mb-4 mb-md-0">
          <h5>Connect Auto Service</h5>
          <p>Providing quality auto services since 2024. We're committed to keeping your vehicle in top condition.</p>
          <div class="social-icons">
            <a href="#" class="text-white me-2"><i class="fab fa-facebook-f"></i></a>
            <a href="#" class="text-white me-2"><i class="fab fa-twitter"></i></a>
            <a href="#" class="text-white me-2"><i class="fab fa-instagram"></i></a>
            <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
          </div>
        </div>
        
        <div class="col-md-2 mb-4 mb-md-0">
          <h5>Quick Links</h5>
          <ul class="list-unstyled">
            <li><a href="index.php" class="text-white">Home</a></li>
            <li><a href="services.php" class="text-white">Services</a></li>
            <li><a href="about.php" class="text-white">About Us</a></li>
            <li><a href="contact.php" class="text-white">Contact</a></li>
          </ul>
        </div>
        
        <div class="col-md-3 mb-4 mb-md-0">
          <h5>Services</h5>
          <ul class="list-unstyled">
            <li><a href="services.php#maintenance" class="text-white">Maintenance</a></li>
            <li><a href="services.php#repairs" class="text-white">Repairs</a></li>
            <li><a href="services.php#tires" class="text-white">Tire Services</a></li>
            <li><a href="services.php#diagnostics" class="text-white">Diagnostics</a></li>
          </ul>
        </div>
        
        <div class="col-md-3">
          <h5>Contact Us</h5>
          <ul class="list-unstyled">
            <li><i class="fas fa-map-marker-alt me-2"></i> 1 Auto St, Mzumbe </li>
            <li><i class="fas fa-phone me-2"></i> +255 756019819 </li>
            <li><i class="fas fa-envelope me-2"></i> info@connectautoservice.com</li>
          </ul>
        </div>
      </div>
      
      <hr class="my-4 bg-light">
      
      <div class="text-center">
        <p class="mb-0">All rights reserved © Connect Auto Service 2025 | Designed by PABLO</p>
      </div>
    </div>
  </footer>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Custom JS -->
  <script src="js/script.js"></script>
</body>
</html>
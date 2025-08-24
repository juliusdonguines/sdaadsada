<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {     
    header("Location: login.php");     
    exit(); 
}  
$username = $_SESSION['username'] ?? 'Guest'; 

include 'db.php';

// Function to render stars
function renderStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= round($rating)) ? '★' : '☆';
    }
    return "<span class='rating-stars'>$stars</span>";
}

// Function to get resources by type
function getResourcesByType($conn, $type) {
    $stmt = $conn->prepare("
        SELECT 
            r.id, r.name, r.pax, r.images, r.is_available, r.price,
            COALESCE(AVG(rv.rating), 0) AS avg_rating,
            COUNT(rv.id) AS review_count
        FROM resources r
        LEFT JOIN bookings b ON b.resource_id = r.id
        LEFT JOIN reviews rv ON rv.booking_id = b.id
        WHERE r.type = ?
        GROUP BY r.id
        ORDER BY r.name
    ");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    return $stmt->get_result();
}

// Function to render resource cards
function renderResourceCards($result, $type) {
    $output = '';
    $cardCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $cardCount++;
        $images = array_filter(explode(",", $row['images']));
        $resourceId = $row['id'];
        $avgRating = $row['avg_rating'];
        $reviewCount = $row['review_count'];
        $available = $row['is_available'];
        $price = $row['price'];
        
        $statusClass = $available ? 'available' : 'unavailable';
        
        $output .= '<div class="facility-card ' . $statusClass . '" data-card="' . $resourceId . '">';
        
        // Photo Gallery Section
        $output .= '<div class="card-image-gallery">';
        
        if (!empty($images)) {
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            
            foreach ($images as $index => $image) {
                $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                $activeClass = $index === 0 ? ' active' : '';
                $output .= '<img src="' . $imagePath . '" alt="' . htmlspecialchars($row['name']) . '" class="main-image' . $activeClass . '" data-index="' . $index . '" onclick="openPhotoModal(this.src)">';
            }
            
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            
            // Navigation arrows (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<button class="gallery-nav prev-btn" data-direction="prev">‹</button>';
                $output .= '<button class="gallery-nav next-btn" data-direction="next">›</button>';
            }
            
            $output .= '</div>';
            
            // Thumbnail strip (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<div class="gallery-thumbnails">';
                foreach ($images as $index => $image) {
                    $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                    $activeClass = $index === 0 ? ' active' : '';
                    $output .= '<img src="' . $imagePath . '" alt="Thumbnail" class="thumbnail' . $activeClass . '" data-index="' . $index . '">';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>';
        } else {
            // Placeholder image
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            $output .= '<img src="assets/placeholder.jpg" alt="' . htmlspecialchars($row['name']) . '" class="main-image active">';
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            $output .= '</div>';
            $output .= '</div>';
        }
        
        // Photo count badge
        $output .= '<div class="photo-count-badge">' . count($images) . ' photos</div>';
        
        $output .= '</div>';
        
        // Card Content
        $output .= '<div class="card-content">';
        $output .= '<h3>' . htmlspecialchars($row['name']) . '</h3>';
        
        $output .= '<div class="facility-details">';
        $output .= '<span class="capacity">Up to ' . (int)$row['pax'] . ' guests</span>';
        $output .= '<span class="price">₱' . number_format($price, 0) . '</span>';
        $output .= '</div>';
        
        if ($reviewCount > 0) {
            $output .= '<div class="rating-section">';
            $output .= renderStars($avgRating);
            $output .= '<span class="rating-text">' . number_format($avgRating, 1) . ' (' . $reviewCount . ' reviews)</span>';
            $output .= '</div>';
        }
        
        $output .= '<div class="card-actions">';
        if ($available) {
            $output .= '<a href="reserve.php?resource_id=' . $row['id'] . '" class="btn-reserve">Reserve Now</a>';
            $output .= '<a href="book.php?resource_id=' . $row['id'] . '" class="btn-book">Book Instantly</a>';
        } else {
            $output .= '<button class="btn-unavailable" disabled>Unavailable</button>';
        }
        $output .= '</div>';
        
        $output .= '</div>';
        $output .= '</div>';
    }
    
    return $output;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bato Spring Resort - Your Gateway to Relaxation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fffe;
            color: #1e293b;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #064e3b 0%, #065f46 100%);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 80px;
        }

        .logo {
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .nav-menu {
            display: flex;
            gap: 35px;
            align-items: center;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 6px;
            position: relative;
        }

        .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: #10b981;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .resources-dropdown {
            position: relative;
        }

        .dropdown-toggle {
            cursor: pointer;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            background: none;
            border: none;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            position: relative;
        }

        .dropdown-toggle:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }

        .dropdown-toggle::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: #10b981;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .dropdown-toggle:hover::after {
            width: 100%;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 220px;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.1);
            padding: 12px 0;
            margin-top: 12px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-15px);
            transition: all 0.3s ease;
        }

        .resources-dropdown.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 14px 24px;
            color: #374151;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }

        .dropdown-menu a:hover {
            background: linear-gradient(90deg, rgba(16, 185, 129, 0.05) 0%, transparent 100%);
            color: #065f46;
            border-left-color: #10b981;
        }

        /* Hero Section */
        .welcome-section {
            background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%);
            color: white;
            text-align: center;
            padding: 160px 30px 80px;
            margin-top: 80px;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.03"><circle cx="30" cy="30" r="2"/></g></svg>');
            opacity: 0.4;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-content h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            letter-spacing: -1px;
            background: linear-gradient(45deg, #ffffff 0%, rgba(255, 255, 255, 0.8) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-content p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 40px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 16px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            display: inline-block;
            backdrop-filter: blur(10px);
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 80px 30px;
        }

        .section {
            margin-bottom: 100px;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #064e3b;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .section-subtitle {
            color: #6b7280;
            font-size: 1.2rem;
            font-weight: 400;
        }

        /* Modern Grid Layout */
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
            gap: 40px;
            margin-top: 60px;
        }

        .facility-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(6, 78, 59, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(16, 185, 129, 0.08);
            position: relative;
        }

        .facility-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #10b981 0%, #059669 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .facility-card:hover::before {
            opacity: 1;
        }

        .facility-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(6, 78, 59, 0.15);
        }

        .facility-card.unavailable {
            opacity: 0.6;
        }

        /* Enhanced Photo Gallery */
        .card-image-gallery {
            position: relative;
            background: #f8fffe;
        }

        .gallery-container {
            position: relative;
        }

        .gallery-main-image {
            position: relative;
            height: 320px;
            overflow: hidden;
            background: linear-gradient(45deg, #f3f4f6 0%, #e5e7eb 100%);
        }

        .main-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            opacity: 0;
            transition: all 0.5s ease;
            position: absolute;
            top: 0;
            left: 0;
            background: #ffffff;
            cursor: zoom-in;
        }

        .main-image.active {
            opacity: 1;
        }

        /* Photo Modal */
        .photo-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.95);
            cursor: zoom-out;
            backdrop-filter: blur(4px);
        }

        .photo-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-image {
            max-width: 95%;
            max-height: 95%;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        .modal-close {
            position: absolute;
            top: 30px;
            right: 40px;
            color: white;
            font-size: 50px;
            font-weight: 300;
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        .modal-close:hover {
            opacity: 0.7;
        }

        /* Modern Navigation Arrows */
        .gallery-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.95);
            color: #065f46;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            opacity: 0;
            z-index: 10;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .facility-card:hover .gallery-nav {
            opacity: 1;
        }

        .gallery-nav:hover {
            background: #10b981;
            color: white;
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 12px 35px rgba(16, 185, 129, 0.3);
        }

        .prev-btn {
            left: 20px;
        }

        .next-btn {
            right: 20px;
        }

        /* Enhanced Thumbnails */
        .gallery-thumbnails {
            display: flex;
            gap: 12px;
            padding: 20px;
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            background: linear-gradient(180deg, rgba(248, 255, 254, 0.8) 0%, rgba(240, 253, 250, 0.9) 100%);
        }

        .gallery-thumbnails::-webkit-scrollbar {
            display: none;
        }

        .thumbnail {
            width: 80px;
            height: 65px;
            object-fit: cover;
            border-radius: 12px;
            cursor: pointer;
            opacity: 0.6;
            transition: all 0.4s ease;
            border: 3px solid transparent;
            flex-shrink: 0;
            background: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .thumbnail:hover {
            opacity: 0.8;
            transform: scale(1.05);
        }

        .thumbnail.active {
            opacity: 1;
            border-color: #10b981;
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.25);
        }

        /* Modern Photo Count Badge */
        .photo-count-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(6, 78, 59, 0.9);
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 600;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .unavailable-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(0, 0, 0, 0.7) 0%, rgba(0, 0, 0, 0.5) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            z-index: 5;
            backdrop-filter: blur(2px);
        }

        /* Modern Card Content */
        .card-content {
            padding: 32px;
            background: linear-gradient(180deg, #ffffff 0%, #fafffe 100%);
        }

        .card-content h3 {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: #064e3b;
            letter-spacing: -0.3px;
        }

        .facility-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 16px 0;
            border-top: 1px solid rgba(16, 185, 129, 0.1);
            border-bottom: 1px solid rgba(16, 185, 129, 0.1);
        }

        .capacity {
            color: #6b7280;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .price {
            font-size: 1.4rem;
            font-weight: 700;
            color: #065f46;
            letter-spacing: -0.5px;
        }

        .rating-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            padding: 12px 16px;
            background: rgba(16, 185, 129, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(16, 185, 129, 0.1);
        }

        .rating-stars {
            color: #f59e0b;
            font-size: 1.1rem;
        }

        .rating-text {
            color: #6b7280;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Modern Action Buttons */
        .card-actions {
            display: flex;
            gap: 16px;
        }

        .btn-reserve, .btn-book {
            flex: 1;
            padding: 16px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }

        .btn-reserve {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
            color: #065f46;
            border: 2px solid rgba(16, 185, 129, 0.2);
        }

        .btn-reserve:hover {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.15) 100%);
            border-color: rgba(16, 185, 129, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.2);
        }

        .btn-book {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: 2px solid transparent;
        }

        .btn-book:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        .btn-unavailable {
            flex: 1;
            padding: 16px 20px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            color: #9ca3af;
            border: 2px solid #e5e7eb;
            cursor: not-allowed;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Enhanced Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 30px;
            color: #6b7280;
            background: white;
            border-radius: 20px;
            border: 2px dashed rgba(16, 185, 129, 0.2);
        }

        .empty-state h3 {
            font-size: 1.4rem;
            margin-bottom: 12px;
            color: #374151;
        }

        /* Enhanced Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                height: auto;
                padding: 25px 20px;
                gap: 25px;
            }

            .nav-menu {
                flex-wrap: wrap;
                gap: 20px;
                justify-content: center;
            }

            .welcome-section {
                padding: 180px 20px 60px;
            }

            .welcome-content h1 {
                font-size: 2.5rem;
            }

            .facilities-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .section-title {
                font-size: 2rem;
            }

            .card-actions {
                flex-direction: column;
            }

            .main-content {
                padding: 60px 20px;
            }

            .card-content {
                padding: 24px;
            }

            .gallery-thumbnails {
                padding: 15px;
            }

            .thumbnail {
                width: 60px;
                height: 48px;
            }
        }

        /* Enhanced Animations */
        .facility-card {
            animation: fadeInUp 0.8s ease-out;
        }

        .facility-card:nth-child(2) { animation-delay: 0.1s; }
        .facility-card:nth-child(3) { animation-delay: 0.2s; }
        .facility-card:nth-child(4) { animation-delay: 0.3s; }
        .facility-card:nth-child(5) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="#" class="logo">Bato Spring Resort</a>
            <nav class="nav-menu">
                <a href="#" class="nav-link">Fees</a>
                <a href="see_bookings.php" class="nav-link">Bookings</a>
                <a href="my_reservations.php" class="nav-link">My Reservations</a>
                <a href="rates.php" class="nav-link">Rates</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <a href="aboutus.php" class="nav-link">About Us</a>
                <div class="resources-dropdown">
                    <button class="dropdown-toggle">
                        Facilities
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="cottage.php">Cottages</a>
                        <a href="room.php">Rooms</a>
                        <a href="table.php">Tables</a>
                        <a href="familyroom.php">Family Rooms</a>
                        <a href="aircondition.php">AC Rooms</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Welcome Section -->
    <section class="welcome-section">
        <div class="welcome-content">
            <h1>Welcome back, <?php echo htmlspecialchars($username); ?>!</h1>
            <p>Discover our beautiful facilities and book your perfect getaway at Bato Spring Resort. From cozy cottages to spacious family rooms, we have everything you need for a memorable stay.</p>
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Cottages Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Cottages</h2>
                <p class="section-subtitle">Perfect for day trips and small gatherings</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $cottages = getResourcesByType($conn, 'Cottage');
                $cottageCards = renderResourceCards($cottages, 'Cottage');
                echo $cottageCards ? $cottageCards : '<div class="empty-state"><h3>No cottages available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Standard Rooms</h2>
                <p class="section-subtitle">Comfortable overnight accommodation</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $rooms = getResourcesByType($conn, 'Room');
                $roomCards = renderResourceCards($rooms, 'Room');
                echo $roomCards ? $roomCards : '<div class="empty-state"><h3>No rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Air Conditioned Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Air Conditioned Rooms</h2>
                <p class="section-subtitle">Premium comfort with climate control</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $acRooms = getResourcesByType($conn, 'Aircondition');
                $acCards = renderResourceCards($acRooms, 'Aircondition');
                echo $acCards ? $acCards : '<div class="empty-state"><h3>No AC rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Family Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Family Rooms</h2>
                <p class="section-subtitle">Spacious accommodations for larger groups</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $familyRooms = getResourcesByType($conn, 'Family Room');
                $familyCards = renderResourceCards($familyRooms, 'Family Room');
                echo $familyCards ? $familyCards : '<div class="empty-state"><h3>No family rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Tables Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Tables</h2>
                <p class="section-subtitle">Reserve your dining spot</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $tables = getResourcesByType($conn, 'Table');
                $tableCards = renderResourceCards($tables, 'Table');
                echo $tableCards ? $tableCards : '<div class="empty-state"><h3>No tables available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>
    </main>

    <!-- Photo Modal for Full View -->
    <div id="photoModal" class="photo-modal" onclick="closePhotoModal()">
        <span class="modal-close" onclick="closePhotoModal()">&times;</span>
        <img class="modal-image" id="modalImage" src="" alt="Full size photo">
    </div>

    <script>
        // Enhanced photo gallery functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Dropdown functionality
            const dropdown = document.querySelector('.resources-dropdown');
            const toggle = document.querySelector('.dropdown-toggle');
            
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('active');
            });
            
            document.addEventListener('click', function() {
                dropdown.classList.remove('active');
            });
            
            dropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });

            // Photo gallery functionality
            const facilityCards = document.querySelectorAll('.facility-card');
            
            facilityCards.forEach(card => {
                const mainImages = card.querySelectorAll('.main-image');
                const thumbnails = card.querySelectorAll('.thumbnail');
                const prevBtn = card.querySelector('.prev-btn');
                const nextBtn = card.querySelector('.next-btn');
                let currentIndex = 0;

                // Function to show image at specific index
                function showImage(index) {
                    // Hide all main images
                    mainImages.forEach(img => img.classList.remove('active'));
                    thumbnails.forEach(thumb => thumb.classList.remove('active'));
                    
                    // Show current image and thumbnail
                    if (mainImages[index]) {
                        mainImages[index].classList.add('active');
                    }
                    if (thumbnails[index]) {
                        thumbnails[index].classList.add('active');
                    }
                    
                    currentIndex = index;
                }

                // Thumbnail click handlers
                thumbnails.forEach((thumbnail, index) => {
                    thumbnail.addEventListener('click', () => {
                        showImage(index);
                    });
                });

                // Navigation arrow handlers
                if (prevBtn) {
                    prevBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        const newIndex = currentIndex > 0 ? currentIndex - 1 : mainImages.length - 1;
                        showImage(newIndex);
                    });
                }

                if (nextBtn) {
                    nextBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        const newIndex = currentIndex < mainImages.length - 1 ? currentIndex + 1 : 0;
                        showImage(newIndex);
                    });
                }
            });
        });

        // Photo modal functions
        function openPhotoModal(imageSrc) {
            const modal = document.getElementById('photoModal');
            const modalImage = document.getElementById('modalImage');
            modal.classList.add('active');
            modalImage.src = imageSrc;
            document.body.style.overflow = 'hidden';
        }

        function closePhotoModal() {
            const modal = document.getElementById('photoModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePhotoModal();
            }
        });
    </script>
</body>
</html>
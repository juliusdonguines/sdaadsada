<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$type = 'Aircondition';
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
");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();

if (!function_exists('renderStars')) {
    function renderStars($rating) {
        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= ($i <= round($rating)) ? '★' : '☆';
        }
        return "<span class='stars'>$stars</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Air Conditioned Rooms</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f8fffe 0%, #e8f5e8 100%);
            min-height: 100vh;
            padding-top: 80px;
            line-height: 1.6;
        }

        /* Navigation Styles */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            box-shadow: 0 4px 20px rgba(46, 125, 50, 0.3);
            z-index: 999;
            padding: 0 20px;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .nav-logo {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: 0.5px;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 10px;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            display: block;
            position: relative;
            overflow: hidden;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.2);
        }

        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .nav-link:hover::before {
            left: 100%;
        }

        /* Mobile Menu */
        .hamburger {
            display: none;
            flex-direction: column;
            cursor: pointer;
            padding: 5px;
        }

        .hamburger span {
            width: 25px;
            height: 3px;
            background: white;
            margin: 3px 0;
            transition: 0.3s;
            border-radius: 2px;
        }

        .hamburger.active span:nth-child(1) {
            transform: rotate(-45deg) translate(-5px, 6px);
        }

        .hamburger.active span:nth-child(2) {
            opacity: 0;
        }

        .hamburger.active span:nth-child(3) {
            transform: rotate(45deg) translate(-5px, -6px);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px 0;
        }

        .header h1 {
            font-size: 2.5rem;
            color: #2e7d32;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(46, 125, 50, 0.1);
        }

        .header p {
            color: #558b2f;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 30px;
            padding: 0 20px;
        }

        .room-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.1);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
        }

        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(46, 125, 50, 0.15);
            border-color: #81c784;
        }

        .room-card.unavailable {
            opacity: 0.7;
            filter: grayscale(30%);
        }

        .room-card.unavailable::before {
            content: "UNAVAILABLE";
            position: absolute;
            top: 20px;
            right: 20px;
            background: #f44336;
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
            letter-spacing: 0.5px;
        }

        .image-showcase {
            position: relative;
            background: #f5f5f5;
            border-radius: 15px 15px 0 0;
            overflow: hidden;
        }

        .image-gallery {
            display: grid;
            gap: 4px;
            padding: 8px;
        }

        .single-image {
            grid-template-columns: 1fr;
        }

        .two-images {
            grid-template-columns: 1fr 1fr;
        }

        .three-images {
            grid-template-columns: 2fr 1fr;
            grid-template-rows: 1fr 1fr;
        }

        .four-plus-images {
            grid-template-columns: 2fr 1fr 1fr;
            grid-template-rows: 1fr 1fr;
        }

        .gallery-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .gallery-image:hover {
            transform: scale(1.02);
            border-color: #4caf50;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .single-image .gallery-image {
            height: 220px;
        }

        .three-images .gallery-image:first-child,
        .four-plus-images .gallery-image:first-child {
            grid-row: span 2;
            height: 364px;
        }

        .image-counter {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .more-photos-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(46, 125, 50, 0.8);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 1.1rem;
            border-radius: 8px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-image.has-more:hover .more-photos-overlay {
            opacity: 1;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            position: relative;
            margin: auto;
            padding: 20px;
            width: 90%;
            max-width: 900px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .modal-image {
            max-width: 100%;
            max-height: 80vh;
            object-fit: contain;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .modal-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .nav-btn {
            background: #4caf50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .nav-btn:hover {
            background: #388e3c;
        }

        .nav-btn:disabled {
            background: #bdbdbd;
            cursor: not-allowed;
        }

        .close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1001;
        }

        .close:hover {
            color: #4caf50;
        }

        .image-info {
            text-align: center;
            color: white;
            margin-top: 10px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .card-content {
            padding: 25px;
        }

        .room-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 12px;
            text-align: center;
        }

        .room-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 12px 20px;
            background: #f1f8e9;
            border-radius: 12px;
            border-left: 4px solid #4caf50;
        }

        .detail-item {
            text-align: center;
        }

        .detail-label {
            font-size: 0.85rem;
            color: #558b2f;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #2e7d32;
            margin-top: 2px;
        }

        .price-value {
            font-size: 1.3rem;
            color: #1b5e20;
        }

        .rating-section {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: linear-gradient(45deg, #e8f5e9, #f1f8e9);
            border-radius: 12px;
        }

        .stars {
            color: #ffa726;
            font-size: 20px;
            margin-bottom: 5px;
            text-shadow: 0 1px 2px rgba(255, 167, 38, 0.3);
        }

        .rating-text {
            font-size: 0.9rem;
            color: #558b2f;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .btn-book {
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            color: white;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .btn-book:hover {
            background: linear-gradient(45deg, #388e3c, #4caf50);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .btn-reserve {
            background: linear-gradient(45deg, #2e7d32, #388e3c);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .btn-reserve:hover {
            background: linear-gradient(45deg, #1b5e20, #2e7d32);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.4);
        }

        .btn.disabled {
            background: #bdbdbd;
            color: #757575;
            cursor: not-allowed;
            box-shadow: none;
            pointer-events: none;
        }

        .no-images {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f5e9;
            color: #4caf50;
            font-size: 1.1rem;
            font-weight: 500;
            height: 220px;
        }

        .ac-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(45deg, #2196f3, #03a9f4);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 2px 10px rgba(33, 150, 243, 0.3);
        }

        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                left: -100%;
                top: 70px;
                flex-direction: column;
                background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
                width: 100%;
                text-align: center;
                transition: 0.3s;
                box-shadow: 0 10px 27px rgba(0, 0, 0, 0.05);
                padding: 20px 0;
                gap: 0;
            }

            .nav-menu.active {
                left: 0;
            }

            .nav-item {
                margin: 5px 0;
            }

            .nav-link {
                padding: 15px 20px;
                border-radius: 0;
                margin: 0 20px;
                border-radius: 10px;
            }

            .hamburger {
                display: flex;
            }

            body {
                padding-top: 90px;
            }

            .container {
                grid-template-columns: 1fr;
                padding: 0 10px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .room-details {
                flex-direction: column;
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .card-content {
                padding: 20px;
            }
            
            .btn {
                padding: 12px 16px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="home.php" class="nav-logo">🏡 Resort Booking</a>
            
            <ul class="nav-menu" id="nav-menu">
                <li class="nav-item">
                    <a href="cottage.php" class="nav-link">Cottages</a>
                </li>
                <li class="nav-item">
                    <a href="room.php" class="nav-link">Rooms</a>
                </li>
                <li class="nav-item">
                    <a href="table.php" class="nav-link">Tables</a>
                </li>
                <li class="nav-item">
                    <a href="familyroom.php" class="nav-link">Family Rooms</a>
                </li>
                <li class="nav-item">
                    <a href="aircondition.php" class="nav-link active">AC Rooms</a>
                </li>
            </ul>
            
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="header">
        <h1>Available Air Conditioned Rooms</h1>
        <p>Cool and comfortable rooms with premium air conditioning</p>
    </div>

    <div class="container">
        <?php while ($row = $result->fetch_assoc()): ?>
            <?php
                $images = array_filter(explode(",", $row['images']));
                $resourceId = $row['id'];
                $avgRating = $row['avg_rating'];
                $reviewCount = $row['review_count'];
                $available = $row['is_available'];
                $price = $row['price'];
            ?>
            <div class="room-card <?php echo !$available ? 'unavailable' : ''; ?>">
                <!-- AC Badge -->
                <div class="ac-badge">
                    ❄️ Air Conditioned
                </div>
                
                <div class="image-showcase">
                    <?php if (!empty($images)): ?>
                        <?php 
                            $imageCount = count($images);
                            $gridClass = '';
                            if ($imageCount == 1) $gridClass = 'single-image';
                            elseif ($imageCount == 2) $gridClass = 'two-images';
                            elseif ($imageCount == 3) $gridClass = 'three-images';
                            else $gridClass = 'four-plus-images';
                        ?>
                        <div class="image-gallery <?php echo $gridClass; ?>">
                            <?php 
                                $displayImages = array_slice($images, 0, ($imageCount >= 4 ? 5 : $imageCount));
                                foreach ($displayImages as $index => $img): 
                            ?>
                                <div style="position: relative;">
                                    <img src="uploads/<?php echo htmlspecialchars(trim($img)); ?>" 
                                         alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                         class="gallery-image <?php echo ($index == 4 && $imageCount > 5) ? 'has-more' : ''; ?>"
                                         onclick="openModal('modal-<?php echo $resourceId; ?>', <?php echo $index; ?>)">
                                    
                                    <?php if ($index == 4 && $imageCount > 5): ?>
                                        <div class="more-photos-overlay">
                                            <div>+<?php echo $imageCount - 5; ?> more</div>
                                            <div style="font-size: 0.9rem; margin-top: 4px;">photos</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if ($imageCount > 1): ?>
                            <div class="image-counter">
                                <?php echo $imageCount; ?> photo<?php echo $imageCount > 1 ? 's' : ''; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Modal for this room -->
                        <div id="modal-<?php echo $resourceId; ?>" class="modal">
                            <div class="modal-content">
                                <span class="close" onclick="closeModal('modal-<?php echo $resourceId; ?>')">&times;</span>
                                <div style="text-align: center;">
                                    <img id="modal-img-<?php echo $resourceId; ?>" class="modal-image" src="" alt="<?php echo htmlspecialchars($row['name']); ?>">
                                    <div class="image-info">
                                        <h3 style="margin: 10px 0;"><?php echo htmlspecialchars($row['name']); ?></h3>
                                        <div id="modal-counter-<?php echo $resourceId; ?>"></div>
                                    </div>
                                </div>
                                <div class="modal-nav">
                                    <button class="nav-btn" id="prev-btn-<?php echo $resourceId; ?>" onclick="changeModalImage('<?php echo $resourceId; ?>', -1)">← Previous</button>
                                    <button class="nav-btn" id="next-btn-<?php echo $resourceId; ?>" onclick="changeModalImage('<?php echo $resourceId; ?>', 1)">Next →</button>
                                </div>
                            </div>
                        </div>

                        <script>
                            // Store images for this room
                            window.acRoomImages = window.acRoomImages || {};
                            window.acRoomImages['<?php echo $resourceId; ?>'] = [
                                <?php foreach ($images as $img): ?>
                                'uploads/<?php echo htmlspecialchars(trim($img)); ?>',
                                <?php endforeach; ?>
                            ];
                        </script>

                    <?php else: ?>
                        <div class="no-images">
                            <p>📷 No images available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-content">
                    <h3 class="room-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                    
                    <div class="room-details">
                        <div class="detail-item">
                            <div class="detail-label">Max Pax</div>
                            <div class="detail-value"><?php echo (int)$row['pax']; ?> people</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Price</div>
                            <div class="detail-value price-value">₱<?php echo number_format($price, 2); ?></div>
                        </div>
                    </div>

                    <div class="rating-section">
                        <?php echo renderStars($avgRating); ?>
                        <div class="rating-text">
                            <?php echo number_format($avgRating, 1); ?>/5.0 • <?php echo $reviewCount; ?> review<?php echo $reviewCount !== 1 ? 's' : ''; ?>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <?php if ($available): ?>
                            <a href="book.php?resource_id=<?php echo $row['id']; ?>" class="btn btn-book">Book Now</a>
                            <a href="reserve.php?resource_id=<?php echo $row['id']; ?>" class="btn btn-reserve">Reserve</a>
                        <?php else: ?>
                            <button class="btn disabled">Book Now</button>
                            <button class="btn disabled">Reserve</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        // Mobile menu toggle
        const hamburger = document.getElementById('hamburger');
        const navMenu = document.getElementById('nav-menu');

        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-link').forEach(n => n.addEventListener('click', () => {
            hamburger.classList.remove('active');
            navMenu.classList.remove('active');
        }));

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInsideNav = navMenu.contains(event.target);
            const isClickOnHamburger = hamburger.contains(event.target);
            
            if (!isClickInsideNav && !isClickOnHamburger && navMenu.classList.contains('active')) {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });

        let currentImageIndex = {};

        function openModal(modalId, startIndex = 0) {
            const modal = document.getElementById(modalId);
            const resourceId = modalId.replace('modal-', '');
            currentImageIndex[resourceId] = startIndex;
            
            updateModalImage(resourceId);
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function changeModalImage(resourceId, direction) {
            const images = window.acRoomImages[resourceId];
            currentImageIndex[resourceId] += direction;
            
            if (currentImageIndex[resourceId] < 0) {
                currentImageIndex[resourceId] = images.length - 1;
            } else if (currentImageIndex[resourceId] >= images.length) {
                currentImageIndex[resourceId] = 0;
            }
            
            updateModalImage(resourceId);
        }

        function updateModalImage(resourceId) {
            const images = window.acRoomImages[resourceId];
            const currentIndex = currentImageIndex[resourceId];
            const modalImg = document.getElementById('modal-img-' + resourceId);
            const counter = document.getElementById('modal-counter-' + resourceId);
            const prevBtn = document.getElementById('prev-btn-' + resourceId);
            const nextBtn = document.getElementById('next-btn-' + resourceId);
            
            modalImg.src = images[currentIndex];
            counter.textContent = `${currentIndex + 1} of ${images.length}`;
            
            // Enable/disable navigation buttons
            prevBtn.disabled = false;
            nextBtn.disabled = false;
            
            if (images.length <= 1) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
            }
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            const openModal = document.querySelector('.modal[style*="block"]');
            if (!openModal) return;
            
            const modalId = openModal.id;
            const resourceId = modalId.replace('modal-', '');
            
            if (event.key === 'ArrowLeft') {
                changeModalImage(resourceId, -1);
            } else if (event.key === 'ArrowRight') {
                changeModalImage(resourceId, 1);
            } else if (event.key === 'Escape') {
                closeModal(modalId);
            }
        });

        // Add smooth scrolling and entrance animation
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.room-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
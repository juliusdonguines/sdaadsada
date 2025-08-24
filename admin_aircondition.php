<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all resources of type "Aircondition" including price
$type = 'Aircondition';
$stmt = $conn->prepare("SELECT id, name, pax, images, price FROM resources WHERE type = ?");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Air Conditioning Room Listings - Resort Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f8fffe 0%, #e8f5f3 100%);
            min-height: 100vh;
        }

        /* Navigation Bar */
        .navbar {
            background: linear-gradient(135deg, #2d5a27 0%, #4a7c59 100%);
            padding: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            color: white;
            font-size: 24px;
            font-weight: bold;
            padding: 20px 0;
            margin-left: 20px;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            margin: 0;
        }

        .nav-item {
            margin: 0 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            padding: 20px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255,255,255,0.2);
            border-bottom: 3px solid #90c695;
        }

        /* Mobile Navigation */
        .nav-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                top: 80px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 80px);
                background: linear-gradient(135deg, #2d5a27 0%, #4a7c59 100%);
                flex-direction: column;
                justify-content: flex-start;
                align-items: center;
                transition: left 0.3s ease;
                padding-top: 20px;
            }

            .nav-menu.active {
                left: 0;
            }

            .nav-item {
                margin: 10px 0;
                width: 90%;
            }

            .nav-link {
                width: 100%;
                justify-content: center;
                padding: 15px;
            }

            .nav-toggle {
                display: block;
            }
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .page-title {
            font-size: 42px;
            font-weight: 700;
            color: #2d5a27;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .page-subtitle {
            font-size: 18px;
            color: #5a8a5a;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Room Cards Grid */
        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .room-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: all 0.4s ease;
            position: relative;
        }

        .room-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(45, 90, 39, 0.2);
        }

        .room-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #4a7c59, #90c695);
        }

        .room-images {
            position: relative;
            height: 280px;
            overflow: hidden;
            display: flex;
            gap: 2px;
            background: #f8f9fa;
        }

        .room-image {
            flex: 1;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
            border-radius: 0;
        }

        .room-image:first-child {
            border-top-left-radius: 20px;
        }

        .room-image:last-child {
            border-top-right-radius: 20px;
        }

        .room-image.single-image {
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
        }

        .room-card:hover .room-image {
            transform: scale(1.05);
        }

        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.3) 100%);
        }

        .capacity-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(45, 90, 39, 0.9);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            backdrop-filter: blur(10px);
        }

        .price-badge {
            position: absolute;
            top: 60px;
            right: 15px;
            background: rgba(45, 90, 39, 0.9);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            backdrop-filter: blur(10px);
        }

        .room-content {
            padding: 30px;
        }

        .room-name {
            font-size: 24px;
            font-weight: 700;
            color: #2d5a27;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .room-price {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #5a8a5a;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .price-icon {
            color: #4a7c59;
        }

        .room-details {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #5a8a5a;
            font-size: 16px;
        }

        .detail-icon {
            color: #4a7c59;
        }

        .edit-button {
            width: 100%;
            background: linear-gradient(135deg, #4a7c59 0%, #90c695 100%);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .edit-button:hover {
            background: linear-gradient(135deg, #2d5a27 0%, #4a7c59 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 90, 39, 0.3);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .empty-icon {
            font-size: 80px;
            color: #90c695;
            margin-bottom: 20px;
        }

        .empty-title {
            font-size: 24px;
            color: #2d5a27;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .empty-message {
            color: #5a8a5a;
            font-size: 16px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }

            .page-title {
                font-size: 32px;
            }

            .rooms-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .room-content {
                padding: 20px;
            }

            .room-name {
                font-size: 20px;
            }

            .room-price {
                font-size: 16px;
            }

            .room-details {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }

        /* Edit Mode Styles */
        .room-card.edit-mode {
            border: 2px solid #4a7c59;
            background: #f8fff8;
        }

        .room-card.edit-mode::before {
            background: linear-gradient(90deg, #4a7c59, #2d5a27);
            height: 6px;
        }

        .edit-form {
            display: none;
        }

        .edit-form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d5a27;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: #4a7c59;
            box-shadow: 0 0 0 3px rgba(74, 124, 89, 0.1);
        }

        .image-upload-container {
            border: 2px dashed #90c695;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background: #f8fff8;
            transition: all 0.3s ease;
        }

        .image-upload-container:hover {
            border-color: #4a7c59;
            background: #f0f8f0;
        }

        .file-input {
            display: none;
        }

        .upload-label {
            cursor: pointer;
            color: #4a7c59;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: 2px solid #4a7c59;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .upload-label:hover {
            background: #4a7c59;
            color: white;
        }

        .current-images {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .image-preview {
            position: relative;
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid #e0e0e0;
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-remove {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .image-remove:hover {
            background: #c82333;
            transform: scale(1.1);
        }

        .edit-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .save-button {
            flex: 1;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .save-button:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e64 100%);
            transform: translateY(-2px);
        }

        .cancel-button {
            flex: 1;
            background: linear-gradient(135deg, #6c757d 0%, #adb5bd 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .cancel-button:hover {
            background: linear-gradient(135deg, #5a6268 0%, #868e96 100%);
            transform: translateY(-2px);
        }

        .room-content.view-mode {
            display: block;
        }

        .room-content.edit-mode .view-mode {
            display: none;
        }
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style> 
</head> 
<body>  
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-leaf"></i> Bato Spring Laguna
            </div>
            <button class="nav-toggle" onclick="toggleNav()">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-menu" id="navMenu">
                <li class="nav-item">
                    <a href="admin_cottage.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        <span>Cottages</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_table.php" class="nav-link">
                        <i class="fas fa-utensils"></i>
                        <span>Tables</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_aircondition.php" class="nav-link active">
                        <i class="fas fa-snowflake"></i>
                        <span>AC Rooms</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_familyroom.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Family Rooms</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_rooms.php" class="nav-link">
                        <i class="fas fa-bed"></i>
                        <span>Rooms</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-snowflake"></i>
                Air Conditioning Room Listings
            </h1>
            <p class="page-subtitle">
                Experience ultimate comfort in our premium air-conditioned rooms, designed to provide 
                the perfect climate-controlled environment for your relaxation and comfort.
            </p>
        </div>

        <div class="rooms-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="room-card">
                        <div class="room-images">
                            <?php
                            $images = array_filter(explode(',', $row['images']));
                            if (!empty($images)):
                                foreach($images as $index => $image):
                                    $image = trim($image);
                                    if (!empty($image)):
                                        $singleClass = count($images) === 1 ? 'single-image' : '';
                            ?>
                                        <img src="uploads/<?php echo htmlspecialchars($image); ?>" 
                                             alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                             class="room-image <?php echo $singleClass; ?>">
                            <?php 
                                    endif;
                                endforeach;
                            else: ?>
                                <div style="height: 280px; background: linear-gradient(135deg, #f0f8f0 0%, #e8f5f3 100%); display: flex; align-items: center; justify-content: center; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                                    <i class="fas fa-image" style="font-size: 60px; color: #90c695;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (isset($row['price']) && $row['price'] > 0): ?>
                            <div class="price-badge">
                                <i class="fas fa-tag"></i>
                                ₱<?php echo number_format((float)$row['price'], 2); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="capacity-badge">
                                <i class="fas fa-user"></i>
                                <?php echo (int)$row['pax']; ?> Pax
                            </div>
                        </div>
                        
                        <div class="room-content" id="content-<?php echo $row['id']; ?>">
                            <!-- View Mode -->
                            <div class="view-mode">
                                <h2 class="room-name" id="name-<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></h2>
                                
                                <?php if (isset($row['price']) && $row['price'] > 0): ?>
                                <div class="room-price" id="price-display-<?php echo $row['id']; ?>">
                                    <i class="fas fa-tag price-icon"></i>
                                    <span>₱<?php echo number_format((float)$row['price'], 2); ?> / night</span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="room-details">
                                    <div class="detail-item">
                                        <i class="fas fa-users detail-icon"></i>
                                        <span>Capacity: <span id="pax-<?php echo $row['id']; ?>"><?php echo (int)$row['pax']; ?></span> Guests</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-snowflake detail-icon"></i>
                                        <span>Air Conditioned</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-images detail-icon"></i>
                                        <span id="image-count-<?php echo $row['id']; ?>"><?php echo count($images); ?> Photo<?php echo count($images) !== 1 ? 's' : ''; ?></span>
                                    </div>
                                </div>
                                
                                <button class="edit-button" onclick="toggleEdit(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                    Edit AC Room
                                </button>
                            </div>

                            <!-- Edit Mode -->
                            <div class="edit-form" id="edit-form-<?php echo $row['id']; ?>">
                                <form onsubmit="saveRoom(event, <?php echo $row['id']; ?>)">
                                    <div class="form-group">
                                        <label class="form-label">AC Room Name</label>
                                        <input type="text" class="form-input" id="edit-name-<?php echo $row['id']; ?>" 
                                               value="<?php echo htmlspecialchars($row['name']); ?>" required>
                                    </div>

                                    <?php if (isset($row['price'])): ?>
                                    <div class="form-group">
                                        <label class="form-label">Price per Night (₱)</label>
                                        <input type="number" class="form-input" id="edit-price-<?php echo $row['id']; ?>" 
                                               value="<?php echo (float)$row['price']; ?>" step="0.01" min="0" required>
                                    </div>
                                    <?php endif; ?>

                                    <div class="form-group">
                                        <label class="form-label">Capacity (Pax)</label>
                                        <input type="number" class="form-input" id="edit-pax-<?php echo $row['id']; ?>" 
                                               value="<?php echo (int)$row['pax']; ?>" min="1" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">AC Room Images</label>
                                        <div class="image-upload-container">
                                            <input type="file" class="file-input" id="file-<?php echo $row['id']; ?>" 
                                                   multiple accept="image/*" onchange="handleImageUpload(<?php echo $row['id']; ?>, this)">
                                            <label for="file-<?php echo $row['id']; ?>" class="upload-label">
                                                <i class="fas fa-upload"></i>
                                                Choose Images
                                            </label>
                                            <p style="margin-top: 10px; color: #666; font-size: 14px;">
                                                Select multiple images (JPG, PNG, GIF)
                                            </p>
                                        </div>
                                        
                                        <div class="current-images" id="current-images-<?php echo $row['id']; ?>">
                                            <?php foreach($images as $index => $image): 
                                                $image = trim($image);
                                                if (!empty($image)):
                                            ?>
                                                <div class="image-preview" data-image="<?php echo htmlspecialchars($image); ?>">
                                                    <img src="uploads/<?php echo htmlspecialchars($image); ?>" alt="Room image">
                                                    <button type="button" class="image-remove" onclick="removeImage(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($image); ?>')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            <?php endif; endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="edit-actions">
                                        <button type="submit" class="save-button">
                                            <i class="fas fa-save"></i>
                                            Save Changes
                                        </button>
                                        <button type="button" class="cancel-button" onclick="cancelEdit(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-times"></i>
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-snowflake"></i>
                    </div>
                    <h3 class="empty-title">No Air Conditioning Rooms Available</h3>
                    <p class="empty-message">
                        There are currently no air conditioning rooms listed. Please check back later or contact the administrator.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Toggle mobile navigation
        function toggleNav() {
            const navMenu = document.getElementById('navMenu');
            navMenu.classList.toggle('active');
        }

        // Close mobile nav when clicking outside
        document.addEventListener('click', function(event) {
            const navMenu = document.getElementById('navMenu');
            const navToggle = document.querySelector('.nav-toggle');
            
            if (!navMenu.contains(event.target) && !navToggle.contains(event.target)) {
                navMenu.classList.remove('active');
            }
        });

        // Toggle between view and edit mode
        function toggleEdit(roomId) {
            const card = document.querySelector(`#content-${roomId}`).closest('.room-card');
            const viewMode = document.querySelector(`#content-${roomId} .view-mode`);
            const editForm = document.getElementById(`edit-form-${roomId}`);
            
            card.classList.add('edit-mode');
            viewMode.style.display = 'none';
            editForm.classList.add('active');
        }

        // Cancel edit mode
        function cancelEdit(roomId) {
            const card = document.querySelector(`#content-${roomId}`).closest('.room-card');
            const viewMode = document.querySelector(`#content-${roomId} .view-mode`);
            const editForm = document.getElementById(`edit-form-${roomId}`);
            
            card.classList.remove('edit-mode');
            viewMode.style.display = 'block';
            editForm.classList.remove('active');
            
            // Reset form values
            const originalName = document.getElementById(`name-${roomId}`).textContent;
            const originalPax = document.getElementById(`pax-${roomId}`).textContent;
            
            document.getElementById(`edit-name-${roomId}`).value = originalName;
            document.getElementById(`edit-pax-${roomId}`).value = originalPax;
            
            // Reset price if exists
            const priceElement = document.getElementById(`edit-price-${roomId}`);
            if (priceElement) {
                const originalPrice = document.getElementById(`price-display-${roomId}`).textContent.replace(/[₱,\/\s\w]/g, '');
                priceElement.value = originalPrice;
            }
        }

        // Save room changes
        async function saveRoom(event, roomId) {
            event.preventDefault();
            
            const submitBtn = event.target.querySelector('.save-button');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Saving...';
            submitBtn.disabled = true;
            
            const formData = new FormData();
            formData.append('id', roomId);
            formData.append('name', document.getElementById(`edit-name-${roomId}`).value);
            formData.append('pax', document.getElementById(`edit-pax-${roomId}`).value);
            
            // Add price if exists
            const priceElement = document.getElementById(`edit-price-${roomId}`);
            if (priceElement) {
                formData.append('price', priceElement.value);
            }
            
            // Add existing images that weren't removed
            const currentImages = document.querySelectorAll(`#current-images-${roomId} .image-preview`);
            const existingImages = [];
            currentImages.forEach(preview => {
                existingImages.push(preview.dataset.image);
            });
            formData.append('existing_images', existingImages.join(','));
            
            // Add new images
            const fileInput = document.getElementById(`file-${roomId}`);
            if (fileInput.files.length > 0) {
                for (let i = 0; i < fileInput.files.length; i++) {
                    formData.append('new_images[]', fileInput.files[i]);
                }
            }
            
            try {
                // You would send this to your PHP script to handle the update
                // For now, we'll simulate the save and update the display
                
                // Simulate API call
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                // Update the display with new values
                const newName = document.getElementById(`edit-name-${roomId}`).value;
                const newPax = document.getElementById(`edit-pax-${roomId}`).value;
                const imageCount = document.querySelectorAll(`#current-images-${roomId} .image-preview`).length;
                
                document.getElementById(`name-${roomId}`).textContent = newName;
                document.getElementById(`pax-${roomId}`).textContent = newPax;
                document.getElementById(`image-count-${roomId}`).textContent = `${imageCount} Photo${imageCount !== 1 ? 's' : ''}`;
                
                // Update price if exists
                const priceElement = document.getElementById(`edit-price-${roomId}`);
                const priceDisplay = document.getElementById(`price-display-${roomId}`);
                if (priceElement && priceDisplay) {
                    const newPrice = parseFloat(priceElement.value);
                    priceDisplay.innerHTML = `<i class="fas fa-tag price-icon"></i><span>₱${newPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} / night</span>`;
                    
                    // Update price badge
                    const priceBadge = document.querySelector(`#content-${roomId}`).closest('.room-card').querySelector('.price-badge');
                    if (priceBadge) {
                        priceBadge.innerHTML = `<i class="fas fa-tag"></i> ₱${newPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                    }
                }
                
                // Update capacity badge
                const capacityBadge = document.querySelector(`#content-${roomId}`).closest('.room-card').querySelector('.capacity-badge');
                capacityBadge.innerHTML = `<i class="fas fa-user"></i> ${newPax} Pax`;
                
                // Exit edit mode
                cancelEdit(roomId);
                
                // Show success message
                showMessage('AC Room updated successfully!', 'success');
                
            } catch (error) {
                console.error('Error saving AC room:', error);
                showMessage('Error updating AC room. Please try again.', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        }

        // Handle image upload preview
        function handleImageUpload(roomId, input) {
            const container = document.getElementById(`current-images-${roomId}`);
            
            Array.from(input.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.createElement('div');
                    preview.className = 'image-preview';
                    preview.dataset.image = `new_${Date.now()}_${index}`;
                    
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="New image">
                        <button type="button" class="image-remove" onclick="removeNewImage(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    
                    container.appendChild(preview);
                };
                reader.readAsDataURL(file);
            });
        }

        // Remove existing image
        function removeImage(roomId, imageName) {
            const preview = document.querySelector(`#current-images-${roomId} .image-preview[data-image="${imageName}"]`);
            if (preview) {
                preview.remove();
            }
        }

        // Remove new image preview
        function removeNewImage(button) {
            button.closest('.image-preview').remove();
        }

        // Show message function
        function showMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 25px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 10000;
                animation: slideIn 0.3s ease;
                ${type === 'success' ? 'background: #28a745;' : 'background: #dc3545;'}
            `;
            messageDiv.textContent = message;
            
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => messageDiv.remove(), 300);
            }, 3000);
        }

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);

        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Add fade-in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all room cards
        document.querySelectorAll('.room-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    </script>
</body> 
</html>
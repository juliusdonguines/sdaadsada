<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {     
    header("Location: login.php");     
    exit(); 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Bato Spring</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.85), rgba(27, 94, 32, 0.9)), 
                        url('waterfall.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 20%, rgba(76, 175, 80, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(129, 199, 132, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }

        .topbar {
            background: linear-gradient(135deg, #1b5e20, #2e7d32, #388e3c);
            color: white;
            padding: 18px 40px;
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            letter-spacing: 1px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
            z-index: 10;
        }

        .topbar::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }

        .topbar span {
            font-weight: 400;
            opacity: 0.95;
        }

        .container {
            position: relative;
            z-index: 5;
            padding: 60px 20px;
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .about-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 50px 40px;
            border-radius: 25px;
            max-width: 900px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15), 
                        0 0 0 1px rgba(255,255,255,0.1);
            position: relative;
            overflow: hidden;
        }

        .about-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #4caf50, transparent);
        }

        .about-box h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 40px;
            letter-spacing: 3px;
            color: #1b5e20;
            position: relative;
        }

        .about-box h1::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, #4caf50, #81c784);
            border-radius: 2px;
        }

        .about-content {
            text-align: left;
            margin-bottom: 40px;
        }

        .about-intro {
            background: linear-gradient(145deg, rgba(76, 175, 80, 0.05), rgba(129, 199, 132, 0.03));
            border: 1px solid rgba(76, 175, 80, 0.1);
            border-radius: 18px;
            padding: 35px 30px;
            margin-bottom: 30px;
            position: relative;
        }

        .about-intro::before {
            content: '🌿';
            position: absolute;
            top: 20px;
            right: 25px;
            font-size: 24px;
            opacity: 0.6;
        }

        .about-content p {
            font-size: 18px;
            color: #2c5530;
            line-height: 1.8;
            margin-bottom: 20px;
            text-align: justify;
            font-weight: 400;
        }

        .about-content p:last-of-type {
            margin-bottom: 0;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .feature-item {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            border: 2px solid rgba(76, 175, 80, 0.1);
            border-radius: 15px;
            padding: 25px 20px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.02), rgba(129, 199, 132, 0.02));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .feature-item:hover::before {
            opacity: 1;
        }

        .feature-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.15);
            border-color: rgba(76, 175, 80, 0.3);
        }

        .feature-icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }

        .feature-title {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 5px;
        }

        .feature-desc {
            font-size: 14px;
            color: #2c5530;
            opacity: 0.8;
        }

        .cta-section {
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.08), rgba(76, 175, 80, 0.05));
            border: 1px solid rgba(76, 175, 80, 0.2);
            border-radius: 18px;
            padding: 30px;
            margin: 30px 0;
            text-align: center;
        }

        .cta-text {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 600;
            color: #1b5e20;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }

        .cta-subtext {
            font-size: 16px;
            color: #2c5530;
            opacity: 0.9;
            font-style: italic;
        }

        .back-button-container {
            text-align: center;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #2e7d32, #388e3c);
            color: white;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .back-button:hover {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.3);
        }

        .back-button:active {
            transform: translateY(0);
        }

        .back-button svg {
            transition: transform 0.2s ease;
        }

        .back-button:hover svg {
            transform: translateX(-2px);
        }

        @media (max-width: 768px) {
            .topbar {
                padding: 15px 20px;
                font-size: 24px;
            }

            .container {
                padding: 40px 15px;
            }

            .about-box {
                padding: 35px 25px;
                margin: 0 10px;
            }

            .about-box h1 {
                font-size: 28px;
                letter-spacing: 2px;
            }

            .about-intro {
                padding: 25px 20px;
            }

            .about-content p {
                font-size: 16px;
                text-align: left;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .feature-item {
                padding: 20px 15px;
            }

            .cta-text {
                font-size: 24px;
            }

            .cta-subtext {
                font-size: 15px;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                font-size: 22px;
                padding: 12px 15px;
            }

            .about-box h1 {
                font-size: 24px;
            }

            .about-content p {
                font-size: 15px;
            }

            .cta-text {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        BATO<span>SPRING</span>
    </div>

    <div class="container">
        <div class="about-box">
            <h1>About Us</h1>
            
            <div class="about-content">
                <div class="about-intro">
                    <p>
                        <strong>Bato Spring</strong> is a nature-themed resort nestled in the heart of San Pablo City, Laguna, offering visitors a refreshing escape from the hustle and bustle of city life. Our resort is renowned for its naturally cool spring water and lush surrounding greenery that creates a perfect sanctuary for relaxation and recreation.
                    </p>
                </div>

                <p>
                    Set against the backdrop of Laguna's stunning natural landscape, Bato Spring features a comprehensive range of amenities designed to cater to every type of visitor. Whether you're planning a quick day trip with family or an extended overnight stay with friends, our facilities provide the perfect setting for creating memorable experiences.
                </p>

                <div class="features-grid">
                    <div class="feature-item">
                        <span class="feature-icon">🏡</span>
                        <div class="feature-title">Comfortable Cottages</div>
                        <div class="feature-desc">Cozy accommodations for overnight guests</div>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🏊‍♀️</span>
                        <div class="feature-title">Natural Pools</div>
                        <div class="feature-desc">Crystal-clear spring water pools</div>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">💧</span>
                        <div class="feature-title">Fresh Waterfalls</div>
                        <div class="feature-desc">Naturally flowing cold water features</div>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✨</span>
                        <div class="feature-title">Clean Facilities</div>
                        <div class="feature-desc">Well-maintained amenities and restrooms</div>
                    </div>
                </div>

                <p>
                    What sets Bato Spring apart is our commitment to maintaining pristine facilities while preserving the natural beauty that makes our location so special. Guests consistently praise our clean bathrooms, well-maintained grounds, and the unique opportunity to swim in naturally flowing, refreshingly cold spring water that maintains its temperature year-round.
                </p>
            </div>

            <div class="cta-section">
                <div class="cta-text">Let's Chill at Bato Spring!</div>
                <div class="cta-subtext">Where nature meets comfort and memories are made</div>
            </div>
            
            <div class="back-button-container">
                <a href="home.php" class="back-button">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 12H4M4 12L10 18M4 12L10 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Back to Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>
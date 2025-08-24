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
    <title>Rates - Bato Spring</title>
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

        .center-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 50px 40px;
            border-radius: 25px;
            max-width: 650px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15), 
                        0 0 0 1px rgba(255,255,255,0.1);
            position: relative;
            overflow: hidden;
        }

        .center-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #4caf50, transparent);
        }

        .center-box h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 40px;
            letter-spacing: 3px;
            color: #1b5e20;
            position: relative;
        }

        .center-box h1::after {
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

        .fee-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .fee-card {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            border: 2px solid rgba(76, 175, 80, 0.1);
            border-radius: 18px;
            padding: 35px 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .fee-card::before {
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

        .fee-card:hover::before {
            opacity: 1;
        }

        .fee-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.15);
            border-color: rgba(76, 175, 80, 0.3);
        }

        .fee-title {
            font-family: 'Inter', sans-serif;
            font-size: 22px;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 15px;
            letter-spacing: 0.5px;
        }

        .fee-price {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            font-weight: 700;
            color: #1b5e20;
            margin: 8px 0;
            position: relative;
        }

        .fee-price::before {
            content: '₱';
            font-size: 28px;
            vertical-align: top;
            margin-right: 2px;
        }

        .fee-note {
            background: rgba(46, 125, 50, 0.05);
            border-left: 4px solid #4caf50;
            padding: 20px 25px;
            border-radius: 8px;
            font-size: 16px;
            line-height: 1.6;
            color: #2c5530;
            text-align: left;
            margin-top: 10px;
        }

        .fee-note strong {
            color: #1b5e20;
            font-weight: 600;
        }

        .back-button-container {
            margin-top: 35px;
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

            .center-box {
                padding: 35px 25px;
                margin: 0 10px;
            }

            .center-box h1 {
                font-size: 28px;
                letter-spacing: 2px;
            }

            .fee-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .fee-card {
                padding: 30px 20px;
            }

            .fee-title {
                font-size: 20px;
            }

            .fee-price {
                font-size: 36px;
            }

            .fee-note {
                padding: 18px 20px;
                font-size: 15px;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                font-size: 22px;
                padding: 12px 15px;
            }

            .center-box h1 {
                font-size: 24px;
            }

            .fee-price {
                font-size: 32px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        BATO<span>SPRING</span>
    </div>

    <div class="container">
        <div class="center-box">
            <h1>ENTRANCE FEE</h1>
            <div class="fee-section">
                <div class="fee-card">
                    <div class="fee-title">Day Tour</div>
                    <div class="fee-price">200</div>
                </div>
                <div class="fee-card">
                    <div class="fee-title">Overnight</div>
                    <div class="fee-price">300</div>
                </div>
            </div>
            <div class="fee-note">
                <strong>Individual entry per person</strong> for adults and children over three years old. 
                Payment can be made at the entrance or through our online booking system.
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
<style>
        body { 
            margin: 0; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px; 
            background: linear-gradient(180deg, #2e7d32 0%, #1b5e20 100%); 
            height: 100vh;
            position: fixed; 
            top: 0; 
            left: 0; 
            padding-top: 30px; 
            color: white;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
        }
        
        .sidebar h2 { 
            text-align: center; 
            margin-bottom: 30px; 
            font-weight: 300;
            font-size: 24px;
        }
        
        .sidebar a, .dropdown-btn {
            display: block; 
            color: white; 
            padding: 15px 25px;
            text-decoration: none; 
            border: none; 
            background: none;
            text-align: left; 
            cursor: pointer; 
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .sidebar a:hover, .dropdown-btn:hover { 
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        
        .dropdown-container { 
            display: none; 
            background: rgba(0,0,0,0.2); 
            padding-left: 40px; 
        }

        .main-content { 
            margin-left: 270px; 
            padding: 40px; 
        }
        
        .logout-btn {
            display: inline-block; 
            padding: 12px 24px; 
            background: linear-gradient(45deg, #c62828, #e53935);
            color: white; 
            text-decoration: none; 
            border-radius: 25px; 
            margin: 20px;
            transition: all 0.3s ease;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-left: 5px solid #4caf50;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            transition: width 0.3s ease;
        }

        table {
            width: 100%; 
            border-collapse: collapse; 
            background: white;
            border-radius: 15px; 
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        th, td {
            padding: 15px; 
            text-align: center; 
            border-bottom: 1px solid #f0f0f0;
        }
        
        th { 
            background: linear-gradient(45deg, #2e7d32, #388e3c); 
            color: white; 
            font-weight: 500;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        tr:hover {
            background-color: #f8f9fa;
        }
        
        img {
            width: 50px; 
            height: 40px; 
            object-fit: cover;
            border-radius: 8px; 
            margin-right: 5px;
        }
        
        .toggle-btn {
            padding: 8px 16px; 
            color: white; 
            border: none;
            border-radius: 20px; 
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .available { 
            background: linear-gradient(45deg, #e53935, #f44336);
        }
        
        .unavailable { 
            background: linear-gradient(45deg, #4caf50, #66bb6a);
        }

        .section-title {
            color: #2e7d32;
            margin-bottom: 20px;
            font-weight: 300;
            font-size: 28px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Resource</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }

        .container {
            max-width: 700px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.15);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input[type="text"], select, input[type="number"], input[type="file"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        input[type="submit"] {
            background-color: #2e7d32;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        input[type="submit"]:hover {
            background-color: #388e3c;
        }

        small {
            display: block;
            margin-top: -10px;
            margin-bottom: 20px;
            color: #555;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Create New Resource</h2>
    <form action="create_process.php" method="POST" enctype="multipart/form-data">

        <label for="type">Select Resource Type</label>
        <select name="type" id="type" required>
            <option value="">-- Select --</option>
            <option value="Room">Room</option>
            <option value="Cottage">Cottage</option>
            <option value="Table">Table</option>
            <option value="Family Room">Family Room</option>
            <option value="Aircondition">Aircondition</option>
        </select>

        <label for="name">What is it called? (e.g., Cottage A, Room 101)</label>
        <input type="text" name="name" id="name" placeholder="Enter name/title" required>

        <label for="pax">How many pax?</label>
        <input type="number" name="pax" id="pax" placeholder="Enter number of people" min="1" required>

        <label for="price">Set Price (₱)</label>
        <input type="number" name="price" id="price" placeholder="Enter price in PHP" min="0" step="0.01" required>

        <label for="images">Upload up to 5 Images</label>
        <input type="file" name="images[]" id="images" accept="image/*" multiple>
        <small>You can upload 1 to 5 images. Only image files are allowed. Not all are required.</small>

        <input type="submit" value="Create Resource">
    </form>
</div>

</body>
</html>

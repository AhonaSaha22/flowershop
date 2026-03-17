<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'connect.php';

$message = '';
$messageType = '';

if(isset($_POST['submit']))
{
    // Sanitize and validate inputs
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    
    // Validation
    if(empty($name) || empty($email) || empty($password) || empty($phone))
    {
        $message = "All fields are required";
        $messageType = "error";
    }
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL))
    {
        $message = "Invalid email format";
        $messageType = "error";
    }
    elseif(strlen($password) < 6)
    {
        $message = "Password must be at least 6 characters";
        $messageType = "error";
    }
    else
    {
        // Check if email already exists
        $checkEmail = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $checkEmail);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if(mysqli_num_rows($result) > 0)
        {
            $message = "Email already exists";
            $messageType = "error";
        }
        else
        {
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Use prepared statement to prevent SQL injection
            $sql = "INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            
            if($stmt)
            {
                mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashedPassword, $phone);
                
                if(mysqli_stmt_execute($stmt))
                {
                    $message = "User Created Successfully";
                    $messageType = "success";
                }
                else
                {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                    $messageType = "error";
                }
                mysqli_stmt_close($stmt);
            }
            else
            {
                $message = "Error preparing statement: " . mysqli_error($conn);
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User - Flower Shop</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
        }
        .form-container {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 5px;
        }
        input[type="text"], input[type="email"], input[type="submit"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
        }
        .success {
            color: green;
            padding: 10px;
            margin-bottom: 20px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
        }
        .error {
            color: red;
            padding: 10px;
            margin-bottom: 20px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Create User</h2>
        
        <?php if($message != ''): ?>
            <div class="<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required><br>
            
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required><br>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required><br>
            
            <label for="phone">Phone:</label>
            <input type="text" id="phone" name="phone" required><br>
            
            <input type="submit" name="submit" value="Create User">
        </form>
    </div>
</body>
</html>
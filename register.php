
<?php
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $email = strtolower($email);
    $password = $_POST["password"];

    if (empty($name) || empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "This email is already registered.";
        } else {

            $hashedpassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $name, $email, $hashedpassword);

            if ($stmt->execute()) {
                $message = "Registration successful! You can now login.";
            } else {
                $message = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CivicFix - Register</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            
            background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .register-box {
            background: white;
            padding: 35px;
            width: 350px;
            max-width: 85%;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        h2 {
            text-align: center;
            color: #142b49;
        }

        p {
            text-align: center;
            color: #666;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #176bff;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #1254cc;
        }

        .message {
            text-align: center;
            color: #176bff;
            margin: 12px 0;
        }
    </style>
</head>

<body>

    <div class="register-box">

        <h2>Join CivicFix 💙</h2>
        <p>Create your citizen account</p>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

        <form method="POST" action="">

            <input type="text"
                   name="name"
                   placeholder="Full Name"
                   maxlength="100"
                   required>

            <input type="email"
                   name="email"
                   placeholder="Email Address"
                   maxlength="150"
                   required>

<div style="position: relative;">
    <input type="password"
           id="password"
           name="password"
           placeholder="Create Password"
           minlength="8"
           required>

    <span onclick="togglePassword()"
          style="position:absolute; right:12px; top:22px; cursor:pointer;">
        👁️
    </span>
</div>
            <button type="submit">Create Account</button>

        </form>

    </div>
<script>
function togglePassword() {
    const password = document.getElementById("password");

    if (password.type === "password") {
        password.type = "text";
    } else {
        password.type = "password";
    }
}
</script>
</body>
</html>

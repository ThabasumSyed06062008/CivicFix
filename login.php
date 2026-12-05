
<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $email = strtolower($email);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, name, password, role FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["userid"] = $user["id"];
            $_SESSION["username"] = $user["name"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: admin.php");
            } elseif ($user["role"] === "contractor") {
                header("Location: contractor.php");
            } else {
                header("Location: citizen.php");
            }

            exit;

        } else {
            $message = "Password verification failed.";
        }

    } else {
        $message = "Email not found.";
    }

    $stmt->close();
}
    

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CivicFix - Login</title>

<style>
body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
    display: flex;
    justify-content: center;
    align-items: center;
}
.login-box {
    background: white;
    padding: 35px;
    width: 350px;
    max-width: 85%;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
}
h2, p { text-align: center; }
h2 { color: #263b65; }
p { color: #666; }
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
    background: #536dfe;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 16px;
}
.message {
    color: #d33;
    text-align: center;
}
a {
    color: #536dfe;
    text-decoration: none;
}
</style>
</head>

<body>
<div class="login-box">
    <h2>Welcome Back 💙</h2>
    <p>Login to your CivicFix account</p>

    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>

    <form method="POST">
        <input type="email" name="email"
               placeholder="Email Address" required>

        <div style="position: relative;">
    <input type="password" id="password"
           name="password"
           placeholder="Password"
           required
           style="padding-right: 45px;">

    <span onclick="togglePassword()"
          style="position:absolute; right:12px; top:22px; cursor:pointer;">
        👁️
    </span>
</div>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account?
       <a href="register.php">Register here</a>
    </p>
</div>
<script>
function togglePassword() {
    const password = document.getElementById("password");

    password.type =
        password.type === "password" ? "text" : "password";
}
</script>
</body>
</html>


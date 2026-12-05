
<?php
session_start();

if (!isset($_SESSION["userid"]) || $_SESSION["role"] !== "citizen") {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CivicFix - Citizen Dashboard</title>

<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f4ff;
}
header {
    background: #536dfe;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
header a {
    color: white;
    text-decoration: none;
    background: #3549c9;
    padding: 10px 16px;
    border-radius: 7px;
}
main {
    padding: 35px 6%;
}
.welcome {
    background: linear-gradient(120deg, #536dfe, #8c65df);
    color: white;
    padding: 30px;
    border-radius: 15px;
}
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 25px;
}
.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px #00000010;
}
.card a {
    display: inline-block;
    background: #536dfe;
    color: white;
    padding: 11px 17px;
    border-radius: 7px;
    text-decoration: none;
}
</style>
</head>

<body>

<header>
    <h2>CivicFix 💙</h2>
    <a href="logout.php">Logout</a>
</header>

<main>
    <section class="welcome">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h1>
        <p>Let's work together to make our city better.</p>
    </section>

    <div class="cards">

        <div class="card">
            <h2>📝 Submit Complaint</h2>
            <p>Report roads, water, sanitation and other civic issues.</p>
            <a href="complaint.php">Report an Issue</a>
        </div>

        <div class="card">
            <h2>📋 My Complaints</h2>
            <p>View and track your submitted complaints.</p>
            <a href="my_complaints.php">Track Complaints</a>
        </div>

        <div class="card">
            <h2>🏙️ CivicFix</h2>
            <p>Your contribution helps build a better city.</p>
        </div>

    </div>
</main>

</body>
</html>

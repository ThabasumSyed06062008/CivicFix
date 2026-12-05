
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["userid"]) || $_SESSION["role"] !== "citizen") {
    header("Location: login.php");
    exit();
}

$citizenid = $_SESSION["userid"];

$stmt = $conn->prepare(
    "SELECT id, category, conditionlevel, description,
            location, status, createdat
     FROM complaints
     WHERE citizenid = ?
     ORDER BY createdat DESC"
);

$stmt->bind_param("i", $citizenid);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Complaints - CivicFix</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        h1 {
            color: #27356d;
        }

        .complaint {
            background: white;
            padding: 20px;
            margin: 18px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px #00000012;
        }

        .status {
            color: #4b48bd;
            font-weight: bold;
        }

        .back {
            display: inline-block;
            background: #5149bd;
            color: white;
            padding: 10px 18px;
            border-radius: 7px;
            text-decoration: none;
        }

        .empty {
            background: white;
            padding: 25px;
            border-radius: 12px;
        }
    </style>
</head>
<body>

<div class="container">

    <h1>My Complaints</h1>
    <p>Track your submitted civic complaints here.</p>

    <a class="back" href="citizen.php">Back to Dashboard</a>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <div class="complaint">

                <h3>Complaint ID: #<?php echo $row["id"]; ?></h3>

                <p><b>Category:</b>
                    <?php echo htmlspecialchars($row["category"]); ?>
                </p>

                <p><b>Condition:</b>
                    <?php echo htmlspecialchars($row["conditionlevel"]); ?>
                </p>

                <p><b>Description:</b>
                    <?php echo nl2br(htmlspecialchars($row["description"])); ?>
                </p>

                <p><b>Location:</b>
                    <?php echo htmlspecialchars($row["location"]); ?>
                </p>

                <p class="status">
                    Status: <?php echo htmlspecialchars($row["status"]); ?>
                </p>

                <p><small>Submitted:
                    <?php echo htmlspecialchars($row["createdat"]); ?>
                </small></p>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="empty">
            <h3>No complaints submitted yet.</h3>
            <p>Your submitted complaints will appear here.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>
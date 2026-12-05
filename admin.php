
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["userid"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $complaintid = (int)($_POST["complaintid"] ?? 0);

    // Assign contractor
    if ($action === "assign") {

        $contractorid = (int)($_POST["contractorid"] ?? 0);

        $check = $conn->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'contractor'"
        );
        $check->bind_param("i", $contractorid);
        $check->execute();

        if ($complaintid > 0 && $check->get_result()->num_rows > 0) {

            $update = $conn->prepare(
                "UPDATE complaints
                 SET contractorid = ?, status = 'Assigned'
                 WHERE id = ?
                 AND status IN ('Submitted', 'Under Review', 'Assigned')"
            );

            $update->bind_param("ii", $contractorid, $complaintid);
            $update->execute();

            if ($update->affected_rows > 0) {
                $message = "Contractor assigned successfully!";
            } else {
                $message = "Assignment not completed. Check the complaint status.";
            }

        } else {
            $message = "Please select a valid contractor.";
        }
    }

    // Approve completed work
    if ($action === "approve") {

        $update = $conn->prepare(
            "UPDATE complaints
             SET status = 'Resolved'
             WHERE id = ? AND status = 'Work Submitted'"
        );

        $update->bind_param("i", $complaintid);
        $update->execute();

        $message = $update->affected_rows > 0
            ? "Work approved! Complaint resolved successfully."
            : "This complaint is not ready for approval.";
    }
}

$contractors = $conn->query(
    "SELECT id, name FROM users
     WHERE role = 'contractor'
     ORDER BY name"
);

$stmt = $conn->prepare(
    "SELECT c.*, u.name AS citizen_name,
            t.name AS contractor_name
     FROM complaints c
     JOIN users u ON c.citizenid = u.id
     LEFT JOIN users t ON c.contractorid = t.id
     ORDER BY c.createdat DESC"
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>CivicFix Admin Dashboard</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 25px;
            background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header, .complaint {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        h1 {
            color: #303b78;
        }

        .logout, button.{
            background: #5149bd;
            color: white;
            padding: 10px 18px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
        }

        select {
            padding: 10px;
            border: 1px solid #bbb;
            border-radius: 7px;
            margin: 8px 0;
        }

        .status {
            color: #5149bd;
            font-weight: bold;
        }

        .message {
            background: white;
            padding: 15px;
            border-radius: 8px;
        }

        .photo {
            max-width: 250px;
            border-radius: 8px;
        }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <div>
            <h1>CivicFix Admin Dashboard</h1>
            <p>Manage, assign and verify citizen complaints</p>
        </div>

        <a class="logout" href="logout.php">Logout</a>
    </div>

    <?php if ($message !== "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <h2>All Citizen Complaints</h2>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <div class="complaint">

                <h3>Complaint #<?php echo $row["id"]; ?></h3>

                <p><b>Citizen:</b>
                    <?php echo htmlspecialchars($row["citizen_name"]); ?>
                </p>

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

                <?php if (!empty($row["photo"])) { ?>
                    <p><b>Citizen Photo:</b></p>
                    <img class="photo"
                         src="<?php echo htmlspecialchars($row["photo"]); ?>"
                         alt="Citizen complaint">
                <?php } ?>

                <p><b>Assigned Contractor:</b>
                    <?php echo htmlspecialchars($row["contractor_name"] ?? "Not assigned"); ?>
                </p>

                <?php if ($row["status"] === "Work Submitted") { ?>

                    <hr>

                    <h3>Contractor Work Submission</h3>

                    <p><b>Work Description:</b></p>

                    <p>
                        <?php echo nl2br(htmlspecialchars($row["workdescription"] ?? "")); ?>
                    </p>

                    <?php if (!empty($row["workphoto"])) { ?>
                        <p><b>Work Photo:</b></p>
                        <img class="photo"
                             src="<?php echo htmlspecialchars($row["workphoto"]); ?>"
                             alt="Contractor work">
                    <?php } ?>

                    <p><b>Updated:</b>
                        <?php echo htmlspecialchars($row["workupdatedat"] ?? ""); ?>
                    </p>

                    <form method="POST">
                        <input type="hidden" name="complaintid"
                               value="<?php echo $row["id"]; ?>">

                        <input type="hidden" name="action"
                               value="approve">

                        <button type="submit">
                            Approve Work & Mark Resolved
                        </button>
                    </form>

                <?php } ?>

<?php if (
    $row["status"] === "Submitted" ||
    $row["status"] === "Under Review" ||
    $row["status"] === "Assigned"
) { ?>
                    <form method="POST">

                        <input type="hidden" name="complaintid"
                               value="<?php echo $row["id"]; ?>">

                        <label><b>Select Contractor:</b></label><br>

                        <select name="contractorid" required>
                            <option value="">Choose Contractor</option>

                            <?php
                            $contractors->data_seek(0);
                            while ($person = $contractors->fetch_assoc()) {
                            ?>
                                <option value="<?php echo $person["id"]; ?>">
                                    <?php echo htmlspecialchars($person["name"]); ?>
                                </option>
                            <?php } ?>

                        </select>

                        <button type="submit"
                                name="action"
                                value="assign">
                            Assign Complaint
                        </button>

                    </form>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="complaint">
            <h3>No complaints available yet.</h3>
        </div>

    <?php } ?>

</div>
</body>
</html>


<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["userid"]) || $_SESSION["role"] !== "contractor") {
    header("Location: login.php");
    exit();
}

$contractorid = $_SESSION["userid"];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $complaintid = (int)($_POST["complaintid"] ?? 0);
    $action = $_POST["action"] ?? "";

    $check = $conn->prepare(
        "SELECT id, status FROM complaints
         WHERE id = ? AND contractorid = ?"
    );
    $check->bind_param("ii", $complaintid, $contractorid);
    $check->execute();
    $complaint = $check->get_result()->fetch_assoc();

    if (!$complaint) {
        $message = "Complaint not found or not assigned to you.";

    } elseif ($action === "start" && $complaint["status"] === "Assigned") {

        $update = $conn->prepare(
            "UPDATE complaints SET status = 'In Progress'
             WHERE id = ? AND contractorid = ?"
        );
        $update->bind_param("ii", $complaintid, $contractorid);
        $update->execute();

        $message = "Work started successfully!";

    } elseif ($action === "submit" && $complaint["status"] === "In Progress") {

        $description = trim($_POST["workdescription"] ?? "");

        if ($description === "") {
            $message = "Please enter a work description.";

        } elseif (
            !isset($_FILES["workphoto"]) ||
            $_FILES["workphoto"]["error"] !== UPLOAD_ERR_OK
        ) {
            $message = "Please upload a progress photo.";

        } elseif ($_FILES["workphoto"]["size"] > 3 * 1024 * 1024) {
            $message = "Photo must be smaller than 3 MB.";

        } else {
            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $mime = mime_content_type($_FILES["workphoto"]["tmp_name"]);

            if (!isset($allowed[$mime])) {
                $message = "Only JPG, PNG and WEBP photos are allowed.";

            } else {
                if (!is_dir("uploads")) {
                    mkdir("uploads", 0755, true);
                }

                $filename = "work_" . $complaintid . "_" .
                    bin2hex(random_bytes(8)) . "." . $allowed[$mime];

                $path = "uploads/" . $filename;

                if (move_uploaded_file($_FILES["workphoto"]["tmp_name"], $path)) {

                    $update = $conn->prepare(
                        "UPDATE complaints
                         SET workdescription = ?,
                             workphoto = ?,
                             workupdatedat = CURRENT_TIMESTAMP,
                             status = 'Work Submitted'
                         WHERE id = ? AND contractorid = ?"
                    );

                    $update->bind_param(
                        "ssii",
                        $description,
                        $path,
                        $complaintid,
                        $contractorid
                    );

                    if ($update->execute()) {
                        $message = "Work submitted successfully to admin!";
                    } else {
                        $message = "Could not save work details.";
                    }

                } else {
                    $message = "Photo upload failed.";
                }
            }
        }

    } else {
        $message = "This action is not available for the current status.";
    }
}

$stmt = $conn->prepare(
    "SELECT c.*, u.name AS citizen_name
     FROM complaints c
     JOIN users u ON c.citizenid = u.id
     WHERE c.contractorid = ?
     ORDER BY c.createdat DESC"
);

$stmt->bind_param("i", $contractorid);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Contractor Dashboard - CivicFix</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 25px;
            background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
        }

        .container {
            max-width: 1050px;
            margin: auto;
        }

        .header, .job {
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

        .logout, button {
            background: #5149bd;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        input, textarea {
            display: block;
            width: 100%;
            max-width: 500px;
            box-sizing: border-box;
            padding: 11px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 7px;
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

        .progress-photo {
            max-width: 250px;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Contractor Dashboard</h1>
            <p>Manage your assigned civic work</p>
        </div>

        <a class="logout" href="logout.php">Logout</a>
    </div>

    <?php if ($message !== "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <h2>My Assigned Complaints</h2>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <div class="job">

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

                <?php if ($row["status"] === "Assigned") { ?>

                    <form method="POST">
                        <input type="hidden" name="complaintid"
                               value="<?php echo $row["id"]; ?>">
                        <input type="hidden" name="action" value="start">

                        <button type="submit">Start Work</button>
                    </form>

                <?php } elseif ($row["status"] === "In Progress") { ?>

                    <h3>Submit Work Progress</h3>

                    <form method="POST" enctype="multipart/form-data">

                        <input type="hidden" name="complaintid"
                               value="<?php echo $row["id"]; ?>">

                        <input type="hidden" name="action" value="submit">

                        <label>Work Description</label>

                        <textarea name="workdescription"
                                  placeholder="Describe the completed work"
                                  required></textarea>

                        <label>Upload Progress Photo</label>

                        <input type="file"
                               name="workphoto"
                               accept="image/jpeg,image/png,image/webp"
                               required>

                        <button type="submit">Submit Work to Admin</button>

                    </form>

                <?php } elseif ($row["status"] === "Work Submitted") { ?>

                    <p><b>Work Description:</b>
                        <?php echo nl2br(htmlspecialchars($row["workdescription"] ?? "")); ?>
                    </p>

                    <?php if (!empty($row["workphoto"])) { ?>
                        <p><b>Work Photo:</b></p>
                        <img class="progress-photo"
                             src="<?php echo htmlspecialchars($row["workphoto"]); ?>"
                             alt="Contractor work progress">
                    <?php } ?>

                    <p>Waiting for admin verification.</p>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="job">
            <h3>No complaints assigned yet.</h3>
            <p>New work assigned by admin will appear here.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>

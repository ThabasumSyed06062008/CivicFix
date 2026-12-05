
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["userid"]) || $_SESSION["role"] !== "citizen") {
    header("Location: login.php");
    exit;
}

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

$category = trim($_POST["category"]);
$condition = $_POST["conditionlevel"];
$description = trim($_POST["description"]);
$otherIssue = trim($_POST["other_issue"] ?? "");
$location = trim($_POST["location"]);
$photo = null;

    $allowedCategories = [
        "Roads & Transport",
        "Water Supply",
        "Sanitation",
        "Public Facilities",
        "Other Issues"
    ];

    $allowedConditions = ["Good", "Minor", "Moderate", "Bad", "Critical"];

    if (
        !in_array($category, $allowedCategories, true) ||
        !in_array($condition, $allowedConditions, true) ||
        empty($description) || empty($location)
    ) {
        $message = "Please enter all details correctly.";
    } else {

        if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK ||
                $_FILES["photo"]["size"] > 3 * 1024 * 1024) {
                $message = "Photo upload failed. Maximum size is 3 MB.";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES["photo"]["tmp_name"]);

                $extensions = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($extensions[$mime])) {
                    $message = "Only JPG, PNG and WEBP photos are allowed.";
                } else {
                    $folder = "uploads/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $filename = uniqid("complaint_", true) . "." . $extensions[$mime];
                    $destination = $folder . $filename;

                    if (move_uploaded_file($_FILES["photo"]["tmp_name"], $destination)) {
                        $photo = $destination;
                    } else {
                        $message = "Could not save the photo.";
                    }
                }
            }
        }

        if ($message === "") {
            $stmt = $conn->prepare(
                "INSERT INTO complaints
                (citizenid, category, conditionlevel, description, location, photo)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssss",
                $_SESSION["userid"],
                $category,
                $condition,
                $description,
                $location,
                $photo
            );

            if ($stmt->execute()) {
                $complaintId = $stmt->insert_id;
                $message = "Complaint submitted successfully! Your Complaint ID is #" . $complaintId;
                $success = true;
            } else {
                $message = "Could not submit complaint. Please try again.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CivicFix - Submit Complaint</title>

<style>
body {
    margin: 0;
    padding: 25px 15px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #e8eaff, #e6ddff, #dcecff);
}
.container {
    max-width: 600px;
    margin: 25px auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 25px #00000012;
}
h2 {
    text-align: center;
    color: #344b80;
}
p {
    text-align: center;
    color: #666;
}
label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
    color: #344b80;
}
input, select, textarea {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 15px;
}
textarea {
    min-height: 110px;
    resize: vertical;
}
button {
    width: 100%;
    margin-top: 22px;
    padding: 14px;
    border: none;
    border-radius: 7px;
    background: #536dfe;
    color: white;
    font-size: 16px;
    cursor: pointer;
}
.message {
    text-align: center;
    padding: 12px;
    color: #236b43;
}
.back {
    display: block;
    text-align: center;
    margin-top: 18px;
    color: #536dfe;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<h2>Submit a Civic Complaint 🏙️</h2>
<p>Help us make our city better.</p>

<?php if ($message !== ""): ?>
<div class="message">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

    <label>Complaint Category</label>
    <select name="category" id="category" required>

    <option value="">Select Category</option>

    <option value="Roads & Transport"
        <?php if (($_GET["category"] ?? "") === "Roads & Transport") echo "selected"; ?>>
        Roads & Transport
    </option>

    <option value="Water Supply"
        <?php if (($_GET["category"] ?? "") === "Water Supply") echo "selected"; ?>>
        Water Supply
    </option>

    <option value="Sanitation"
        <?php if (($_GET["category"] ?? "") === "Sanitation") echo "selected"; ?>>
        Sanitation
    </option>

    <option value="Public Facilities"
        <?php if (($_GET["category"] ?? "") === "Public Facilities") echo "selected"; ?>>
        Public Facilities
    </option>

    <option value="Other Issues"
        <?php if (($_GET["category"] ?? "") === "Other Issues") echo "selected"; ?>>
        Other Issues
    </option>

</select>

<div id="otherIssueBox" style="display:none;">
    <label>Specify Your Issue</label>
    <input type="text"
           name="other_issue"
           id="otherIssue"
           placeholder="Enter your problem">
</div>
    <label>Problem Condition</label>
    <select name="conditionlevel" required>
        <option value="">Select Condition</option>
        <option>Good</option>
        <option>Minor</option>
        <option>Moderate</option>
        <option>Bad</option>
        <option>Critical</option>
    </select>

    <label>Problem Description</label>
    <textarea name="description"
              placeholder="Describe the civic issue..."
              required></textarea>

    <label>Problem Location</label>
    <input type="text" name="location"
           placeholder="Enter area or street name" required>

    <label>Upload Problem Photo (Optional)</label>
    <input type="file" name="photo"
           accept=".jpg,.jpeg,.png,.webp">

    <button type="submit">Submit Complaint</button>

</form>

<a class="back" href="citizen.php">← Back to Dashboard</a>

</div>
<script>
const category = document.querySelector('[name="category"]');
const otherBox = document.getElementById("otherIssueBox");
const otherInput = document.getElementById("otherIssue");

category.addEventListener("change", function() {
    if (this.value === "Other Issues") {
        otherBox.style.display = "block";
        otherInput.required = true;
    } else {
        otherBox.style.display = "none";
        otherInput.required = false;
    }
});
</script>
</body>
</html>

<?php
require "config.php";
$conn = get_db();

$id = isset($_GET["id"]) ? (int)$_GET["id"] : (isset($_POST["id"]) ? (int)$_POST["id"] : 0);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name   = $conn->real_escape_string($_POST["name"]);
    $email  = $conn->real_escape_string($_POST["email"]);
    $course = $conn->real_escape_string($_POST["course"]);

    $stmt = $conn->prepare("UPDATE students SET name = ?, email = ?, course = ? WHERE id = ?");
    $stmt->bind_param("sssi", $name, $email, $course, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, course FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #eef2ff 0%, #f5f7ff 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .wrap { max-width: 500px; margin: 0 auto; }
        h1 { font-size: 22px; margin-bottom: 20px; color: #1f2937; }
        .card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06);
        }
        label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; margin-top: 14px; }
        input {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        input:focus { outline: none; border-color: #2563eb; }
        .btn-row { margin-top: 20px; display: flex; gap: 10px; }
        button, .cancel-link {
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-block;
        }
        button {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
        }
        .cancel-link { background: #f3f4f6; color: #374151; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Edit Student Record</h1>
    <div class="card">
        <form method="POST">
            <input type="hidden" name="id" value="<?= (int)$student["id"] ?>">
            <label>Full Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($student["name"]) ?>" required>
            <label>Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($student["email"]) ?>" required>
            <label>Course</label>
            <input type="text" name="course" value="<?= htmlspecialchars($student["course"]) ?>" required>
            <div class="btn-row">
                <button type="submit">Save Changes</button>
                <a class="cancel-link" href="index.php">Cancel</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>

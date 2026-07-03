<?php
require "config.php";
$conn = get_db();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name  = $conn->real_escape_string($_POST["name"]);
    $email = $conn->real_escape_string($_POST["email"]);
    $course = $conn->real_escape_string($_POST["course"]);
    $stmt = $conn->prepare("INSERT INTO students (name, email, course) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $course);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit;
}

$result = $conn->query("SELECT id, name, email, course, created_at FROM students ORDER BY id DESC");
$count_result = $conn->query("SELECT COUNT(*) as total FROM students");
$total = $count_result->fetch_assoc()["total"];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #eef2ff 0%, #f5f7ff 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .wrap { max-width: 900px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            border-radius: 16px;
            padding: 32px 36px;
            color: white;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.25);
        }
        .header h1 { font-size: 28px; font-weight: 700; margin-bottom: 6px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .badge {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 12px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            text-align: center;
        }
        .stat-card .num { font-size: 26px; font-weight: 700; color: #2563eb; }
        .stat-card .label { font-size: 12px; color: #6b7280; margin-top: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06);
            margin-bottom: 24px;
        }
        .card h2 { font-size: 18px; margin-bottom: 18px; color: #1f2937; }
        .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; align-items: end; }
        label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        input {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.2s;
        }
        input:focus { outline: none; border-color: #2563eb; }
        button {
            padding: 11px 20px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            transition: transform 0.15s;
        }
        button:hover { transform: translateY(-1px); }
        table { width: 100%; border-collapse: collapse; }
        th {
            background: #f9fafb;
            color: #374151;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 12px 16px;
            border-bottom: 2px solid #e5e7eb;
        }
        td { padding: 14px 16px; border-bottom: 1px solid #f3f4f6; font-size: 14px; color: #1f2937; }
        tr:hover td { background: #f9fafb; }
        .id-pill {
            background: #eff6ff; color: #2563eb; font-weight: 600;
            padding: 2px 10px; border-radius: 20px; font-size: 12px;
        }
        .empty { text-align: center; padding: 40px; color: #9ca3af; }
        .actions a {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            margin-right: 6px;
        }
        .edit-link { background: #eff6ff; color: #2563eb; }
        .edit-link:hover { background: #dbeafe; }
        .delete-link { background: #fef2f2; color: #dc2626; }
        .delete-link:hover { background: #fee2e2; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>Student Information Management</h1>
        <p>CCS6344 Secure Migration Demo &mdash; AWS VPC &middot; ALB + WAF &middot; Auto Scaling &middot; RDS Multi-AZ (Encrypted)</p>
        <span class="badge">HTTPS &middot; Encrypted at rest &middot; WAF protected</span>
    </div>

    <div class="stats">
        <div class="stat-card"><div class="num"><?= $total ?></div><div class="label">Total Students</div></div>
        <div class="stat-card"><div class="num">&#10003;</div><div class="label">TLS Encrypted</div></div>
        <div class="stat-card"><div class="num">&#10003;</div><div class="label">Multi-AZ RDS</div></div>
    </div>

    <div class="card">
        <h2>Add New Student</h2>
        <form method="POST">
            <div class="form-grid">
                <div><label>Full Name</label><input type="text" name="name" placeholder="e.g. Jane Doe" required></div>
                <div><label>Email Address</label><input type="email" name="email" placeholder="jane@mmu.edu.my" required></div>
                <div><label>Course</label><input type="text" name="course" placeholder="e.g. Computer Science" required></div>
                <div><button type="submit">+ Add Student</button></div>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Student Records</h2>
        <table>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Course</th><th>Date Added</th><th>Actions</th></tr>
            <?php if ($result->num_rows === 0): ?>
                <tr><td colspan="6" class="empty">No students yet &mdash; add one above</td></tr>
            <?php else: while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><span class="id-pill">#<?= htmlspecialchars($row["id"]) ?></span></td>
                <td><?= htmlspecialchars($row["name"]) ?></td>
                <td><?= htmlspecialchars($row["email"]) ?></td>
                <td><?= htmlspecialchars($row["course"]) ?></td>
                <td><?= htmlspecialchars($row["created_at"]) ?></td>
                <td class="actions">
                    <a class="edit-link" href="edit.php?id=<?= (int)$row["id"] ?>">Edit</a>
                    <a class="delete-link" href="delete.php?id=<?= (int)$row["id"] ?>" onclick="return confirm('Delete this student record?');">Delete</a>
                </td>
            </tr>
            <?php endwhile; endif; ?>
        </table>
    </div>
</div>
</body>
</html>

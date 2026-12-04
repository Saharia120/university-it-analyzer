
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

// Admin access only
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$success = "";
$error = "";

$department_name = "";
$description = "";


// Handle new department submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $department_name = trim($_POST['department_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($department_name === '') {

        $error = "Department name is required.";

    } elseif (strlen($department_name) > 100) {

        $error = "Department name cannot exceed 100 characters.";

    } else {

        // Check duplicate department
        $checkStmt = $conn->prepare("
            SELECT department_id
            FROM departments
            WHERE department_name = ?
        ");

        $checkStmt->bind_param("s", $department_name);
        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {

            $error = "This department already exists.";

        }

        $checkStmt->close();


        // Insert department
        if ($error === '') {

            $insertStmt = $conn->prepare("
                INSERT INTO departments
                (department_name, description)
                VALUES (?, ?)
            ");

            $insertStmt->bind_param(
                "ss",
                $department_name,
                $description
            );

            if ($insertStmt->execute()) {

                $success = "Department added successfully!";

                $department_name = "";
                $description = "";

            } else {

                $error = "Failed to add department. Please try again.";

            }

            $insertStmt->close();

        }

    }

}


// Fetch departments
$departments = [];

$result = $conn->query("
    SELECT
        d.department_id,
        d.department_name,
        d.description,
        d.created_at,
        COUNT(u.user_id) AS total_users

    FROM departments d

    LEFT JOIN users u
        ON d.department_id = u.department_id

    GROUP BY
        d.department_id,
        d.department_name,
        d.description,
        d.created_at

    ORDER BY d.department_id DESC
");

while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
}

$totalDepartments = count($departments);

$totalAssignedUsers = 0;

foreach ($departments as $department) {
    $totalAssignedUsers += (int)$department['total_users'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Department Management - University IT Analyzer</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        .top-navigation {
            margin-bottom: 20px;
        }

        .section-card {
            margin-bottom: 25px;
        }

        .department-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
        }

        .form-actions {
            grid-column: 1 / -1;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .summary-item {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 20px;
            border-radius: 8px;
        }

        .summary-item h3 {
            font-size: 26px;
            color: #1d4ed8;
            margin-bottom: 5px;
        }

        .summary-item p {
            color: #475569;
            font-size: 13px;
        }

        .table-container {
            overflow-x: auto;
        }

        .department-id {
            font-weight: 700;
            color: #1d4ed8;
        }

        .user-count {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 700;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #64748b;
            background: #f8fafc;
            border-radius: 8px;
        }

        @media (max-width: 600px) {

            .department-form {
                grid-template-columns: 1fr;
            }

            .form-actions {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/../includes/header.php"; ?>


<main class="container">


    <!-- Page Navigation -->

    <div class="top-navigation">

        <a href="../dashboard.php" class="btn">
            Back to Dashboard
        </a>

        <a href="users.php" class="btn">
            User Management
        </a>

    </div>


    <h1 class="page-title">Department Management</h1>

    <p style="color:#64748b; margin-bottom:22px;">
        Create and manage university departments and view their registered users.
    </p>


    <!-- Messages -->

    <?php if ($success !== ''): ?>

        <div class="message success">
            <?php echo htmlspecialchars($success); ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="message error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- Summary -->

    <div class="summary-grid">

        <div class="summary-item">

            <h3>
                <?php echo $totalDepartments; ?>
            </h3>

            <p>Total Departments</p>

        </div>


        <div class="summary-item">

            <h3>
                <?php echo $totalAssignedUsers; ?>
            </h3>

            <p>Users Assigned to Departments</p>

        </div>

    </div>


    <!-- Add Department Form -->

    <section class="card section-card">

        <h3>Add New Department</h3>

        <p style="color:#64748b; margin:8px 0 20px;">
            Enter department information to add a new university department.
        </p>


        <form method="POST" action="departments.php">

            <div class="department-form">


                <div class="form-group">

                    <label for="department_name">
                        Department Name *
                    </label>

                    <input
                        type="text"
                        name="department_name"
                        id="department_name"
                        value="<?php echo htmlspecialchars($department_name); ?>"
                        placeholder="Enter department name"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        placeholder="Enter department description"
                    ><?php echo htmlspecialchars($description); ?></textarea>

                </div>


                <div class="form-actions">

                    <button type="submit" class="btn">
                        Add Department
                    </button>

                </div>


            </div>

        </form>

    </section>


    <!-- Department List -->

    <section class="card">

        <h3>All Departments</h3>

        <p style="color:#64748b; margin:8px 0 18px;">
            View all registered departments and their assigned users.
        </p>


        <?php if (count($departments) > 0): ?>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Total Users</th>
                            <th>Created At</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($departments as $department): ?>

                            <tr>

                                <td class="department-id">

                                    <?php echo (int)$department['department_id']; ?>

                                </td>


                                <td>

                                    <strong>
                                        <?php echo htmlspecialchars($department['department_name']); ?>
                                    </strong>

                                </td>


                                <td>

                                    <?php

                                    if (!empty($department['description'])) {

                                        echo htmlspecialchars($department['description']);

                                    } else {

                                        echo "No description provided";

                                    }

                                    ?>

                                </td>


                                <td>

                                    <span class="user-count">

                                        <?php echo (int)$department['total_users']; ?>

                                        Users

                                    </span>

                                </td>


                                <td>

                                    <?php echo htmlspecialchars($department['created_at']); ?>

                                </td>


                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>

            <div class="empty-message">

                No departments have been added yet.

            </div>

        <?php endif; ?>


    </section>


</main>


<!-- Footer -->

<footer class="footer">

    <p>University IT Incident & Service Log Analyzer</p>

    <p>
        &copy; <?php echo date('Y'); ?> All Rights Reserved.
    </p>

</footer>


</body>

</html>


<?php
$conn->close();
?>

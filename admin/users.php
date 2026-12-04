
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


// Preserve form values after validation errors
$full_name = "";
$email = "";
$role = "technician";
$department_id = "";
$phone = "";


// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $department_id = $_POST['department_id'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    if ($full_name === '' || $email === '' || $password === '') {

        $error = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif (!in_array($role, ['technician', 'staff_student'], true)) {

        $error = "Please select a valid user role.";

    } else {

        // Validate department
        $selected_department = null;

        if ($department_id !== '') {

            $selected_department = filter_var(
                $department_id,
                FILTER_VALIDATE_INT
            );

            if (!$selected_department || $selected_department <= 0) {

                $error = "Please select a valid department.";

            } else {

                $deptCheck = $conn->prepare("
                    SELECT department_id
                    FROM departments
                    WHERE department_id = ?
                ");

                $deptCheck->bind_param("i", $selected_department);
                $deptCheck->execute();

                $deptResult = $deptCheck->get_result();

                if ($deptResult->num_rows === 0) {
                    $error = "Selected department does not exist.";
                }

                $deptCheck->close();

            }

        }


        if ($error === '') {

            // Check duplicate email
            $checkStmt = $conn->prepare("
                SELECT user_id
                FROM users
                WHERE email = ?
            ");

            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();

            $checkResult = $checkStmt->get_result();

            if ($checkResult->num_rows > 0) {

                $error = "This email address is already registered.";

            }

            $checkStmt->close();

        }


        if ($error === '') {

            // Securely hash password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert user
            $insertStmt = $conn->prepare("
                INSERT INTO users
                (
                    full_name,
                    email,
                    password_hash,
                    role,
                    department_id,
                    phone,
                    is_active
                )
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");

            $insertStmt->bind_param(
                "ssssis",
                $full_name,
                $email,
                $password_hash,
                $role,
                $selected_department,
                $phone
            );

            if ($insertStmt->execute()) {

                $success = "User created successfully!";

                // Clear form after successful creation
                $full_name = "";
                $email = "";
                $role = "technician";
                $department_id = "";
                $phone = "";

            } else {

                $error = "Failed to create user. Please try again.";

            }

            $insertStmt->close();

        }

    }

}


// Fetch departments
$departments = [];

$departmentResult = $conn->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name ASC
");

while ($row = $departmentResult->fetch_assoc()) {
    $departments[] = $row;
}


// Fetch all users
$users = [];

$userResult = $conn->query("
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.role,
        u.phone,
        u.is_active,
        u.created_at,
        d.department_name

    FROM users u

    LEFT JOIN departments d
        ON u.department_id = d.department_id

    ORDER BY u.user_id DESC
");

while ($row = $userResult->fetch_assoc()) {
    $users[] = $row;
}


// Role display
function userRoleLabel($role) {

    switch ($role) {

        case 'admin':
            return 'Admin';

        case 'technician':
            return 'Technician';

        case 'staff_student':
            return 'Staff / Student';

        default:
            return ucfirst($role);
    }

}


// User Summary
$totalUsers = count($users);
$activeUsers = 0;
$technicianCount = 0;
$staffCount = 0;

foreach ($users as $user) {

    if ((int)$user['is_active'] === 1) {
        $activeUsers++;
    }

    if ($user['role'] === 'technician') {
        $technicianCount++;
    }

    if ($user['role'] === 'staff_student') {
        $staffCount++;
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management - University IT Analyzer</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        .top-navigation {
            margin-bottom: 20px;
        }

        .section-card {
            margin-bottom: 25px;
        }

        .user-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
        .form-group select {
            width: 100%;
        }

        .form-help {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .form-actions {
            grid-column: 1 / -1;
            margin-top: 5px;
        }

        .table-container {
            overflow-x: auto;
        }

        .users-table td {
            vertical-align: middle;
        }

        .role-label {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            background: #e0e7ff;
            color: #3730a3;
            white-space: nowrap;
        }

        .role-admin {
            background: #ede9fe;
            color: #6d28d9;
        }

        .role-technician {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .role-staff {
            background: #fef3c7;
            color: #92400e;
        }

        .account-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .account-active {
            background: #dcfce7;
            color: #166534;
        }

        .account-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .summary-item {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 18px;
            border-radius: 8px;
        }

        .summary-item h3 {
            font-size: 25px;
            color: #1d4ed8;
            margin-bottom: 5px;
        }

        .summary-item p {
            color: #475569;
            font-size: 13px;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #64748b;
            background: #f8fafc;
            border-radius: 8px;
        }

        @media (max-width: 600px) {

            .user-form {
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

        <a href="departments.php" class="btn">
            Department Management
        </a>

    </div>


    <h1 class="page-title">User Management</h1>

    <p style="color:#64748b; margin-bottom:22px;">
        Create user accounts and manage university IT system users.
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


    <!-- User Summary -->

    <div class="summary-grid">

        <div class="summary-item">
            <h3><?php echo $totalUsers; ?></h3>
            <p>Total Users</p>
        </div>

        <div class="summary-item">
            <h3><?php echo $activeUsers; ?></h3>
            <p>Active Users</p>
        </div>

        <div class="summary-item">
            <h3><?php echo $technicianCount; ?></h3>
            <p>Technicians</p>
        </div>

        <div class="summary-item">
            <h3><?php echo $staffCount; ?></h3>
            <p>Staff / Students</p>
        </div>

    </div>


    <!-- Create User Form -->

    <section class="card section-card">

        <h3>Create New User</h3>

        <p style="color:#64748b; margin:8px 0 20px;">
            Add a Technician or Staff / Student account to the system.
        </p>


        <form method="POST" action="users.php">

            <div class="user-form">


                <div class="form-group">

                    <label for="full_name">
                        Full Name *
                    </label>

                    <input
                        type="text"
                        name="full_name"
                        id="full_name"
                        value="<?php echo htmlspecialchars($full_name); ?>"
                        placeholder="Enter full name"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="email">
                        Email Address *
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?php echo htmlspecialchars($email); ?>"
                        placeholder="example@university.edu"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="password">
                        Password *
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter password"
                        minlength="8"
                        required
                    >

                    <span class="form-help">
                        Minimum 8 characters.
                    </span>

                </div>


                <div class="form-group">

                    <label for="role">
                        User Role *
                    </label>

                    <select name="role" id="role" required>

                        <option
                            value="technician"
                            <?php echo $role === 'technician' ? 'selected' : ''; ?>
                        >
                            Technician
                        </option>

                        <option
                            value="staff_student"
                            <?php echo $role === 'staff_student' ? 'selected' : ''; ?>
                        >
                            Staff / Student
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="department_id">
                        Department
                    </label>

                    <select name="department_id" id="department_id">

                        <option value="">
                            -- Select Department --
                        </option>

                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?php echo (int)$department['department_id']; ?>"
                                <?php echo (
                                    (string)$department_id ===
                                    (string)$department['department_id']
                                ) ? 'selected' : ''; ?>
                            >

                                <?php echo htmlspecialchars($department['department_name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <span class="form-help">
                        Department selection is optional.
                    </span>

                </div>


                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        name="phone"
                        id="phone"
                        value="<?php echo htmlspecialchars($phone); ?>"
                        placeholder="Enter phone number"
                        maxlength="20"
                    >

                </div>


                <div class="form-actions">

                    <button type="submit" class="btn">
                        Create User Account
                    </button>

                </div>


            </div>

        </form>

    </section>


    <!-- User List -->

    <section class="card">

        <h3>All Users</h3>

        <p style="color:#64748b; margin:8px 0 18px;">
            View registered users, their roles, departments and account status.
        </p>


        <?php if (count($users) > 0): ?>

            <div class="table-container">

                <table class="users-table">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Created At</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($users as $user): ?>

                            <?php

                            $roleClass = '';

                            if ($user['role'] === 'admin') {
                                $roleClass = 'role-admin';
                            } elseif ($user['role'] === 'technician') {
                                $roleClass = 'role-technician';
                            } else {
                                $roleClass = 'role-staff';
                            }

                            ?>

                            <tr>

                                <td>
                                    <?php echo (int)$user['user_id']; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user['email']); ?>
                                </td>

                                <td>

                                    <span class="role-label <?php echo $roleClass; ?>">

                                        <?php echo htmlspecialchars(userRoleLabel($user['role'])); ?>

                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user['department_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user['phone'] ?? 'Not Provided'); ?>
                                </td>

                                <td>

                                    <?php if ((int)$user['is_active'] === 1): ?>

                                        <span class="account-status account-active">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="account-status account-inactive">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user['created_at']); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">
                No users have been registered yet.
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

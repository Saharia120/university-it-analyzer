
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$message = "";
$error = "";

// Submit incident
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!in_array($role, ['admin', 'staff_student'])) {

        $error = "You are not allowed to submit incidents.";

    } else {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $priority_id = (int) ($_POST['priority_id'] ?? 0);

        if (
            $title === '' ||
            $description === '' ||
            $location === '' ||
            $category_id <= 0 ||
            $priority_id <= 0
        ) {

            $error = "Please complete all required fields.";

        } else {

            $sql = "INSERT INTO incidents
                    (reporter_id, category_id, priority_id, title,
                     description, location, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Open')";

            $stmt = $conn->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "iiisss",
                    $user_id,
                    $category_id,
                    $priority_id,
                    $title,
                    $description,
                    $location
                );

                if ($stmt->execute()) {
                    $message = "Incident submitted successfully!";
                } else {
                    $error = "Unable to submit incident. Please try again.";
                }

                $stmt->close();

            } else {

                $error = "Something went wrong. Please try again.";

            }
        }
    }
}


// Get categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM incident_categories
     ORDER BY category_name"
);


// Get priorities
$priorities = $conn->query(
    "SELECT priority_id, priority_name
     FROM priorities
     ORDER BY priority_level"
);


// Get incidents according to user role
if ($role === 'admin') {

    $sql = "SELECT
                i.incident_id,
                i.title,
                i.description,
                i.location,
                i.status,
                i.created_at,
                c.category_name,
                p.priority_name,
                reporter.full_name AS reporter_name,
                technician.full_name AS technician_name
            FROM incidents i
            JOIN incident_categories c
                ON i.category_id = c.category_id
            JOIN priorities p
                ON i.priority_id = p.priority_id
            JOIN users reporter
                ON i.reporter_id = reporter.user_id
            LEFT JOIN users technician
                ON i.assigned_to = technician.user_id
            ORDER BY i.created_at DESC";

    $stmt = $conn->prepare($sql);

} elseif ($role === 'technician') {

    $sql = "SELECT
                i.incident_id,
                i.title,
                i.description,
                i.location,
                i.status,
                i.created_at,
                c.category_name,
                p.priority_name,
                reporter.full_name AS reporter_name,
                technician.full_name AS technician_name
            FROM incidents i
            JOIN incident_categories c
                ON i.category_id = c.category_id
            JOIN priorities p
                ON i.priority_id = p.priority_id
            JOIN users reporter
                ON i.reporter_id = reporter.user_id
            LEFT JOIN users technician
                ON i.assigned_to = technician.user_id
            WHERE i.assigned_to = ?
            ORDER BY i.created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
    }

} else {

    $sql = "SELECT
                i.incident_id,
                i.title,
                i.description,
                i.location,
                i.status,
                i.created_at,
                c.category_name,
                p.priority_name,
                reporter.full_name AS reporter_name,
                technician.full_name AS technician_name
            FROM incidents i
            JOIN incident_categories c
                ON i.category_id = c.category_id
            JOIN priorities p
                ON i.priority_id = p.priority_id
            JOIN users reporter
                ON i.reporter_id = reporter.user_id
            LEFT JOIN users technician
                ON i.assigned_to = technician.user_id
            WHERE i.reporter_id = ?
            ORDER BY i.created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
    }
}


$incidents = [];

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $incidents[] = $row;
    }

    $stmt->close();
}


// Status CSS class
function getStatusClass($status) {

    switch ($status) {

        case 'Open':
            return 'status-open';

        case 'Assigned':
            return 'status-assigned';

        case 'In Progress':
            return 'status-progress';

        case 'On Hold':
            return 'status-hold';

        case 'Resolved':
            return 'status-resolved';

        case 'Closed':
            return 'status-closed';

        default:
            return '';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Incident Management - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .incident-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .incident-form-grid .full-width {
            grid-column: 1 / -1;
        }

        .incident-table td {
            max-width: 230px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .status-hold {
            background: #ffedd5;
            color: #9a3412;
        }

        .priority-label {
            font-weight: bold;
        }

        .priority-critical {
            color: #dc2626;
        }

        .priority-high {
            color: #ea580c;
        }

        .priority-medium {
            color: #d97706;
        }

        .priority-low {
            color: #16a34a;
        }

        .incident-count {
            color: #64748b;
            margin-bottom: 15px;
        }

        @media (max-width: 600px) {

            .incident-form-grid {
                grid-template-columns: 1fr;
            }

            .incident-form-grid .full-width {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>


<main class="container">

    <h1 class="page-title">Incident Management</h1>

    <p class="incident-count">
        Submit and track university IT incidents.
    </p>


    <!-- Messages -->

    <?php if ($message !== ''): ?>

        <div class="success">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- Incident Submission Form -->

    <?php if (in_array($role, ['admin', 'staff_student'])): ?>

        <section class="card">

            <h3>Submit a New Incident</h3>

            <form method="POST" action="">

                <div class="incident-form-grid">

                    <div class="full-width">

                        <label for="title">
                            Incident Title
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            placeholder="Enter incident title"
                            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div>

                        <label for="category_id">
                            Incident Category
                        </label>

                        <select
                            name="category_id"
                            id="category_id"
                            required
                        >

                            <option value="">Select Category</option>

                            <?php if ($categories): ?>

                                <?php while ($category = $categories->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo (int)$category['category_id']; ?>"
                                        <?php echo (($_POST['category_id'] ?? '') == $category['category_id']) ? 'selected' : ''; ?>
                                    >

                                        <?php echo htmlspecialchars($category['category_name']); ?>

                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>


                    <div>

                        <label for="priority_id">
                            Priority
                        </label>

                        <select
                            name="priority_id"
                            id="priority_id"
                            required
                        >

                            <option value="">Select Priority</option>

                            <?php if ($priorities): ?>

                                <?php while ($priority = $priorities->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo (int)$priority['priority_id']; ?>"
                                        <?php echo (($_POST['priority_id'] ?? '') == $priority['priority_id']) ? 'selected' : ''; ?>
                                    >

                                        <?php echo htmlspecialchars($priority['priority_name']); ?>

                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>


                    <div class="full-width">

                        <label for="location">
                            Incident Location
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            placeholder="Example: Computer Lab 01"
                            value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="full-width">

                        <label for="description">
                            Incident Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            placeholder="Describe the incident in detail..."
                            required
                        ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

                    </div>

                </div>


                <button type="submit">
                    Submit Incident
                </button>

            </form>

        </section>

    <?php endif; ?>


    <!-- Incident List -->

    <section class="card">

        <h3>Incident List</h3>

        <p class="incident-count">
            Total Incidents: <?php echo count($incidents); ?>
        </p>


        <?php if (count($incidents) > 0): ?>

            <div class="table-container">

                <table class="incident-table">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Reporter</th>
                            <th>Technician</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Created At</th>

                            <?php if ($role === 'admin'): ?>
                                <th>History</th>
                            <?php endif; ?>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($incidents as $incident): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$incident['incident_id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['title']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['category_name']); ?>
                                </td>

                                <td>

                                    <span class="priority-label priority-<?php echo strtolower(htmlspecialchars($incident['priority_name'])); ?>">

                                        <?php echo htmlspecialchars($incident['priority_name']); ?>

                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['reporter_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['technician_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['location']); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo getStatusClass($incident['status']); ?>">

                                        <?php echo htmlspecialchars($incident['status']); ?>

                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['created_at']); ?>
                                </td>

                                <?php if ($role === 'admin'): ?>

                                    <td>

                                        <a
                                            href="incident_history.php?id=<?php echo (int)$incident['incident_id']; ?>"
                                            class="btn"
                                        >
                                            View
                                        </a>

                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p style="text-align:center; padding:30px; color:#64748b;">
                No incidents found.
            </p>

        <?php endif; ?>

    </section>

</main>


<!-- Footer -->

<footer class="footer">

    <p>
        University IT Incident & Service Log Analyzer
    </p>

    <p>
        &copy; <?php echo date('Y'); ?> All Rights Reserved.
    </p>

</footer>


</body>
</html>

<?php
$conn->close();
?>

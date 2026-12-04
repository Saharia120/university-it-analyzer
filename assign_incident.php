
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only Admin can assign incidents
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require_once "config/database.php";

$success = "";
$error = "";

// Handle incident assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $incident_id = (int) ($_POST['incident_id'] ?? 0);
    $technician_id = (int) ($_POST['technician_id'] ?? 0);

    if ($incident_id <= 0 || $technician_id <= 0) {

        $error = "Please select an incident and a technician.";

    } else {

        try {

            $conn->begin_transaction();

            // Check incident
            $incidentStmt = $conn->prepare(
                "SELECT incident_id, status, assigned_to
                 FROM incidents
                 WHERE incident_id = ?
                 FOR UPDATE"
            );

            $incidentStmt->bind_param("i", $incident_id);
            $incidentStmt->execute();

            $incidentResult = $incidentStmt->get_result();
            $incident = $incidentResult->fetch_assoc();

            $incidentStmt->close();

            if (!$incident) {
                throw new Exception("Selected incident was not found.");
            }

            // Check technician
            $technicianStmt = $conn->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = ?
                 AND role = 'technician'
                 AND is_active = 1"
            );

            $technicianStmt->bind_param("i", $technician_id);
            $technicianStmt->execute();

            $technicianResult = $technicianStmt->get_result();
            $technician = $technicianResult->fetch_assoc();

            $technicianStmt->close();

            if (!$technician) {
                throw new Exception("Please select a valid active technician.");
            }

            // Prevent assigning the same technician again
            if ((int)$incident['assigned_to'] === $technician_id) {
                throw new Exception("This incident is already assigned to the selected technician.");
            }

            $old_status = $incident['status'];
            $new_status = "Assigned";
            $admin_id = (int) $_SESSION['user_id'];

            $remarks = "Technician assigned by administrator.";

            // Update incident assignment and status
            $updateStmt = $conn->prepare(
                "UPDATE incidents
                 SET assigned_to = ?,
                     status = ?
                 WHERE incident_id = ?"
            );

            $updateStmt->bind_param(
                "isi",
                $technician_id,
                $new_status,
                $incident_id
            );

            if (!$updateStmt->execute()) {
                throw new Exception("Failed to assign technician.");
            }

            $updateStmt->close();

            // Record status history
            $historyStmt = $conn->prepare(
                "INSERT INTO incident_status_history
                 (incident_id, changed_by, old_status, new_status, remarks)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $historyStmt->bind_param(
                "iisss",
                $incident_id,
                $admin_id,
                $old_status,
                $new_status,
                $remarks
            );

            if (!$historyStmt->execute()) {
                throw new Exception("Failed to save incident history.");
            }

            $historyStmt->close();

            $conn->commit();

            $success = "Technician assigned successfully! Incident status is now Assigned.";

        } catch (Exception $e) {

            $conn->rollback();
            $error = $e->getMessage();

        }
    }
}

// Get incidents
$incidents = [];

$incidentList = $conn->query(
    "SELECT
        i.incident_id,
        i.title,
        i.status,
        i.location,
        p.priority_name,
        c.category_name,
        u.full_name AS technician_name

     FROM incidents i

     JOIN priorities p
        ON i.priority_id = p.priority_id

     JOIN incident_categories c
        ON i.category_id = c.category_id

     LEFT JOIN users u
        ON i.assigned_to = u.user_id

     ORDER BY i.created_at DESC"
);

if ($incidentList) {
    while ($row = $incidentList->fetch_assoc()) {
        $incidents[] = $row;
    }
}

// Get active technicians
$technicians = [];

$technicianList = $conn->query(
    "SELECT user_id, full_name, email
     FROM users
     WHERE role = 'technician'
     AND is_active = 1
     ORDER BY full_name"
);

if ($technicianList) {
    while ($row = $technicianList->fetch_assoc()) {
        $technicians[] = $row;
    }
}

// Status CSS class
function getAssignStatusClass($status) {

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

    <title>Assign Incident - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .assignment-card {
            margin-bottom: 25px;
        }

        .assignment-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            align-items: end;
        }

        .assignment-info {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #1e40af;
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

        .status-hold {
            background: #ffedd5;
            color: #9a3412;
        }

        .table-container {
            overflow-x: auto;
        }

        .assignment-table td {
            white-space: nowrap;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        @media (max-width: 600px) {

            .assignment-form {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>

<main class="container">

    <h1 class="page-title">Assign Incident to Technician</h1>

    <p style="color:#64748b; margin-bottom:20px;">
        Assign incidents to available IT technicians and track their work.
    </p>

    <!-- Success / Error Messages -->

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

    <!-- Assignment Form -->

    <section class="card assignment-card">

        <h3>Technician Assignment Form</h3>

        <div class="assignment-info">

            <strong>Instructions:</strong>

            Select an incident and an active technician.
            After assignment, the incident status will automatically change to Assigned.

        </div>

        <?php if (count($incidents) > 0 && count($technicians) > 0): ?>

            <form method="POST" action="assign_incident.php">

                <div class="assignment-form">

                    <div>

                        <label for="incident_id">
                            Select Incident
                        </label>

                        <select
                            name="incident_id"
                            id="incident_id"
                            required
                        >

                            <option value="">
                                -- Select Incident --
                            </option>

                            <?php foreach ($incidents as $incident): ?>

                                <option
                                    value="<?php echo (int)$incident['incident_id']; ?>"
                                    <?php echo (
                                        isset($_POST['incident_id']) &&
                                        (int)$_POST['incident_id'] === (int)$incident['incident_id']
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?php
                                    echo "ID #" .
                                        (int)$incident['incident_id'] .
                                        " - " .
                                        htmlspecialchars($incident['title']);
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label for="technician_id">
                            Select Technician
                        </label>

                        <select
                            name="technician_id"
                            id="technician_id"
                            required
                        >

                            <option value="">
                                -- Select Technician --
                            </option>

                            <?php foreach ($technicians as $technician): ?>

                                <option
                                    value="<?php echo (int)$technician['user_id']; ?>"
                                    <?php echo (
                                        isset($_POST['technician_id']) &&
                                        (int)$_POST['technician_id'] === (int)$technician['user_id']
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?php
                                    echo htmlspecialchars($technician['full_name']) .
                                        " (" .
                                        htmlspecialchars($technician['email']) .
                                        ")";
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <button type="submit" class="btn">
                            Assign Technician
                        </button>

                    </div>

                </div>

            </form>

        <?php elseif (count($incidents) === 0): ?>

            <p class="empty-message">
                No incidents are available for assignment.
            </p>

        <?php else: ?>

            <p class="empty-message">
                No active technicians found. Please add an active technician first.
            </p>

        <?php endif; ?>

    </section>

    <!-- Incident Assignment List -->

    <section class="card">

        <h3>Incident Assignment List</h3>

        <p style="color:#64748b; margin-bottom:15px;">
            Overview of all incidents and their current technician assignments.
        </p>

        <?php if (count($incidents) > 0): ?>

            <div class="table-container">

                <table class="assignment-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Incident Title</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Location</th>
                            <th>Assigned Technician</th>
                            <th>Status</th>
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
                                    <?php echo htmlspecialchars($incident['location']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['technician_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo getAssignStatusClass($incident['status']); ?>">

                                        <?php echo htmlspecialchars($incident['status']); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="empty-message">
                No incidents found.
            </p>

        <?php endif; ?>

    </section>

</main>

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

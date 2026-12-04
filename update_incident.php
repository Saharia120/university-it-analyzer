
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// Only Admin and Technician can update incidents
if (!in_array($role, ['admin', 'technician'], true)) {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";

// Allowed status options
$allowedStatuses = [
    'In Progress',
    'On Hold',
    'Resolved',
    'Closed'
];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $incident_id = (int) ($_POST['incident_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if ($incident_id <= 0) {

        $error = "Please select an incident.";

    } elseif (!in_array($new_status, $allowedStatuses, true)) {

        $error = "Please select a valid status.";

    } elseif ($remarks === '') {

        $error = "Please enter work remarks before updating the incident.";

    } else {

        try {

            $conn->begin_transaction();

            // Get incident and verify technician access
            $incidentSql = "
                SELECT incident_id, title, status, assigned_to
                FROM incidents
                WHERE incident_id = ?
            ";

            if ($role === 'technician') {
                $incidentSql .= " AND assigned_to = ?";
            }

            $incidentSql .= " FOR UPDATE";

            $incidentStmt = $conn->prepare($incidentSql);

            if ($role === 'technician') {
                $incidentStmt->bind_param(
                    "ii",
                    $incident_id,
                    $user_id
                );
            } else {
                $incidentStmt->bind_param(
                    "i",
                    $incident_id
                );
            }

            $incidentStmt->execute();

            $incidentResult = $incidentStmt->get_result();
            $incident = $incidentResult->fetch_assoc();

            $incidentStmt->close();

            if (!$incident) {
                throw new Exception(
                    "Incident not found or you are not authorized to update it."
                );
            }

            $old_status = $incident['status'];

            if ($old_status === $new_status) {
                throw new Exception(
                    "The incident already has this status. Please select a different status."
                );
            }

            // Update incident status
            if ($new_status === 'Resolved') {

                $updateStmt = $conn->prepare(
                    "UPDATE incidents
                     SET status = ?,
                         resolved_at = NOW()
                     WHERE incident_id = ?"
                );

            } else {

                $updateStmt = $conn->prepare(
                    "UPDATE incidents
                     SET status = ?
                     WHERE incident_id = ?"
                );

            }

            $updateStmt->bind_param(
                "si",
                $new_status,
                $incident_id
            );

            if (!$updateStmt->execute()) {
                throw new Exception("Failed to update incident status.");
            }

            $updateStmt->close();

            // Save status history
            $historyStmt = $conn->prepare(
                "INSERT INTO incident_status_history
                 (incident_id, changed_by, old_status, new_status, remarks)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $historyStmt->bind_param(
                "iisss",
                $incident_id,
                $user_id,
                $old_status,
                $new_status,
                $remarks
            );

            if (!$historyStmt->execute()) {
                throw new Exception("Failed to save incident status history.");
            }

            $historyStmt->close();

            $conn->commit();

            $success = "Incident status updated successfully!";

        } catch (Exception $e) {

            $conn->rollback();
            $error = $e->getMessage();

        }
    }
}

// Get incidents according to user role
$incidents = [];

$incidentSql = "
    SELECT
        i.incident_id,
        i.title,
        i.status,
        i.location,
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
";

if ($role === 'technician') {
    $incidentSql .= " WHERE i.assigned_to = ?";
}

$incidentSql .= " ORDER BY i.created_at DESC";

$incidentStmt = $conn->prepare($incidentSql);

if ($role === 'technician') {
    $incidentStmt->bind_param("i", $user_id);
}

$incidentStmt->execute();

$incidentResult = $incidentStmt->get_result();

while ($row = $incidentResult->fetch_assoc()) {
    $incidents[] = $row;
}

$incidentStmt->close();

// Status CSS class
function getUpdateIncidentStatusClass($status) {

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

    <title>Update Incident Status - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .update-card {
            margin-bottom: 25px;
        }

        .update-info {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #1e40af;
        }

        .update-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            align-items: end;
        }

        .remarks-field {
            grid-column: 1 / -1;
        }

        .remarks-field textarea {
            min-height: 110px;
            resize: vertical;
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

        .incident-table td {
            white-space: nowrap;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        @media (max-width: 600px) {

            .update-form {
                grid-template-columns: 1fr;
            }

            .remarks-field {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>

<main class="container">

    <h1 class="page-title">Update Incident Status</h1>

    <p style="color:#64748b; margin-bottom:20px;">
        Update incident progress and record the work performed.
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

    <!-- Update Form -->

    <section class="card update-card">

        <h3>Incident Status Update Form</h3>

        <div class="update-info">

            <strong>Instructions:</strong>

            Select an incident, choose its new status and enter work remarks.
            The status change will automatically be saved in Incident Status History.

        </div>

        <?php if (count($incidents) > 0): ?>

            <form method="POST" action="update_incident.php">

                <div class="update-form">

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
                                        htmlspecialchars($incident['title']) .
                                        " (" .
                                        htmlspecialchars($incident['status']) .
                                        ")";
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label for="status">
                            New Status
                        </label>

                        <select
                            name="status"
                            id="status"
                            required
                        >

                            <option value="">
                                -- Select New Status --
                            </option>

                            <?php foreach ($allowedStatuses as $item): ?>

                                <option
                                    value="<?php echo htmlspecialchars($item); ?>"
                                    <?php echo (
                                        isset($_POST['status']) &&
                                        $_POST['status'] === $item
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?php echo htmlspecialchars($item); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="remarks-field">

                        <label for="remarks">
                            Work Remarks
                        </label>

                        <textarea
                            name="remarks"
                            id="remarks"
                            placeholder="Describe the work performed or reason for status change..."
                            required
                        ><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>

                    </div>

                    <div>

                        <button type="submit" class="btn">
                            Update Incident Status
                        </button>

                    </div>

                </div>

            </form>

        <?php else: ?>

            <p class="empty-message">
                No incidents are available for you to update.
            </p>

        <?php endif; ?>

    </section>

    <!-- Incident List -->

    <section class="card">

        <h3>Incident List</h3>

        <p style="color:#64748b; margin-bottom:15px;">
            Current incident information and status overview.
        </p>

        <?php if (count($incidents) > 0): ?>

            <div class="table-container">

                <table class="incident-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Incident Title</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Reporter</th>
                            <th>Technician</th>
                            <th>Location</th>
                            <th>Current Status</th>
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

                                    <span class="status <?php echo getUpdateIncidentStatusClass($incident['status']); ?>">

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

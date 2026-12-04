
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';


// Only Admin and Technician can add incident logs
if (!in_array($role, ['admin', 'technician'], true)) {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";


// Handle work log submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $incident_id = (int) ($_POST['incident_id'] ?? 0);
    $work_note = trim($_POST['work_note'] ?? '');
    $time_spent = (int) ($_POST['time_spent_minutes'] ?? 0);

    if ($incident_id <= 0) {

        $error = "Please select an incident.";

    } elseif ($work_note === '') {

        $error = "Please enter the work details.";

    } elseif (strlen($work_note) > 5000) {

        $error = "Work details must not exceed 5000 characters.";

    } elseif ($time_spent <= 0 || $time_spent > 1440) {

        $error = "Please enter a valid time between 1 and 1440 minutes.";

    } else {

        // Verify incident access
        if ($role === 'technician') {

            $checkStmt = $conn->prepare(
                "SELECT incident_id
                 FROM incidents
                 WHERE incident_id = ?
                 AND assigned_to = ?"
            );

            $checkStmt->bind_param(
                "ii",
                $incident_id,
                $user_id
            );

        } else {

            $checkStmt = $conn->prepare(
                "SELECT incident_id
                 FROM incidents
                 WHERE incident_id = ?"
            );

            $checkStmt->bind_param(
                "i",
                $incident_id
            );

        }

        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {

            $error = "Incident not found or you are not authorized to add a work log.";

        } else {

            // Insert work log
            $logStmt = $conn->prepare(
                "INSERT INTO incident_logs
                 (incident_id, user_id, work_note, time_spent_minutes)
                 VALUES (?, ?, ?, ?)"
            );

            $logStmt->bind_param(
                "iisi",
                $incident_id,
                $user_id,
                $work_note,
                $time_spent
            );

            if ($logStmt->execute()) {

                $success = "Incident work log added successfully!";

            } else {

                $error = "Failed to save incident work log.";

            }

            $logStmt->close();

        }

        $checkStmt->close();

    }

}


// Get incidents according to user role
$incidents = [];

$incidentSql = "
    SELECT
        i.incident_id,
        i.title,
        i.location,
        i.status,
        c.category_name,
        p.priority_name,
        technician.full_name AS technician_name

    FROM incidents i

    JOIN incident_categories c
        ON i.category_id = c.category_id

    JOIN priorities p
        ON i.priority_id = p.priority_id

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
function getIncidentLogStatusClass($status) {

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

    <title>Add Incident Work Log - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .log-card {
            margin-bottom: 25px;
        }

        .log-info {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #1e40af;
        }

        .log-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            align-items: end;
        }

        .work-note-field {
            grid-column: 1 / -1;
        }

        .work-note-field textarea {
            min-height: 130px;
            resize: vertical;
        }

        .table-container {
            overflow-x: auto;
        }

        .incident-table td {
            white-space: nowrap;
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

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        .time-hint {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        @media (max-width: 600px) {

            .log-form {
                grid-template-columns: 1fr;
            }

            .work-note-field {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>


<main class="container">

    <h1 class="page-title">Add Incident Work Log</h1>

    <p style="color:#64748b; margin-bottom:20px;">
        Record the work performed and time spent on an IT incident.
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


    <!-- Work Log Form -->

    <section class="card log-card">

        <h3>Incident Work Log Form</h3>

        <div class="log-info">

            <strong>Instructions:</strong>

            Select an incident, describe the work performed and enter the
            time spent in minutes. Your work log will be saved in the system.

        </div>


        <?php if (count($incidents) > 0): ?>

            <form method="POST" action="add_incident_log.php">

                <div class="log-form">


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

                        <label for="time_spent_minutes">
                            Time Spent (Minutes)
                        </label>

                        <input
                            type="number"
                            name="time_spent_minutes"
                            id="time_spent_minutes"
                            min="1"
                            max="1440"
                            value="<?php echo htmlspecialchars($_POST['time_spent_minutes'] ?? ''); ?>"
                            placeholder="Example: 30"
                            required
                        >

                        <p class="time-hint">
                            Enter time between 1 and 1440 minutes.
                        </p>

                    </div>


                    <div class="work-note-field">

                        <label for="work_note">
                            Work Details / Notes
                        </label>

                        <textarea
                            name="work_note"
                            id="work_note"
                            maxlength="5000"
                            placeholder="Describe the troubleshooting, repair or other work performed..."
                            required
                        ><?php echo htmlspecialchars($_POST['work_note'] ?? ''); ?></textarea>

                    </div>


                    <div>

                        <button type="submit" class="btn">
                            Save Incident Work Log
                        </button>

                    </div>


                </div>

            </form>

        <?php else: ?>

            <p class="empty-message">
                No incidents are available for you to add work logs.
            </p>

        <?php endif; ?>

    </section>


    <!-- Incident List -->

    <section class="card">

        <h3>Available Incidents</h3>

        <p style="color:#64748b; margin-bottom:15px;">
            Review incident information before adding a work log.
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
                                    <?php echo htmlspecialchars($incident['technician_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($incident['location']); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo getIncidentLogStatusClass($incident['status']); ?>">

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


<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';


// Only Admin and Technician can add service request logs
if (!in_array($role, ['admin', 'technician'], true)) {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";


// Handle work log submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $request_id = (int) ($_POST['request_id'] ?? 0);
    $work_note = trim($_POST['work_note'] ?? '');
    $time_spent = (int) ($_POST['time_spent_minutes'] ?? 0);

    if ($request_id <= 0) {

        $error = "Please select a service request.";

    } elseif ($work_note === '') {

        $error = "Please enter the work details.";

    } elseif (strlen($work_note) > 5000) {

        $error = "Work details must not exceed 5000 characters.";

    } elseif ($time_spent <= 0 || $time_spent > 1440) {

        $error = "Please enter a valid time between 1 and 1440 minutes.";

    } else {

        // Verify service request access
        if ($role === 'technician') {

            $checkStmt = $conn->prepare(
                "SELECT request_id
                 FROM service_requests
                 WHERE request_id = ?
                 AND assigned_to = ?"
            );

            $checkStmt->bind_param(
                "ii",
                $request_id,
                $user_id
            );

        } else {

            $checkStmt = $conn->prepare(
                "SELECT request_id
                 FROM service_requests
                 WHERE request_id = ?"
            );

            $checkStmt->bind_param(
                "i",
                $request_id
            );

        }

        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {

            $error = "Service request not found or you are not authorized to add a work log.";

        } else {

            // Insert work log
            $logStmt = $conn->prepare(
                "INSERT INTO service_request_logs
                 (request_id, user_id, work_note, time_spent_minutes)
                 VALUES (?, ?, ?, ?)"
            );

            $logStmt->bind_param(
                "iisi",
                $request_id,
                $user_id,
                $work_note,
                $time_spent
            );

            if ($logStmt->execute()) {

                $success = "Service request work log added successfully!";

            } else {

                $error = "Failed to save service request work log.";

            }

            $logStmt->close();

        }

        $checkStmt->close();

    }

}


// Get service requests according to user role
$requests = [];

$requestSql = "
    SELECT
        sr.request_id,
        sr.title,
        sr.request_type,
        sr.location,
        sr.status,
        p.priority_name,
        technician.full_name AS technician_name

    FROM service_requests sr

    JOIN priorities p
        ON sr.priority_id = p.priority_id

    LEFT JOIN users technician
        ON sr.assigned_to = technician.user_id
";

if ($role === 'technician') {
    $requestSql .= " WHERE sr.assigned_to = ?";
}

$requestSql .= " ORDER BY sr.created_at DESC";


$requestStmt = $conn->prepare($requestSql);

if ($role === 'technician') {
    $requestStmt->bind_param("i", $user_id);
}

$requestStmt->execute();

$requestResult = $requestStmt->get_result();

while ($row = $requestResult->fetch_assoc()) {
    $requests[] = $row;
}

$requestStmt->close();


// Status CSS class
function getServiceRequestLogStatusClass($status) {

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

    <title>Add Service Request Work Log - University IT Analyzer</title>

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

        .request-table td {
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

    <h1 class="page-title">Add Service Request Work Log</h1>

    <p style="color:#64748b; margin-bottom:20px;">
        Record the work performed and time spent on a service request.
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

        <h3>Service Request Work Log Form</h3>

        <div class="log-info">

            <strong>Instructions:</strong>

            Select a service request, describe the work performed and enter the
            time spent in minutes. Your work log will be saved in the system.

        </div>


        <?php if (count($requests) > 0): ?>

            <form method="POST" action="add_service_request_log.php">

                <div class="log-form">


                    <div>

                        <label for="request_id">
                            Select Service Request
                        </label>

                        <select
                            name="request_id"
                            id="request_id"
                            required
                        >

                            <option value="">
                                -- Select Service Request --
                            </option>

                            <?php foreach ($requests as $request): ?>

                                <option
                                    value="<?php echo (int)$request['request_id']; ?>"
                                    <?php echo (
                                        isset($_POST['request_id']) &&
                                        (int)$_POST['request_id'] === (int)$request['request_id']
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?php
                                    echo "ID #" .
                                        (int)$request['request_id'] .
                                        " - " .
                                        htmlspecialchars($request['title']) .
                                        " (" .
                                        htmlspecialchars($request['status']) .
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
                            placeholder="Describe the installation, configuration or other work performed..."
                            required
                        ><?php echo htmlspecialchars($_POST['work_note'] ?? ''); ?></textarea>

                    </div>


                    <div>

                        <button type="submit" class="btn">
                            Save Service Request Work Log
                        </button>

                    </div>


                </div>

            </form>

        <?php else: ?>

            <p class="empty-message">
                No service requests are available for you to add work logs.
            </p>

        <?php endif; ?>

    </section>


    <!-- Service Request List -->

    <section class="card">

        <h3>Available Service Requests</h3>

        <p style="color:#64748b; margin-bottom:15px;">
            Review service request information before adding a work log.
        </p>


        <?php if (count($requests) > 0): ?>

            <div class="table-container">

                <table class="request-table">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Request Title</th>
                            <th>Request Type</th>
                            <th>Priority</th>
                            <th>Technician</th>
                            <th>Location</th>
                            <th>Current Status</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($requests as $request): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$request['request_id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['title']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['request_type']); ?>
                                </td>

                                <td>

                                    <span class="priority-label priority-<?php echo strtolower(htmlspecialchars($request['priority_name'])); ?>">

                                        <?php echo htmlspecialchars($request['priority_name']); ?>

                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['technician_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['location']); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo getServiceRequestLogStatusClass($request['status']); ?>">

                                        <?php echo htmlspecialchars($request['status']); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="empty-message">
                No service requests found.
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

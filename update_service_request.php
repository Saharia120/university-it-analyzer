
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';


// Only Admin and Technician can update service requests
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

    $request_id = (int) ($_POST['request_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if ($request_id <= 0) {

        $error = "Please select a service request.";

    } elseif (!in_array($new_status, $allowedStatuses, true)) {

        $error = "Please select a valid status.";

    } elseif ($remarks === '') {

        $error = "Please enter work remarks before updating the service request.";

    } else {

        try {

            $conn->begin_transaction();

            // Get service request and verify technician access
            $requestSql = "
                SELECT request_id, title, status, assigned_to
                FROM service_requests
                WHERE request_id = ?
            ";

            if ($role === 'technician') {
                $requestSql .= " AND assigned_to = ?";
            }

            $requestSql .= " FOR UPDATE";

            $requestStmt = $conn->prepare($requestSql);

            if ($role === 'technician') {

                $requestStmt->bind_param(
                    "ii",
                    $request_id,
                    $user_id
                );

            } else {

                $requestStmt->bind_param(
                    "i",
                    $request_id
                );

            }

            $requestStmt->execute();

            $requestResult = $requestStmt->get_result();
            $request = $requestResult->fetch_assoc();

            $requestStmt->close();


            if (!$request) {

                throw new Exception(
                    "Service request not found or you are not authorized to update it."
                );

            }


            $old_status = $request['status'];

            if ($old_status === $new_status) {

                throw new Exception(
                    "The service request already has this status. Please select a different status."
                );

            }


            // Update service request status
            if ($new_status === 'Resolved') {

                $updateStmt = $conn->prepare(
                    "UPDATE service_requests
                     SET status = ?,
                         resolved_at = NOW()
                     WHERE request_id = ?"
                );

            } else {

                $updateStmt = $conn->prepare(
                    "UPDATE service_requests
                     SET status = ?
                     WHERE request_id = ?"
                );

            }

            $updateStmt->bind_param(
                "si",
                $new_status,
                $request_id
            );

            if (!$updateStmt->execute()) {

                throw new Exception(
                    "Failed to update service request status."
                );

            }

            $updateStmt->close();


            // Save status history
            $historyStmt = $conn->prepare(
                "INSERT INTO service_status_history
                 (request_id, changed_by, old_status, new_status, remarks)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $historyStmt->bind_param(
                "iisss",
                $request_id,
                $user_id,
                $old_status,
                $new_status,
                $remarks
            );

            if (!$historyStmt->execute()) {

                throw new Exception(
                    "Failed to save service request status history."
                );

            }

            $historyStmt->close();


            $conn->commit();

            $success = "Service request status updated successfully!";

        } catch (Exception $e) {

            $conn->rollback();
            $error = $e->getMessage();

        }

    }

}


// Get service requests according to user role
$requests = [];

$requestSql = "
    SELECT
        sr.request_id,
        sr.title,
        sr.request_type,
        sr.status,
        sr.location,
        sr.created_at,
        p.priority_name,
        requester.full_name AS requester_name,
        technician.full_name AS technician_name

    FROM service_requests sr

    JOIN priorities p
        ON sr.priority_id = p.priority_id

    JOIN users requester
        ON sr.requester_id = requester.user_id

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
function getUpdateServiceStatusClass($status) {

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

    <title>Update Service Request - University IT Analyzer</title>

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

        .request-table td {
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

    <h1 class="page-title">Update Service Request Status</h1>

    <p style="color:#64748b; margin-bottom:20px;">
        Update service request progress and record the work performed.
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

        <h3>Service Request Status Update Form</h3>

        <div class="update-info">

            <strong>Instructions:</strong>

            Select a service request, choose its new status and enter work remarks.
            The status change will automatically be saved in Service Request Status History.

        </div>


        <?php if (count($requests) > 0): ?>

            <form method="POST" action="update_service_request.php">

                <div class="update-form">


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
                            Update Service Request Status
                        </button>

                    </div>


                </div>

            </form>

        <?php else: ?>

            <p class="empty-message">
                No service requests are available for you to update.
            </p>

        <?php endif; ?>

    </section>


    <!-- Service Request List -->

    <section class="card">

        <h3>Service Request List</h3>

        <p style="color:#64748b; margin-bottom:15px;">
            Current service request information and status overview.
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
                            <th>Requester</th>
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
                                    <?php echo htmlspecialchars($request['requester_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['technician_name'] ?? 'Not Assigned'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['location']); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo getUpdateServiceStatusClass($request['status']); ?>">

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

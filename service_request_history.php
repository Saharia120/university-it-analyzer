```php
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

// Admin access only
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$request_id || $request_id <= 0) {
    die("Invalid service request ID.");
}


// Fetch service request details
$requestStmt = $conn->prepare("
    SELECT
        sr.request_id,
        sr.title,
        sr.request_type,
        sr.description,
        sr.location,
        sr.status,
        sr.created_at,
        sr.updated_at,
        sr.resolved_at,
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
    WHERE sr.request_id = ?
");

$requestStmt->bind_param("i", $request_id);
$requestStmt->execute();

$requestResult = $requestStmt->get_result();

if ($requestResult->num_rows === 0) {
    die("Service request not found.");
}

$request = $requestResult->fetch_assoc();
$requestStmt->close();


// Fetch service request status history
$historyStmt = $conn->prepare("
    SELECT
        h.old_status,
        h.new_status,
        h.remarks,
        h.changed_at,
        u.full_name AS changed_by_name
    FROM service_status_history h
    JOIN users u
        ON h.changed_by = u.user_id
    WHERE h.request_id = ?
    ORDER BY h.changed_at DESC
");

$historyStmt->bind_param("i", $request_id);
$historyStmt->execute();

$historyResult = $historyStmt->get_result();

$statusHistory = [];

while ($row = $historyResult->fetch_assoc()) {
    $statusHistory[] = $row;
}

$historyStmt->close();


// Fetch service request work logs
$logsStmt = $conn->prepare("
    SELECT
        l.work_note,
        l.time_spent_minutes,
        l.created_at,
        u.full_name AS logged_by_name,
        u.role AS logged_by_role
    FROM service_request_logs l
    JOIN users u
        ON l.user_id = u.user_id
    WHERE l.request_id = ?
    ORDER BY l.created_at DESC
");

$logsStmt->bind_param("i", $request_id);
$logsStmt->execute();

$logsResult = $logsStmt->get_result();

$workLogs = [];
$totalMinutes = 0;

while ($row = $logsResult->fetch_assoc()) {
    $workLogs[] = $row;
    $totalMinutes += (int)$row['time_spent_minutes'];
}

$logsStmt->close();


// Status CSS class
function serviceHistoryStatusClass($status) {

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


// Priority CSS class
function serviceHistoryPriorityClass($priority) {

    switch (strtolower($priority)) {

        case 'critical':
            return 'priority-critical';

        case 'high':
            return 'priority-high';

        case 'medium':
            return 'priority-medium';

        case 'low':
            return 'priority-low';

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

    <title>Service Request History - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .section-card {
            margin-bottom: 25px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-top: 20px;
        }

        .detail-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
        }

        .detail-label {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .detail-value {
            color: #1e293b;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .description-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 16px;
            border-radius: 8px;
            margin-top: 20px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .description-box h4 {
            margin-bottom: 8px;
        }

        .priority-label {
            font-weight: 700;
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

        .history-table td,
        .logs-table td {
            vertical-align: top;
        }

        .remarks-cell,
        .work-note-cell {
            min-width: 250px;
            white-space: normal;
            line-height: 1.6;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #64748b;
            background: #f8fafc;
            border-radius: 8px;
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

        @media (max-width: 600px) {

            .details-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>

<main class="container">

    <!-- Navigation -->

    <div class="top-navigation">

        <a href="dashboard.php" class="btn">
            Back to Dashboard
        </a>

        <a href="service_requests.php" class="btn">
            Service Request Management
        </a>

        <a href="assign_service_request.php" class="btn">
            Service Request Assignment
        </a>

    </div>


    <h1 class="page-title">Service Request History</h1>

    <p style="color:#64748b; margin-bottom:22px;">
        Review service request details, status changes and technician work logs.
    </p>


    <!-- Summary -->

    <div class="summary-grid">

        <div class="summary-item">

            <h3><?php echo count($statusHistory); ?></h3>

            <p>Total Status Changes</p>

        </div>


        <div class="summary-item">

            <h3><?php echo count($workLogs); ?></h3>

            <p>Total Work Logs</p>

        </div>


        <div class="summary-item">

            <h3><?php echo $totalMinutes; ?></h3>

            <p>Total Time Spent (Minutes)</p>

        </div>

    </div>


    <!-- Service Request Details -->

    <section class="card section-card">

        <h3>Service Request Details</h3>

        <div class="details-grid">

            <div class="detail-item">

                <div class="detail-label">Service Request ID</div>

                <div class="detail-value">
                    #<?php echo (int)$request['request_id']; ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Request Title</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['title']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Request Type</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['request_type']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Priority</div>

                <div class="detail-value priority-label <?php echo serviceHistoryPriorityClass($request['priority_name']); ?>">
                    <?php echo htmlspecialchars($request['priority_name']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Requester</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['requester_name']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Assigned Technician</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['technician_name'] ?? 'Not Assigned'); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Location</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['location']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Current Status</div>

                <div class="detail-value">

                    <span class="status <?php echo serviceHistoryStatusClass($request['status']); ?>">
                        <?php echo htmlspecialchars($request['status']); ?>
                    </span>

                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Created At</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['created_at']); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Last Updated</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['updated_at'] ?? 'Not Updated'); ?>
                </div>

            </div>


            <div class="detail-item">

                <div class="detail-label">Resolved At</div>

                <div class="detail-value">
                    <?php echo htmlspecialchars($request['resolved_at'] ?? 'Not Resolved'); ?>
                </div>

            </div>

        </div>


        <div class="description-box">

            <h4>Service Request Description</h4>

            <?php echo nl2br(htmlspecialchars($request['description'])); ?>

        </div>

    </section>


    <!-- Status History -->

    <section class="card section-card">

        <h3>Service Request Status History</h3>

        <p style="color:#64748b; margin:8px 0 18px;">
            Complete record of service request status changes and remarks.
        </p>


        <?php if (count($statusHistory) > 0): ?>

            <div class="table-container">

                <table class="history-table">

                    <thead>

                        <tr>
                            <th>Old Status</th>
                            <th>New Status</th>
                            <th>Changed By</th>
                            <th>Remarks</th>
                            <th>Changed At</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($statusHistory as $history): ?>

                            <tr>

                                <td>

                                    <span class="status <?php echo serviceHistoryStatusClass($history['old_status']); ?>">
                                        <?php echo htmlspecialchars($history['old_status']); ?>
                                    </span>

                                </td>


                                <td>

                                    <span class="status <?php echo serviceHistoryStatusClass($history['new_status']); ?>">
                                        <?php echo htmlspecialchars($history['new_status']); ?>
                                    </span>

                                </td>


                                <td>
                                    <?php echo htmlspecialchars($history['changed_by_name']); ?>
                                </td>


                                <td class="remarks-cell">
                                    <?php echo nl2br(htmlspecialchars($history['remarks'] ?? 'No remarks')); ?>
                                </td>


                                <td>
                                    <?php echo htmlspecialchars($history['changed_at']); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">
                No status history is available for this service request yet.
            </div>

        <?php endif; ?>

    </section>


    <!-- Technician Work Logs -->

    <section class="card section-card">

        <h3>Technician Work Logs</h3>

        <p style="color:#64748b; margin:8px 0 18px;">
            Review all recorded work activities and time spent on this service request.
        </p>


        <?php if (count($workLogs) > 0): ?>

            <div class="table-container">

                <table class="logs-table">

                    <thead>

                        <tr>
                            <th>Work Details</th>
                            <th>Logged By</th>
                            <th>Role</th>
                            <th>Time Spent</th>
                            <th>Logged At</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($workLogs as $log): ?>

                            <tr>

                                <td class="work-note-cell">
                                    <?php echo nl2br(htmlspecialchars($log['work_note'])); ?>
                                </td>


                                <td>
                                    <?php echo htmlspecialchars($log['logged_by_name']); ?>
                                </td>


                                <td>
                                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $log['logged_by_role']))); ?>
                                </td>


                                <td>
                                    <strong>
                                        <?php echo (int)$log['time_spent_minutes']; ?> minutes
                                    </strong>
                                </td>


                                <td>
                                    <?php echo htmlspecialchars($log['created_at']); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">
                No work logs have been recorded for this service request yet.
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
```
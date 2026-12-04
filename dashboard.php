
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'staff_student';


function getStatusCounts($conn, $table, $role, $user_id) {

    $allowedTables = [
        'incidents' => ['reporter_id', 'assigned_to'],
        'service_requests' => ['requester_id', 'assigned_to']
    ];

    if (!isset($allowedTables[$table])) {
        return [];
    }

    $counts = [];
    $where = "";
    $parameter = 0;

    if ($role === 'technician') {
        $where = " WHERE assigned_to = ?";
        $parameter = $user_id;

    } elseif ($role === 'staff_student') {
        $column = $allowedTables[$table][0];
        $where = " WHERE $column = ?";
        $parameter = $user_id;
    }

    $sql = "SELECT status, COUNT(*) AS total
            FROM $table
            $where
            GROUP BY status";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return [];
    }

    if ($where !== "") {
        $stmt->bind_param("i", $parameter);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $counts[$row['status']] = (int) $row['total'];
    }

    $stmt->close();

    return $counts;
}


function getTotal($counts) {
    return array_sum($counts);
}


function getPending($counts) {

    $pending = 0;

    foreach ($counts as $status => $total) {

        if (!in_array($status, ['Resolved', 'Closed'])) {
            $pending += $total;
        }
    }

    return $pending;
}


// Get statistics

$incidentCounts = getStatusCounts(
    $conn,
    'incidents',
    $role,
    $user_id
);

$serviceCounts = getStatusCounts(
    $conn,
    'service_requests',
    $role,
    $user_id
);

$totalIncidents = getTotal($incidentCounts);
$totalServices = getTotal($serviceCounts);

$pendingIncidents = getPending($incidentCounts);
$pendingServices = getPending($serviceCounts);


// Chart data

$statuses = [
    'Open',
    'Assigned',
    'In Progress',
    'On Hold',
    'Resolved',
    'Closed'
];

$incidentChartData = [];
$serviceChartData = [];

foreach ($statuses as $status) {

    $incidentChartData[] = $incidentCounts[$status] ?? 0;
    $serviceChartData[] = $serviceCounts[$status] ?? 0;
}

$incidentTotal = array_sum($incidentChartData);
$serviceTotal = array_sum($serviceChartData);


// Get recent incident work logs

$recentIncidentLogs = [];

if (in_array($role, ['admin', 'technician'], true)) {

    $logSql = "
        SELECT
            il.log_id,
            il.incident_id,
            il.work_note,
            il.time_spent_minutes,
            il.created_at,
            i.title AS incident_title,
            u.full_name AS technician_name

        FROM incident_logs il

        INNER JOIN incidents i
            ON il.incident_id = i.incident_id

        INNER JOIN users u
            ON il.user_id = u.user_id
    ";

    if ($role === 'technician') {
        $logSql .= " WHERE il.user_id = ?";
    }

    $logSql .= " ORDER BY il.created_at DESC LIMIT 10";

    $logStmt = $conn->prepare($logSql);

    if ($logStmt) {

        if ($role === 'technician') {
            $logStmt->bind_param("i", $user_id);
        }

        if ($logStmt->execute()) {

            $logResult = $logStmt->get_result();

            while ($row = $logResult->fetch_assoc()) {
                $recentIncidentLogs[] = $row;
            }
        }

        $logStmt->close();
    }
}


// Get recent service request work logs

$recentServiceLogs = [];

if (in_array($role, ['admin', 'technician'], true)) {

    $serviceLogSql = "
        SELECT
            srl.log_id,
            srl.request_id,
            srl.work_note,
            srl.time_spent_minutes,
            srl.created_at,
            sr.title AS request_title,
            u.full_name AS technician_name

        FROM service_request_logs srl

        INNER JOIN service_requests sr
            ON srl.request_id = sr.request_id

        INNER JOIN users u
            ON srl.user_id = u.user_id
    ";

    if ($role === 'technician') {
        $serviceLogSql .= " WHERE srl.user_id = ?";
    }

    $serviceLogSql .= " ORDER BY srl.created_at DESC LIMIT 10";

    $serviceLogStmt = $conn->prepare($serviceLogSql);

    if ($serviceLogStmt) {

        if ($role === 'technician') {
            $serviceLogStmt->bind_param("i", $user_id);
        }

        if ($serviceLogStmt->execute()) {

            $serviceLogResult = $serviceLogStmt->get_result();

            while ($row = $serviceLogResult->fetch_assoc()) {
                $recentServiceLogs[] = $row;
            }
        }

        $serviceLogStmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        .recent-log-card {
            margin-top: 25px;
        }

        .recent-log-item {
            padding: 18px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-top: 15px;
            background: #ffffff;
        }

        .recent-log-title {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #1e293b;
        }

        .recent-log-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 12px;
            color: #64748b;
            font-size: 13px;
        }

        .recent-log-description {
            color: #475569;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .recent-log-time {
            display: inline-block;
            padding: 5px 10px;
            background: #dbeafe;
            color: #1d4ed8;
            border-radius: 5px;
            font-weight: 600;
        }

        .recent-log-empty {
            text-align: center;
            padding: 25px;
            color: #64748b;
        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>


<main class="container">

    <h1 class="page-title">Dashboard</h1>

    <p>
        Welcome back,
        <strong><?php echo htmlspecialchars($full_name); ?></strong>!
    </p>

    <br>


    <!-- Statistics Cards -->

    <section class="stats-grid">

        <div class="stat-card">
            <h3>Total Incidents</h3>
            <div class="number">
                <?php echo $totalIncidents; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Service Requests</h3>
            <div class="number">
                <?php echo $totalServices; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Pending Incidents</h3>
            <div class="number">
                <?php echo $pendingIncidents; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Pending Service Requests</h3>
            <div class="number">
                <?php echo $pendingServices; ?>
            </div>
        </div>

    </section>


    <!-- Quick Navigation -->

    <section class="card">

        <h3>Quick Navigation</h3>

        <?php if ($role === 'admin'): ?>

            <a href="incidents.php" class="btn">Manage Incidents</a>
            <a href="service_requests.php" class="btn">Manage Service Requests</a>
            <a href="assign_incident.php" class="btn">Assign Incidents</a>
            <a href="assign_service_request.php" class="btn">Assign Service Requests</a>
            <a href="admin/users.php" class="btn">User Management</a>
            <a href="admin/departments.php" class="btn">Departments</a>
            <a href="search_incidents.php" class="btn">Search Incidents</a>
            <a href="search_service_requests.php" class="btn">Search Service Requests</a>
            <a href="admin/reports.php" class="btn">Reports & Analytics</a>

        <?php elseif ($role === 'technician'): ?>

            <a href="incidents.php" class="btn">Assigned Incidents</a>
            <a href="service_requests.php" class="btn">Assigned Service Requests</a>
            <a href="update_incident.php" class="btn">Update Incident Status</a>
            <a href="update_service_request.php" class="btn">Update Service Request Status</a>
            <a href="add_incident_log.php" class="btn">Add Incident Work Log</a>
            <a href="add_service_request_log.php" class="btn">Add Service Request Work Log</a>

        <?php else: ?>

            <a href="incidents.php" class="btn">Submit / View Incidents</a>
            <a href="service_requests.php" class="btn">Submit / View Service Requests</a>
            <a href="search_incidents.php" class="btn">Search My Incidents</a>
            <a href="search_service_requests.php" class="btn">Search My Service Requests</a>

        <?php endif; ?>

    </section>


    <!-- Recent Incident Work Logs -->

    <?php if (in_array($role, ['admin', 'technician'], true)): ?>

        <section class="card recent-log-card">

            <h3>Recent Incident Work Logs</h3>

            <p style="color:#64748b; margin-top:8px;">
                View recently recorded incident work and time spent.
            </p>

            <?php if (count($recentIncidentLogs) > 0): ?>

                <?php foreach ($recentIncidentLogs as $log): ?>

                    <div class="recent-log-item">

                        <div class="recent-log-title">

                            <?php echo htmlspecialchars($log['incident_title']); ?>

                            <span style="color:#64748b; font-size:13px;">
                                (#<?php echo (int)$log['incident_id']; ?>)
                            </span>

                        </div>

                        <p class="recent-log-description">
                            <?php echo nl2br(htmlspecialchars($log['work_note'])); ?>
                        </p>

                        <div class="recent-log-meta">

                            <span>
                                Technician:
                                <strong>
                                    <?php echo htmlspecialchars($log['technician_name']); ?>
                                </strong>
                            </span>

                            <span class="recent-log-time">
                                <?php echo (int)$log['time_spent_minutes']; ?> Minutes
                            </span>

                            <span>
                                <?php
                                echo htmlspecialchars(
                                    date(
                                        'd M Y, h:i A',
                                        strtotime($log['created_at'])
                                    )
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="recent-log-empty">
                    No incident work logs available yet.
                </p>

            <?php endif; ?>

        </section>


        <!-- Recent Service Request Work Logs -->

        <section class="card recent-log-card">

            <h3>Recent Service Request Work Logs</h3>

            <p style="color:#64748b; margin-top:8px;">
                View recently recorded service request work and time spent.
            </p>

            <?php if (count($recentServiceLogs) > 0): ?>

                <?php foreach ($recentServiceLogs as $log): ?>

                    <div class="recent-log-item">

                        <div class="recent-log-title">

                            <?php echo htmlspecialchars($log['request_title']); ?>

                            <span style="color:#64748b; font-size:13px;">
                                (#<?php echo (int)$log['request_id']; ?>)
                            </span>

                        </div>

                        <p class="recent-log-description">
                            <?php echo nl2br(htmlspecialchars($log['work_note'])); ?>
                        </p>

                        <div class="recent-log-meta">

                            <span>
                                Technician:
                                <strong>
                                    <?php echo htmlspecialchars($log['technician_name']); ?>
                                </strong>
                            </span>

                            <span class="recent-log-time">
                                <?php echo (int)$log['time_spent_minutes']; ?> Minutes
                            </span>

                            <span>
                                <?php
                                echo htmlspecialchars(
                                    date(
                                        'd M Y, h:i A',
                                        strtotime($log['created_at'])
                                    )
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="recent-log-empty">
                    No service request work logs available yet.
                </p>

            <?php endif; ?>

        </section>

    <?php endif; ?>


    <!-- Charts -->

    <section class="chart-grid">

        <div class="chart-container">

            <h3>Incident Status Overview</h3>

            <?php if ($incidentTotal > 0): ?>

                <canvas id="incidentChart"></canvas>

            <?php else: ?>

                <p style="text-align:center; padding:50px 10px; color:#64748b;">
                    No data available yet
                </p>

            <?php endif; ?>

        </div>


        <div class="chart-container">

            <h3>Service Request Status Overview</h3>

            <?php if ($serviceTotal > 0): ?>

                <canvas id="serviceChart"></canvas>

            <?php else: ?>

                <p style="text-align:center; padding:50px 10px; color:#64748b;">
                    No data available yet
                </p>

            <?php endif; ?>

        </div>

    </section>

</main>


<script>

const statuses = <?php echo json_encode($statuses); ?>;

const incidentData = <?php echo json_encode($incidentChartData); ?>;

const serviceData = <?php echo json_encode($serviceChartData); ?>;

const chartColors = [
    '#3b82f6',
    '#8b5cf6',
    '#f59e0b',
    '#ef4444',
    '#10b981',
    '#64748b'
];


<?php if ($incidentTotal > 0): ?>

if (document.getElementById('incidentChart')) {

    new Chart(document.getElementById('incidentChart'), {

        type: 'doughnut',

        data: {
            labels: statuses,

            datasets: [{
                data: incidentData,
                backgroundColor: chartColors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: true,

            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }

    });

}

<?php endif; ?>


<?php if ($serviceTotal > 0): ?>

if (document.getElementById('serviceChart')) {

    new Chart(document.getElementById('serviceChart'), {

        type: 'doughnut',

        data: {
            labels: statuses,

            datasets: [{
                data: serviceData,
                backgroundColor: chartColors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: true,

            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }

    });

}

<?php endif; ?>

</script>

</body>
</html>

<?php
$conn->close();
?>

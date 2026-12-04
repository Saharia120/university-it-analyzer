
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


// Helper: fetch all rows
function fetchAllRows($conn, $sql) {
    $result = $conn->query($sql);
    $rows = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }

    return $rows;
}


// Helper: fetch one numeric value
function fetchNumber($conn, $sql) {
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_row();
        return (int)($row[0] ?? 0);
    }

    return 0;
}


// 1. INCIDENT STATISTICS

$totalIncidents = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incidents"
);

$openIncidents = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incidents WHERE status = 'Open'"
);

$pendingIncidents = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incidents
     WHERE status IN ('Open', 'Assigned', 'In Progress', 'On Hold')"
);

$resolvedIncidents = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incidents WHERE status = 'Resolved'"
);

$closedIncidents = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incidents WHERE status = 'Closed'"
);


// 2. SERVICE REQUEST STATISTICS

$totalServiceRequests = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_requests"
);

$openServiceRequests = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_requests WHERE status = 'Open'"
);

$pendingServiceRequests = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_requests
     WHERE status IN ('Open', 'Assigned', 'In Progress', 'On Hold')"
);

$resolvedServiceRequests = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_requests WHERE status = 'Resolved'"
);

$closedServiceRequests = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_requests WHERE status = 'Closed'"
);


// 3. TECHNICIAN STATISTICS

$activeTechnicians = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM users
     WHERE role = 'technician' AND is_active = 1"
);


// 4. INCIDENT STATUS BREAKDOWN

$incidentStatusData = fetchAllRows(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM incidents
     GROUP BY status
     ORDER BY FIELD(
        status,
        'Open',
        'Assigned',
        'In Progress',
        'On Hold',
        'Resolved',
        'Closed'
     )"
);


// 5. SERVICE REQUEST STATUS BREAKDOWN

$serviceStatusData = fetchAllRows(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM service_requests
     GROUP BY status
     ORDER BY FIELD(
        status,
        'Open',
        'Assigned',
        'In Progress',
        'On Hold',
        'Resolved',
        'Closed'
     )"
);


// 6. INCIDENT PRIORITY BREAKDOWN

$incidentPriorityData = fetchAllRows(
    $conn,
    "SELECT
        p.priority_name,
        COUNT(i.incident_id) AS total
     FROM priorities p
     LEFT JOIN incidents i
        ON p.priority_id = i.priority_id
     GROUP BY p.priority_id, p.priority_name, p.priority_level
     ORDER BY p.priority_level"
);


// 7. SERVICE REQUEST PRIORITY BREAKDOWN

$servicePriorityData = fetchAllRows(
    $conn,
    "SELECT
        p.priority_name,
        COUNT(s.request_id) AS total
     FROM priorities p
     LEFT JOIN service_requests s
        ON p.priority_id = s.priority_id
     GROUP BY p.priority_id, p.priority_name, p.priority_level
     ORDER BY p.priority_level"
);


// 8. CATEGORY-WISE INCIDENT ANALYSIS

$categoryData = fetchAllRows(
    $conn,
    "SELECT
        c.category_name,
        COUNT(i.incident_id) AS total
     FROM incident_categories c
     LEFT JOIN incidents i
        ON c.category_id = i.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY total DESC, c.category_name ASC"
);


// 9. TECHNICIAN WORKLOAD

$technicianData = fetchAllRows(
    $conn,
    "SELECT
        u.user_id,
        u.full_name,

        (
            SELECT COUNT(*)
            FROM incidents i
            WHERE i.assigned_to = u.user_id
        ) AS assigned_incidents,

        (
            SELECT COUNT(*)
            FROM service_requests s
            WHERE s.assigned_to = u.user_id
        ) AS assigned_requests,

        (
            SELECT COALESCE(SUM(il.time_spent_minutes), 0)
            FROM incident_logs il
            WHERE il.user_id = u.user_id
        ) AS incident_minutes,

        (
            SELECT COALESCE(SUM(sl.time_spent_minutes), 0)
            FROM service_request_logs sl
            WHERE sl.user_id = u.user_id
        ) AS service_minutes

     FROM users u
     WHERE u.role = 'technician'
     ORDER BY u.full_name ASC"
);


// 10. TOTAL WORK TIME

$totalIncidentMinutes = fetchNumber(
    $conn,
    "SELECT COALESCE(SUM(time_spent_minutes), 0)
     FROM incident_logs"
);

$totalServiceMinutes = fetchNumber(
    $conn,
    "SELECT COALESCE(SUM(time_spent_minutes), 0)
     FROM service_request_logs"
);

$totalWorkMinutes = $totalIncidentMinutes + $totalServiceMinutes;

$totalHours = intdiv($totalWorkMinutes, 60);
$remainingMinutes = $totalWorkMinutes % 60;


// 11. TOTAL LOG RECORDS

$totalIncidentLogs = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM incident_logs"
);

$totalServiceLogs = fetchNumber(
    $conn,
    "SELECT COUNT(*) FROM service_request_logs"
);

$totalWorkLogs = $totalIncidentLogs + $totalServiceLogs;


// 12. PREPARE CHART DATA

$incidentStatusLabels = [];
$incidentStatusValues = [];

foreach ($incidentStatusData as $row) {
    $incidentStatusLabels[] = $row['status'];
    $incidentStatusValues[] = (int)$row['total'];
}


$serviceStatusLabels = [];
$serviceStatusValues = [];

foreach ($serviceStatusData as $row) {
    $serviceStatusLabels[] = $row['status'];
    $serviceStatusValues[] = (int)$row['total'];
}


$priorityLabels = [];
$incidentPriorityValues = [];
$servicePriorityValues = [];

foreach ($incidentPriorityData as $row) {
    $priorityLabels[] = $row['priority_name'];
    $incidentPriorityValues[] = (int)$row['total'];
}

foreach ($servicePriorityData as $row) {
    $servicePriorityValues[] = (int)$row['total'];
}


$categoryLabels = [];
$categoryValues = [];

foreach ($categoryData as $row) {
    $categoryLabels[] = $row['category_name'];
    $categoryValues[] = (int)$row['total'];
}


$technicianLabels = [];
$technicianIncidentValues = [];
$technicianServiceValues = [];

foreach ($technicianData as $row) {
    $technicianLabels[] = $row['full_name'];
    $technicianIncidentValues[] = (int)$row['assigned_incidents'];
    $technicianServiceValues[] = (int)$row['assigned_requests'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports & Analytics - University IT Analyzer</title>

    <link rel="stylesheet" href="../assets/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        .report-section {
            margin-bottom: 28px;
        }

        .report-section-title {
            margin-bottom: 16px;
            color: #1e293b;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .report-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        }

        .report-card h3 {
            font-size: 28px;
            margin-bottom: 7px;
            color: #1d4ed8;
        }

        .report-card p {
            color: #64748b;
            font-size: 14px;
        }

        .report-card small {
            display: block;
            color: #94a3b8;
            margin-top: 8px;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 28px;
        }

        .chart-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 22px;
            min-width: 0;
        }

        .chart-card h3 {
            margin-bottom: 18px;
            color: #1e293b;
        }

        .chart-container {
            position: relative;
            height: 290px;
            width: 100%;
        }

        .table-container {
            overflow-x: auto;
        }

        .workload-table {
            min-width: 700px;
        }

        .workload-table td,
        .workload-table th {
            text-align: left;
        }

        .time-summary {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .time-summary h3 {
            font-size: 27px;
            color: #1d4ed8;
            margin-bottom: 6px;
        }

        .time-details {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            margin-top: 15px;
            color: #475569;
        }

        .time-details strong {
            color: #1e293b;
        }

        .count-label {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 700;
        }

        .empty-message {
            padding: 25px;
            text-align: center;
            color: #64748b;
            background: #f8fafc;
            border-radius: 8px;
        }

        @media (max-width: 800px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/../includes/header.php"; ?>

<main class="container">

    <h1 class="page-title">Reports & Analytics</h1>

    <p style="color:#64748b; margin-bottom:25px;">
        Monitor university IT incidents, service requests, technician workload and work time.
    </p>


    <!-- INCIDENT STATISTICS -->

    <section class="report-section">

        <h2 class="report-section-title">
            Incident Statistics
        </h2>

        <div class="report-grid">

            <div class="report-card">
                <h3><?php echo $totalIncidents; ?></h3>
                <p>Total Incidents</p>
            </div>

            <div class="report-card">
                <h3><?php echo $openIncidents; ?></h3>
                <p>Open Incidents</p>
            </div>

            <div class="report-card">
                <h3><?php echo $pendingIncidents; ?></h3>
                <p>Pending Incidents</p>
                <small>Open, Assigned, In Progress and On Hold</small>
            </div>

            <div class="report-card">
                <h3><?php echo $resolvedIncidents; ?></h3>
                <p>Resolved Incidents</p>
            </div>

            <div class="report-card">
                <h3><?php echo $closedIncidents; ?></h3>
                <p>Closed Incidents</p>
            </div>

        </div>

    </section>


    <!-- SERVICE REQUEST STATISTICS -->

    <section class="report-section">

        <h2 class="report-section-title">
            Service Request Statistics
        </h2>

        <div class="report-grid">

            <div class="report-card">
                <h3><?php echo $totalServiceRequests; ?></h3>
                <p>Total Service Requests</p>
            </div>

            <div class="report-card">
                <h3><?php echo $openServiceRequests; ?></h3>
                <p>Open Requests</p>
            </div>

            <div class="report-card">
                <h3><?php echo $pendingServiceRequests; ?></h3>
                <p>Pending Requests</p>
                <small>Open, Assigned, In Progress and On Hold</small>
            </div>

            <div class="report-card">
                <h3><?php echo $resolvedServiceRequests; ?></h3>
                <p>Resolved Requests</p>
            </div>

            <div class="report-card">
                <h3><?php echo $closedServiceRequests; ?></h3>
                <p>Closed Requests</p>
            </div>

        </div>

    </section>


    <!-- WORK TIME SUMMARY -->

    <section class="report-section">

        <h2 class="report-section-title">
            Work Time Analysis
        </h2>

        <div class="time-summary">

            <h3>
                <?php echo $totalHours; ?> Hours
                <?php echo $remainingMinutes; ?> Minutes
            </h3>

            <p>Total Recorded Work Time</p>

            <div class="time-details">

                <div>
                    <strong>Incident Work:</strong>
                    <?php echo $totalIncidentMinutes; ?> minutes
                </div>

                <div>
                    <strong>Service Request Work:</strong>
                    <?php echo $totalServiceMinutes; ?> minutes
                </div>

                <div>
                    <strong>Total Work Logs:</strong>
                    <?php echo $totalWorkLogs; ?>
                </div>

            </div>

        </div>

    </section>


    <!-- TECHNICIAN STATISTICS -->

    <section class="report-section">

        <h2 class="report-section-title">
            Technician Performance
        </h2>

        <div class="report-grid">

            <div class="report-card">
                <h3><?php echo $activeTechnicians; ?></h3>
                <p>Active Technicians</p>
            </div>

            <div class="report-card">
                <h3><?php echo count($technicianData); ?></h3>
                <p>Registered Technicians</p>
            </div>

            <div class="report-card">
                <h3><?php echo $totalWorkLogs; ?></h3>
                <p>Total Work Logs</p>
            </div>

        </div>


        <div class="card">

            <h3>Technician Workload Details</h3>

            <p style="color:#64748b; margin:8px 0 18px;">
                Assigned incidents, service requests and recorded work time for each technician.
            </p>

            <?php if (count($technicianData) > 0): ?>

                <div class="table-container">

                    <table class="workload-table">

                        <thead>
                            <tr>
                                <th>Technician</th>
                                <th>Assigned Incidents</th>
                                <th>Assigned Requests</th>
                                <th>Incident Work Time</th>
                                <th>Service Work Time</th>
                                <th>Total Work Time</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($technicianData as $technician): ?>

                                <?php
                                $incidentTime = (int)$technician['incident_minutes'];
                                $serviceTime = (int)$technician['service_minutes'];
                                $technicianTotal = $incidentTime + $serviceTime;
                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($technician['full_name']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="count-label">
                                            <?php echo (int)$technician['assigned_incidents']; ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="count-label">
                                            <?php echo (int)$technician['assigned_requests']; ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo $incidentTime; ?> min
                                    </td>

                                    <td>
                                        <?php echo $serviceTime; ?> min
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo $technicianTotal; ?> min
                                        </strong>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-message">
                    No technicians have been registered yet.
                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- CHARTS -->

    <section class="report-section">

        <h2 class="report-section-title">
            Visual Reports & Charts
        </h2>

        <div class="chart-grid">

            <div class="chart-card">
                <h3>Incident Status Analysis</h3>
                <div class="chart-container">
                    <canvas id="incidentStatusChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>Service Request Status Analysis</h3>
                <div class="chart-container">
                    <canvas id="serviceStatusChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>Incident Priority Analysis</h3>
                <div class="chart-container">
                    <canvas id="incidentPriorityChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>Service Request Priority Analysis</h3>
                <div class="chart-container">
                    <canvas id="servicePriorityChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>Category-wise Incident Analysis</h3>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>Technician Workload Analysis</h3>
                <div class="chart-container">
                    <canvas id="technicianChart"></canvas>
                </div>
            </div>

        </div>

    </section>


    <!-- CATEGORY TABLE -->

    <section class="report-section card">

        <h3>Incident Category Breakdown</h3>

        <p style="color:#64748b; margin:8px 0 18px;">
            Number of incidents reported under each category.
        </p>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Incidents</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($categoryData as $category): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </strong>
                            </td>

                            <td>
                                <span class="count-label">
                                    <?php echo (int)$category['total']; ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>


<!-- Footer -->

<footer class="footer">

    <p>University IT Incident & Service Log Analyzer</p>

    <p>
        &copy; <?php echo date('Y'); ?> All Rights Reserved.
    </p>

</footer>


<!-- Chart.js -->

<script>

const incidentStatusLabels =
    <?php echo json_encode($incidentStatusLabels); ?>;

const incidentStatusValues =
    <?php echo json_encode($incidentStatusValues); ?>;


const serviceStatusLabels =
    <?php echo json_encode($serviceStatusLabels); ?>;

const serviceStatusValues =
    <?php echo json_encode($serviceStatusValues); ?>;


const priorityLabels =
    <?php echo json_encode($priorityLabels); ?>;

const incidentPriorityValues =
    <?php echo json_encode($incidentPriorityValues); ?>;

const servicePriorityValues =
    <?php echo json_encode($servicePriorityValues); ?>;


const categoryLabels =
    <?php echo json_encode($categoryLabels); ?>;

const categoryValues =
    <?php echo json_encode($categoryValues); ?>;


const technicianLabels =
    <?php echo json_encode($technicianLabels); ?>;

const technicianIncidentValues =
    <?php echo json_encode($technicianIncidentValues); ?>;

const technicianServiceValues =
    <?php echo json_encode($technicianServiceValues); ?>;


const commonOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom'
        }
    }
};


// Incident Status Chart
new Chart(
    document.getElementById('incidentStatusChart'),
    {
        type: 'doughnut',
        data: {
            labels: incidentStatusLabels,
            datasets: [{
                data: incidentStatusValues
            }]
        },
        options: commonOptions
    }
);


// Service Request Status Chart
new Chart(
    document.getElementById('serviceStatusChart'),
    {
        type: 'doughnut',
        data: {
            labels: serviceStatusLabels,
            datasets: [{
                data: serviceStatusValues
            }]
        },
        options: commonOptions
    }
);


// Incident Priority Chart
new Chart(
    document.getElementById('incidentPriorityChart'),
    {
        type: 'bar',
        data: {
            labels: priorityLabels,
            datasets: [{
                label: 'Incidents',
                data: incidentPriorityValues
            }]
        },
        options: {
            ...commonOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);


// Service Request Priority Chart
new Chart(
    document.getElementById('servicePriorityChart'),
    {
        type: 'bar',
        data: {
            labels: priorityLabels,
            datasets: [{
                label: 'Service Requests',
                data: servicePriorityValues
            }]
        },
        options: {
            ...commonOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);


// Category Chart
new Chart(
    document.getElementById('categoryChart'),
    {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [{
                label: 'Total Incidents',
                data: categoryValues
            }]
        },
        options: {
            ...commonOptions,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);


// Technician Workload Chart
new Chart(
    document.getElementById('technicianChart'),
    {
        type: 'bar',
        data: {
            labels: technicianLabels,
            datasets: [
                {
                    label: 'Assigned Incidents',
                    data: technicianIncidentValues
                },
                {
                    label: 'Assigned Service Requests',
                    data: technicianServiceValues
                }
            ]
        },
        options: {
            ...commonOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);

</script>

</body>
</html>

<?php
$conn->close();
?>

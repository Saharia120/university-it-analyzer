
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';


// Get search filters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$priority = (int) ($_GET['priority'] ?? 0);


// Allowed statuses
$allowedStatuses = [
    'Open',
    'Assigned',
    'In Progress',
    'On Hold',
    'Resolved',
    'Closed'
];


// Get priorities
$priorities = [];

$priorityResult = $conn->query(
    "SELECT priority_id, priority_name
     FROM priorities
     ORDER BY priority_level"
);

if ($priorityResult) {
    while ($row = $priorityResult->fetch_assoc()) {
        $priorities[] = $row;
    }
}


// Build SQL conditions
$conditions = [];
$params = [];
$types = "";


// Role-based access
if ($role === 'technician') {

    $conditions[] = "sr.assigned_to = ?";
    $params[] = $user_id;
    $types .= "i";

} elseif ($role === 'staff_student') {

    $conditions[] = "sr.requester_id = ?";
    $params[] = $user_id;
    $types .= "i";

}


// Keyword search
if ($search !== '') {

    $conditions[] = "(
        sr.title LIKE ?
        OR sr.request_type LIKE ?
        OR sr.description LIKE ?
        OR sr.location LIKE ?
        OR requester.full_name LIKE ?
        OR technician.full_name LIKE ?
    )";

    $keyword = "%" . $search . "%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $keyword;
        $types .= "s";
    }
}


// Status filter
if (in_array($status, $allowedStatuses, true)) {

    $conditions[] = "sr.status = ?";
    $params[] = $status;
    $types .= "s";

}


// Priority filter
if ($priority > 0) {

    $conditions[] = "sr.priority_id = ?";
    $params[] = $priority;
    $types .= "i";

}


// Final SQL
$sql = "SELECT
            sr.request_id,
            sr.title,
            sr.request_type,
            sr.description,
            sr.location,
            sr.status,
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
            ON sr.assigned_to = technician.user_id";


if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY sr.created_at DESC";


$stmt = $conn->prepare($sql);

$requests = [];

if ($stmt) {

    if (!empty($params)) {

        $bindParams = [];
        $bindParams[] = $types;

        foreach ($params as $key => $value) {
            $bindParams[] = &$params[$key];
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $bindParams
        );
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    $stmt->close();
}


// Status CSS class
function getServiceSearchStatusClass($status) {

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

    <title>Search Service Requests - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .search-section {
            margin-bottom: 25px;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .search-form .search-keyword {
            grid-column: 1 / -1;
        }

        .search-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .search-count {
            color: #64748b;
            margin-bottom: 15px;
        }

        .search-table td {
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

        .top-navigation {
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {

            .search-form .search-keyword {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>


<main class="container">


    <!-- Page Navigation -->

    <div class="top-navigation">

        <a href="dashboard.php" class="btn">
            Back to Dashboard
        </a>

        <a href="service_requests.php" class="btn">
            Service Request Management
        </a>

    </div>


    <h1 class="page-title">Search Service Requests</h1>

    <p class="search-count">
        Search and filter service requests using different criteria.
    </p>


    <!-- Search Form -->

    <section class="card search-section">

        <h3>Search & Filter Options</h3>

        <form method="GET" action="search_service_requests.php">

            <div class="search-form">


                <div class="search-keyword">

                    <label for="search">
                        Keyword Search
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Search by title, request type, description, location, requester or technician..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                </div>


                <div>

                    <label for="status">
                        Status
                    </label>

                    <select name="status" id="status">

                        <option value="">All Statuses</option>

                        <?php foreach ($allowedStatuses as $item): ?>

                            <option
                                value="<?php echo htmlspecialchars($item); ?>"
                                <?php echo ($status === $item) ? 'selected' : ''; ?>
                            >

                                <?php echo htmlspecialchars($item); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div>

                    <label for="priority">
                        Priority
                    </label>

                    <select name="priority" id="priority">

                        <option value="0">All Priorities</option>

                        <?php foreach ($priorities as $item): ?>

                            <option
                                value="<?php echo (int)$item['priority_id']; ?>"
                                <?php echo ($priority === (int)$item['priority_id']) ? 'selected' : ''; ?>
                            >

                                <?php echo htmlspecialchars($item['priority_name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="search-buttons">

                    <button type="submit">
                        Search Service Requests
                    </button>

                    <a href="search_service_requests.php" class="btn btn-danger">
                        Clear Filters
                    </a>

                </div>


            </div>

        </form>

    </section>


    <!-- Search Results -->

    <section class="card">

        <h3>Search Results</h3>

        <p class="search-count">
            Total Matching Service Requests: <?php echo count($requests); ?>
        </p>


        <?php if (count($requests) > 0): ?>

            <div class="table-container">

                <table class="search-table">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Title</th>
                            <th>Request Type</th>
                            <th>Priority</th>
                            <th>Requester</th>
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

                                    <span class="status <?php echo getServiceSearchStatusClass($request['status']); ?>">

                                        <?php echo htmlspecialchars($request['status']); ?>

                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($request['created_at']); ?>
                                </td>


                                <?php if ($role === 'admin'): ?>

                                    <td>

                                        <a
                                            href="service_request_history.php?id=<?php echo (int)$request['request_id']; ?>"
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

            <p style="text-align:center; padding:35px; color:#64748b;">

                No matching service requests found.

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

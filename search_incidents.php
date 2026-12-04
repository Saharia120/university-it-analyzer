```php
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
$category = (int) ($_GET['category'] ?? 0);


// Get categories
$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM incident_categories
     ORDER BY category_name"
);

if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row;
    }
}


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

    $conditions[] = "i.assigned_to = ?";
    $params[] = $user_id;
    $types .= "i";

} elseif ($role === 'staff_student') {

    $conditions[] = "i.reporter_id = ?";
    $params[] = $user_id;
    $types .= "i";

}


// Keyword search
if ($search !== '') {

    $conditions[] = "(
        i.title LIKE ?
        OR i.description LIKE ?
        OR i.location LIKE ?
        OR reporter.full_name LIKE ?
        OR technician.full_name LIKE ?
    )";

    $keyword = "%" . $search . "%";

    for ($i = 0; $i < 5; $i++) {
        $params[] = $keyword;
        $types .= "s";
    }

}


// Status filter
$allowedStatuses = [
    'Open',
    'Assigned',
    'In Progress',
    'On Hold',
    'Resolved',
    'Closed'
];

if (in_array($status, $allowedStatuses, true)) {

    $conditions[] = "i.status = ?";
    $params[] = $status;
    $types .= "s";

}


// Priority filter
if ($priority > 0) {

    $conditions[] = "i.priority_id = ?";
    $params[] = $priority;
    $types .= "i";

}


// Category filter
if ($category > 0) {

    $conditions[] = "i.category_id = ?";
    $params[] = $category;
    $types .= "i";

}


// Final SQL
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
            ON i.assigned_to = technician.user_id";


if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY i.created_at DESC";


$stmt = $conn->prepare($sql);

$incidents = [];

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
        $incidents[] = $row;
    }

    $stmt->close();
}


// Status CSS class
function getSearchStatusClass($status) {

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

    <title>Search Incidents - University IT Analyzer</title>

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

    <!-- Navigation -->

    <div class="top-navigation">

        <a href="dashboard.php" class="btn">
            Back to Dashboard
        </a>

        <a href="incidents.php" class="btn">
            Incident Management
        </a>

    </div>


    <h1 class="page-title">Search Incidents</h1>

    <p class="search-count">
        Search and filter incidents using different criteria.
    </p>


    <!-- Search Form -->

    <section class="card search-section">

        <h3>Search & Filter Options</h3>

        <form method="GET" action="search_incidents.php">

            <div class="search-form">

                <div class="search-keyword">

                    <label for="search">
                        Keyword Search
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Search by title, description, location, reporter or technician..."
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


                <div>

                    <label for="category">
                        Category
                    </label>

                    <select name="category" id="category">

                        <option value="0">All Categories</option>

                        <?php foreach ($categories as $item): ?>

                            <option
                                value="<?php echo (int)$item['category_id']; ?>"
                                <?php echo ($category === (int)$item['category_id']) ? 'selected' : ''; ?>
                            >

                                <?php echo htmlspecialchars($item['category_name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="search-buttons">

                    <button type="submit">
                        Search Incidents
                    </button>

                    <a href="search_incidents.php" class="btn btn-danger">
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
            Total Matching Incidents: <?php echo count($incidents); ?>
        </p>


        <?php if (count($incidents) > 0): ?>

            <div class="table-container">

                <table class="search-table">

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

                                    <span class="status <?php echo getSearchStatusClass($incident['status']); ?>">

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

            <p style="text-align:center; padding:35px; color:#64748b;">
                No matching incidents found.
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
```
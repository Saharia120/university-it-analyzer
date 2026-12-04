
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

$message = "";
$error = "";


// Submit Service Request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!in_array($role, ['admin', 'staff_student'])) {

        $error = "You are not allowed to submit service requests.";

    } else {

        $title = trim($_POST['title'] ?? '');
        $request_type = trim($_POST['request_type'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $priority_id = (int) ($_POST['priority_id'] ?? 0);

        if (
            $title === '' ||
            $request_type === '' ||
            $description === '' ||
            $location === '' ||
            $priority_id <= 0
        ) {

            $error = "Please complete all required fields.";

        } else {

            $sql = "INSERT INTO service_requests
                    (requester_id, priority_id, request_type,
                     title, description, location, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Open')";

            $stmt = $conn->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "iissss",
                    $user_id,
                    $priority_id,
                    $request_type,
                    $title,
                    $description,
                    $location
                );

                if ($stmt->execute()) {

                    $message = "Service request submitted successfully!";

                } else {

                    $error = "Unable to submit service request. Please try again.";

                }

                $stmt->close();

            } else {

                $error = "Something went wrong. Please try again.";

            }
        }
    }
}


// Get Priorities
$priorities = $conn->query(
    "SELECT priority_id, priority_name
     FROM priorities
     ORDER BY priority_level"
);


// Get Service Requests according to role
if ($role === 'admin') {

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
                ON sr.assigned_to = technician.user_id

            ORDER BY sr.created_at DESC";

    $stmt = $conn->prepare($sql);

} elseif ($role === 'technician') {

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
                ON sr.assigned_to = technician.user_id

            WHERE sr.assigned_to = ?

            ORDER BY sr.created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
    }

} else {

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
                ON sr.assigned_to = technician.user_id

            WHERE sr.requester_id = ?

            ORDER BY sr.created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
    }
}


$serviceRequests = [];

if ($stmt) {

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $serviceRequests[] = $row;
    }

    $stmt->close();
}


// Status CSS class
function getServiceStatusClass($status) {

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

    <title>Service Request Management - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        .request-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .request-form-grid .full-width {
            grid-column: 1 / -1;
        }

        .request-table td {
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

        .request-count {
            color: #64748b;
            margin-bottom: 15px;
        }

        @media (max-width: 600px) {

            .request-form-grid {
                grid-template-columns: 1fr;
            }

            .request-form-grid .full-width {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/header.php"; ?>


<main class="container">

    <h1 class="page-title">Service Request Management</h1>

    <p class="request-count">
        Submit and track university IT service requests.
    </p>


    <!-- Messages -->

    <?php if ($message !== ''): ?>

        <div class="success">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- Service Request Form -->

    <?php if (in_array($role, ['admin', 'staff_student'])): ?>

        <section class="card">

            <h3>Submit a New Service Request</h3>

            <form method="POST" action="">

                <div class="request-form-grid">

                    <div class="full-width">

                        <label for="title">
                            Request Title
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            placeholder="Enter request title"
                            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div>

                        <label for="request_type">
                            Request Type
                        </label>

                        <select
                            name="request_type"
                            id="request_type"
                            required
                        >

                            <option value="">Select Request Type</option>

                            <?php

                            $requestTypes = [
                                'Software Installation',
                                'Hardware Support',
                                'Network Support',
                                'Account Access',
                                'Email Support',
                                'Other'
                            ];

                            foreach ($requestTypes as $type):

                            ?>

                                <option
                                    value="<?php echo htmlspecialchars($type); ?>"
                                    <?php echo (($_POST['request_type'] ?? '') === $type) ? 'selected' : ''; ?>
                                >

                                    <?php echo htmlspecialchars($type); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div>

                        <label for="priority_id">
                            Priority
                        </label>

                        <select
                            name="priority_id"
                            id="priority_id"
                            required
                        >

                            <option value="">Select Priority</option>

                            <?php if ($priorities): ?>

                                <?php while ($priority = $priorities->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo (int)$priority['priority_id']; ?>"
                                        <?php echo (($_POST['priority_id'] ?? '') == $priority['priority_id']) ? 'selected' : ''; ?>
                                    >

                                        <?php echo htmlspecialchars($priority['priority_name']); ?>

                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>


                    <div class="full-width">

                        <label for="location">
                            Request Location
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            placeholder="Example: Computer Lab 02"
                            value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="full-width">

                        <label for="description">
                            Request Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            placeholder="Describe your service request in detail..."
                            required
                        ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

                    </div>

                </div>


                <button type="submit">
                    Submit Service Request
                </button>

            </form>

        </section>

    <?php endif; ?>


    <!-- Service Request List -->

    <section class="card">

        <h3>Service Request List</h3>

        <p class="request-count">
            Total Service Requests: <?php echo count($serviceRequests); ?>
        </p>


        <?php if (count($serviceRequests) > 0): ?>

            <div class="table-container">

                <table class="request-table">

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

                        <?php foreach ($serviceRequests as $request): ?>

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

                                    <span class="status <?php echo getServiceStatusClass($request['status']); ?>">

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

            <p style="text-align:center; padding:30px; color:#64748b;">
                No service requests found.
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

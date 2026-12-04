
<?php

$full_name = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'staff_student';

$currentPage = basename($_SERVER['PHP_SELF']);

$baseUrl = '/university_it_analyzer';

$navigation = [];

if ($role === 'admin') {

    $navigation = [
        ['Dashboard', 'dashboard.php'],
        ['Incidents', 'incidents.php'],
        ['Service Requests', 'service_requests.php'],
        ['Assignments', 'assign_incident.php'],
        ['Users', 'admin/users.php'],
        ['Departments', 'admin/departments.php'],
        ['Reports', 'admin/reports.php']
    ];

} elseif ($role === 'technician') {

    $navigation = [
        ['Dashboard', 'dashboard.php'],
        ['Incidents', 'incidents.php'],
        ['Service Requests', 'service_requests.php'],
        ['Update Incidents', 'update_incident.php'],
        ['Update Requests', 'update_service_request.php'],
        ['Incident Logs', 'add_incident_log.php'],
        ['Service Logs', 'add_service_request_log.php']
    ];

} else {

    $navigation = [
        ['Dashboard', 'dashboard.php'],
        ['Incidents', 'incidents.php'],
        ['Service Requests', 'service_requests.php'],
        ['Search Incidents', 'search_incidents.php'],
        ['Search Requests', 'search_service_requests.php']
    ];
}

?>

<header class="app-header">

    <div class="header-top">

        <div class="brand-area">

            <div class="brand-icon">
                <span>🎓</span>
            </div>

            <div class="brand-text">
                <h2>University IT Analyzer</h2>
                <p>IT Operations Management System</p>
            </div>

        </div>

        <div class="header-user">

            <div class="user-avatar">
                <?php
                echo htmlspecialchars(
                    strtoupper(substr($full_name, 0, 1))
                );
                ?>
            </div>

            <div class="user-details">

                <strong>
                    <?php echo htmlspecialchars($full_name); ?>
                </strong>

                <span>
                    <?php
                    echo htmlspecialchars(
                        ucwords(str_replace('_', ' ', $role))
                    );
                    ?>
                </span>

            </div>

            <a
                href="<?php echo $baseUrl; ?>/logout.php"
                class="header-logout"
            >
                Logout
            </a>

        </div>

    </div>

    <nav class="main-navigation">

        <div class="nav-links">

            <?php foreach ($navigation as $item): ?>

                <?php
                $label = $item[0];
                $path = $item[1];

                $isActive = (
                    $currentPage === basename($path)
                );
                ?>

                <a
                    href="<?php echo $baseUrl . '/' . $path; ?>"
                    class="nav-link <?php echo $isActive ? 'active' : ''; ?>"
                >
                    <?php echo htmlspecialchars($label); ?>
                </a>

            <?php endforeach; ?>

        </div>

    </nav>

</header>

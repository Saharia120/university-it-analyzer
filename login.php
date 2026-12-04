
<?php
session_start();

require_once "config/database.php";

// Already logged-in users go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {

        $error = "Please enter both email and password.";

    } else {

        $sql = "SELECT user_id, full_name, email, password_hash, role, is_active
                FROM users
                WHERE email = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (!password_verify($password, $user['password_hash'])) {

                    $error = "Invalid email or password.";

                } elseif ((int)$user['is_active'] !== 1) {

                    $error = "Your account is inactive. Please contact the administrator.";

                } else {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    header("Location: dashboard.php");
                    exit();
                }

            } else {

                $error = "Invalid email or password.";

            }

            $stmt->close();

        } else {

            $error = "Something went wrong. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Login - University IT Analyzer</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .login-page {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 15px;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            margin: 0;
            padding: 35px;
        }

        .login-icon {
            width: 65px;
            height: 65px;
            background: #dbeafe;
            color: #2563eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 18px;
        }

        .login-container h2 {
            color: #0f172a;
            font-size: 25px;
            margin-bottom: 6px;
        }

        .login-subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 25px;
        }

        .login-container button {
            width: 100%;
            margin: 20px 0 0;
            padding: 13px;
            font-size: 15px;
        }

        .login-footer {
            text-align: center;
            color: #64748b;
            font-size: 13px;
            margin-top: 22px;
        }

        .login-container label {
            margin-top: 16px;
        }

        .login-container input {
            padding: 13px;
        }

    </style>

</head>

<body>

    <header class="header">

        <div>
            <h2>University IT Analyzer</h2>
            <p>Incident & Service Request Management System</p>
        </div>

    </header>


    <main class="login-page">

        <div class="login-container">

            <div class="login-icon">
                &#128274;
            </div>

            <h2>User Login</h2>

            <p class="login-subtitle">
                Sign in to access your dashboard
            </p>


            <?php if (!empty($error)): ?>

                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    required
                >


                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >


                <button type="submit">
                    Login to Dashboard
                </button>

            </form>


            <div class="login-footer">

                <p>
                    University IT Incident & Service Log Analyzer
                </p>

                <p>
                    Authorized users only
                </p>

            </div>

        </div>

    </main>


    <footer class="footer">

        <p>
            &copy; <?php echo date('Y'); ?>
            University IT Analyzer. All Rights Reserved.
        </p>

    </footer>

</body>

</html>

<?php
$conn->close();
?>


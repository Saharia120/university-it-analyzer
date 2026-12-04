
<?php
$conn = new mysqli(
    "localhost",
    "root",
    "",
    "university_it_analyzer"
);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid name and email.";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } else {

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE role = 'admin' LIMIT 1"
        );
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "An admin account already exists.";
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password_hash, role)
                 VALUES (?, ?, ?, 'admin')"
            );

            $stmt->bind_param("sss", $name, $email, $hash);

            if ($stmt->execute()) {
                $message = "Admin account created successfully!";
            } else {
                $message = "Error: " . $stmt->error;
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Admin Account</title>
</head>
<body>

<h2>Create Admin Account</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">
    <label>Full Name:</label><br>
    <input type="text" name="full_name" required>
    <br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required>
    <br><br>

    <label>Password (minimum 8 characters):</label><br>
    <input type="password" name="password" minlength="8" required>
    <br><br>

    <button type="submit">Create Admin</button>
</form>

</body>
</html>

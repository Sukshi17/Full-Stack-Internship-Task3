<?php
session_start();
include "db.php"; // database connection
$msg = "";

// ------------------ Registration ------------------
if (isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = ($_POST['role'] == "1") ? "student" : "faculty";

    // Get role_id
    $stmt = $conn->prepare("SELECT id FROM roles WHERE role_name=?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $roleResult = $stmt->get_result()->fetch_assoc();
    $role_id = $roleResult['id'];

    // Photo upload
    $photo = "default.png";
    if (!empty($_FILES['photo']['name'])) {
        $photo = time() . "_" . basename($_FILES["photo"]["name"]);
        move_uploaded_file($_FILES["photo"]["tmp_name"], "uploads/" . $photo);
    }

    $check = $conn->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $check->bind_param("ss", $email, $username);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $msg = "❌ Email or Username already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (email,name,username,password,role_id,photo) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssss", $email, $name, $username, $password, $role_id, $photo);
        if ($stmt->execute()) {
            $msg = "✅ Registered successfully as $role!";
        } else {
            $msg = "⚠️ Registration failed!";
        }
    }
}

// ------------------ Login ------------------
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user['username'];
        $_SESSION['role'] = $user['role_name'];
        $_SESSION['photo'] = $user['photo'];
    } else {
        $msg = "❌ Invalid email or password!";
    }
}

// ------------------ Profile Update ------------------
if (isset($_POST['update_profile']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $new_name = trim($_POST['name']);
    $new_username = trim($_POST['username']);
    $photo = $_SESSION['photo'];

    if (!empty($_FILES['photo']['name'])) {
        $photo = time() . "_" . basename($_FILES["photo"]["name"]);
        move_uploaded_file($_FILES["photo"]["tmp_name"], "uploads/" . $photo);
    }

    $stmt = $conn->prepare("UPDATE users SET name=?, username=?, photo=? WHERE id=?");
    $stmt->bind_param("sssi", $new_name, $new_username, $photo, $user_id);
    if ($stmt->execute()) {
        $_SESSION['user'] = $new_username;
        $_SESSION['photo'] = $photo;
        $msg = "✅ Profile updated successfully!";
    } else {
        $msg = "⚠️ Failed to update profile!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher-Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { scroll-behavior: smooth; }
        section { padding: 60px 0; }
        .profile-img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#home">Portal</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#academics">Academics</a></li>
                    <li class="nav-item"><a class="nav-link" href="#syllabus">Syllabus</a></li>
                    <?php if(isset($_SESSION['user'])): ?>
                        <li class="nav-item"><a class="nav-link" href="#profile"><?= $_SESSION['user'] ?></a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="#auth">Register/Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Home Section -->
    <section id="home" class="bg-light text-center">
        <div class="container" style="margin-top: 80px;">
            <h1 class="mb-4">Welcome to Teacher-Student Portal</h1>
            <p class="lead">Manage academics, assignments, and attendance in one place.</p>
            <p>Steps: Register as Student → Faculty assigns tasks → Admin manages roles.</p>
        </div>
    </section>

    <!-- Academics Section -->
    <section id="academics" class="bg-light">
        <div class="container text-center">
            <h2>Academics</h2>
            <div class="ticker mt-3">
                <span>Computer Science</span>
                <span>Mathematics</span>
                <span>Electronics</span>
                <span>Data Science</span>
                <span>AI & ML</span>
            </div>
        </div>
    </section>

    <!-- Syllabus Section -->
    <section id="syllabus" class="bg-white">
        <div class="container text-center">
            <h2>Syllabus</h2>
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card syllabus-card p-3">
                        <h5>Computer Science</h5>
                        <p>Intro to Programming, DBMS, OS...</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card syllabus-card p-3">
                        <h5>Mathematics</h5>
                        <p>Linear Algebra, Probability, Statistics...</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card syllabus-card p-3">
                        <h5>AI & ML</h5>
                        <p>Neural Networks, Deep Learning, NLP...</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Register/Login Section -->
    <section id="auth" class="bg-white">
        <div class="container">
            <h2 class="text-center">Register / Login</h2>
            <?php if ($msg): ?>
                <div class="alert alert-info text-center"><?= $msg ?></div>
            <?php endif; ?>

            <?php if (!isset($_SESSION['user'])): ?>
                <div class="row">
                    <!-- Register -->
                    <div class="col-md-6">
                        <h4>Register</h4>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                            <input type="text" name="name" class="form-control mb-2" placeholder="Name" required>
                            <input type="text" name="username" class="form-control mb-2" placeholder="Username" required>
                            <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                            <input type="file" name="photo" class="form-control mb-2">
                            <select name="role" class="form-control mb-2">
                                <option value="1">Student</option>
                                <option value="0">Faculty</option>
                            </select>
                            <button type="submit" name="register" class="btn btn-success w-100">Register</button>
                        </form>
                    </div>

                    <!-- Login -->
                    <div class="col-md-6">
                        <h4>Login</h4>
                        <form method="POST">
                            <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                            <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                            <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Profile Section -->
    <?php if(isset($_SESSION['user'])): ?>
    <section id="profile" class="bg-light">
        <div class="container text-center">
            <h2>Your Profile</h2>
            <div class="card p-4 mx-auto" style="max-width: 400px;">
                <img src="uploads/<?= $_SESSION['photo'] ?>" class="profile-img mb-3">
                <h4><?= $_SESSION['user'] ?></h4>
                <p>Role: <?= $_SESSION['role'] ?></p>

                <h5 class="mt-3">Edit Profile</h5>
                <form method="POST" enctype="multipart/form-data">
                    <input type="text" name="name" class="form-control mb-2" placeholder="Name" value="<?= $_SESSION['user'] ?>" required>
                    <input type="text" name="username" class="form-control mb-2" placeholder="Username" value="<?= $_SESSION['user'] ?>" required>
                    <input type="file" name="photo" class="form-control mb-2">
                    <button type="submit" name="update_profile" class="btn btn-warning w-100">Update Profile</button>
                </form>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center p-3">
        Contact: admin@portal.com | © 2025 Teacher-Student Portal
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();

// Check if already installed
if (file_exists('config/.installed')) {
    die('<h1>Installation Complete</h1><p>The system is already installed. Delete the file <code>config/.installed</code> to run the installer again.</p>');
}

$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($step == 1) {
        // Database configuration step
        $db_host = $_POST['db_host'];
        $db_user = $_POST['db_user'];
        $db_pass = $_POST['db_pass'];
        $db_name = $_POST['db_name'];
        $site_name = $_POST['site_name'];
        $admin_email = $_POST['admin_email'];
        
        // Test database connection
        $test_conn = new mysqli($db_host, $db_user, $db_pass);
        if ($test_conn->connect_error) {
            $error = "Database connection failed: " . $test_conn->connect_error;
        } else {
            // Create database if it doesn't exist
            $test_conn->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $test_conn->close();
            
            // Save configuration
            $config_content = "<?php
// Database configuration
define('DB_HOST', '$db_host');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');
define('DB_NAME', '$db_name');

// Create connection
\$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (\$conn->connect_error) {
    die(\"Connection failed: \" . \$conn->connect_error);
}

// Set charset
\$conn->set_charset(\"utf8\");

// Site configuration
define('SITE_NAME', '$site_name');
define('SITE_URL', 'http://localhost/ecommerce');
define('ADMIN_EMAIL', '$admin_email');

// Currency settings
define('CURRENCY_SYMBOL', '$');
define('CURRENCY_CODE', 'USD');
?>";
            
            file_put_contents('config/database.php', $config_content);
            header('Location: install.php?step=2');
            exit();
        }
    } elseif ($step == 2) {
        // Create admin account
        $admin_user = $_POST['admin_user'];
        $admin_pass = $_POST['admin_pass'];
        $admin_email = $_POST['admin_email'];
        $admin_first = $_POST['admin_first'];
        $admin_last = $_POST['admin_last'];
        
        if (strlen($admin_pass) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            // Store admin credentials for step 3
            $_SESSION['admin_data'] = [
                'username' => $admin_user,
                'password' => password_hash($admin_pass, PASSWORD_DEFAULT),
                'email' => $admin_email,
                'first_name' => $admin_first,
                'last_name' => $admin_last
            ];
            header('Location: install.php?step=3');
            exit();
        }
    }
}

// Include database config if it exists
if (file_exists('config/database.php') && $step >= 2) {
    require_once 'config/database.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ECommerce Installation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .install-container { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .step-indicator { background: #f8f9fa; border-radius: 10px; }
        .step { padding: 10px 20px; border-radius: 5px; margin: 0 5px; }
        .step.active { background: #007bff; color: white; }
        .step.completed { background: #28a745; color: white; }
        .feature-icon { font-size: 2rem; color: #007bff; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="install-container p-5">
                    <div class="text-center mb-4">
                        <h1 class="display-4 text-primary">
                            <i class="fas fa-shopping-cart me-3"></i>ECommerce
                        </h1>
                        <p class="lead text-muted">Installation Wizard</p>
                    </div>

                    <!-- Progress Steps -->
                    <div class="step-indicator p-3 mb-4">
                        <div class="d-flex justify-content-center">
                            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>">
                                <i class="fas fa-database me-2"></i>Database
                            </div>
                            <div class="step <?php echo $step >= 2 ? ($step == 2 ? 'active' : 'completed') : ''; ?>">
                                <i class="fas fa-user-shield me-2"></i>Admin
                            </div>
                            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">
                                <i class="fas fa-check-circle me-2"></i>Complete
                            </div>
                        </div>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($step == 1): ?>
                        <!-- Step 1: Database Configuration -->
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h4 class="mb-0"><i class="fas fa-database me-2"></i>Database Configuration</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Database Host</label>
                                                <input type="text" class="form-control" name="db_host" value="localhost" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Database Name</label>
                                                <input type="text" class="form-control" name="db_name" value="ecommerce_db" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Database Username</label>
                                                <input type="text" class="form-control" name="db_user" value="root" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Database Password</label>
                                                <input type="password" class="form-control" name="db_pass">
                                                <small class="text-muted">Leave empty if no password</small>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Site Name</label>
                                                <input type="text" class="form-control" name="site_name" value="ECommerce Store" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Admin Email</label>
                                                <input type="email" class="form-control" name="admin_email" value="admin@ecommerce.com" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-arrow-right me-2"></i>Next Step
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    <?php elseif ($step == 2): ?>
                        <!-- Step 2: Admin Account -->
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h4 class="mb-0"><i class="fas fa-user-shield me-2"></i>Create Admin Account</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">First Name</label>
                                                <input type="text" class="form-control" name="admin_first" value="Admin" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Last Name</label>
                                                <input type="text" class="form-control" name="admin_last" value="User" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" name="admin_user" value="admin" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="admin_email" value="admin@ecommerce.com" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" name="admin_pass" required>
                                        <small class="text-muted">Minimum 6 characters</small>
                                    </div>
                                    <div class="text-end">
                                        <a href="install.php?step=1" class="btn btn-outline-secondary me-2">
                                            <i class="fas fa-arrow-left me-2"></i>Back
                                        </a>
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-arrow-right me-2"></i>Create Account
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    <?php elseif ($step == 3): ?>
                        <!-- Step 3: Installation -->
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h4 class="mb-0"><i class="fas fa-cog me-2 fa-spin"></i>Installing...</h4>
                            </div>
                            <div class="card-body">
                                <?php
                                try {
                                    // Create directories
                                    if (!is_dir('uploads/products')) {
                                        mkdir('uploads/products', 0755, true);
                                        echo "<p><i class='fas fa-check text-success'></i> Created uploads directory</p>";
                                    }

                                    // Read and execute SQL setup
                                    $sql_content = file_get_contents('database/setup.sql');
                                    
                                    // Remove comments and split by semicolon
                                    $sql_statements = array_filter(
                                        array_map('trim', 
                                            explode(';', preg_replace('/--.*$/m', '', $sql_content))
                                        )
                                    );

                                    foreach ($sql_statements as $statement) {
                                        if (!empty($statement) && !preg_match('/^(CREATE DATABASE|USE)/i', $statement)) {
                                            $conn->query($statement);
                                        }
                                    }
                                    echo "<p><i class='fas fa-check text-success'></i> Database tables created</p>";

                                    // Insert admin user
                                    if (isset($_SESSION['admin_data'])) {
                                        $admin = $_SESSION['admin_data'];
                                        $stmt = $conn->prepare("DELETE FROM users WHERE username = ? OR email = ?");
                                        $stmt->bind_param("ss", $admin['username'], $admin['email']);
                                        $stmt->execute();

                                        $stmt = $conn->prepare("INSERT INTO users (username, email, password, first_name, last_name, is_admin, status) VALUES (?, ?, ?, ?, ?, 1, 'active')");
                                        $stmt->bind_param("sssss", $admin['username'], $admin['email'], $admin['password'], $admin['first_name'], $admin['last_name']);
                                        $stmt->execute();
                                        echo "<p><i class='fas fa-check text-success'></i> Admin account created</p>";
                                        unset($_SESSION['admin_data']);
                                    }

                                    // Create installation marker
                                    file_put_contents('config/.installed', date('Y-m-d H:i:s'));
                                    echo "<p><i class='fas fa-check text-success'></i> Installation completed</p>";

                                    $success = true;
                                } catch (Exception $e) {
                                    echo "<p><i class='fas fa-times text-danger'></i> Error: " . $e->getMessage() . "</p>";
                                    $success = false;
                                }
                                ?>

                                <?php if ($success): ?>
                                    <div class="alert alert-success mt-4">
                                        <h5><i class="fas fa-check-circle me-2"></i>Installation Successful!</h5>
                                        <p class="mb-0">Your ECommerce store has been installed successfully.</p>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <div class="card border-primary">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-store feature-icon mb-3"></i>
                                                    <h5>Visit Your Store</h5>
                                                    <p class="text-muted">See your store in action</p>
                                                    <a href="index.php" class="btn btn-primary">
                                                        <i class="fas fa-external-link-alt me-2"></i>View Store
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border-success">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-shield-alt feature-icon mb-3"></i>
                                                    <h5>Admin Panel</h5>
                                                    <p class="text-muted">Manage your store</p>
                                                    <a href="index.php?page=admin" class="btn btn-success">
                                                        <i class="fas fa-cog me-2"></i>Admin Panel
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning mt-4">
                                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Important Security Note:</h6>
                                        <p class="mb-0">For security reasons, please delete the <strong>install.php</strong> file from your server now.</p>
                                    </div>

                                    <div class="text-center mt-4">
                                        <button onclick="deleteInstaller()" class="btn btn-danger">
                                            <i class="fas fa-trash me-2"></i>Delete Installer
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Footer -->
                    <div class="text-center mt-4 pt-4 border-top">
                        <p class="text-muted">
                            <i class="fas fa-heart text-danger"></i> Made with PHP & Bootstrap
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function deleteInstaller() {
        if (confirm('Are you sure you want to delete the installer? This action cannot be undone.')) {
            fetch('install.php', {
                method: 'DELETE'
            }).then(() => {
                alert('Installer deleted successfully!');
                window.location.href = 'index.php';
            });
        }
    }
    
    // Handle DELETE request
    <?php if ($_SERVER['REQUEST_METHOD'] == 'DELETE'): ?>
        <?php unlink(__FILE__); ?>
    <?php endif; ?>
    </script>
</body>
</html>

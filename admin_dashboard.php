<?php
session_start();
require 'db_connection.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Handle delete user action
if (isset($_POST['delete_user'])) {
    $userId = $_POST['user_id'];
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // First, handle properties if user is a landlord
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['role'] === 'landlord') {
            // Option 1: Delete associated properties
            $pdo->prepare("DELETE FROM properties WHERE landlord_id = ?")->execute([$userId]);
            
            // OR Option 2: Set landlord_id to NULL (uncomment if preferred)
            // $pdo->prepare("UPDATE properties SET landlord_id = NULL WHERE landlord_id = ?")->execute([$userId]);
        }
        
        // Then delete the user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['message'] = "User deleted successfully";
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
    }
    header("Location: admin_dashboard.php");
    exit();
}

// Get statistics
try {
    // User counts
    $users = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role")->fetchAll(PDO::FETCH_ASSOC);
    
    // Property counts
     $properties = $pdo->query("SELECT status, COUNT(*) as count FROM properties GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent registrations
    $registrations = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NyumbaHub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #f39c12;
            --dark:rgb(0, 0, 0);
            --light: #f8f9fa;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning:rgb(201, 13, 13);
        }
        
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .admin-container {
            padding: 15px;
            animation: fadeIn 0.5s ease-in-out;
            max-width: 1800px;
            margin: 0 auto;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ddd;
            animation: slideDown 0.4s ease-out;
            gap: 15px;
        }
        
        @media (min-width: 768px) {
            .header {
                flex-direction: row;
                align-items: center;
            }
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-top: 3px solid var(--primary);
            transition: all 0.3s ease;
            animation: fadeIn 0.6s ease-in-out;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            margin-top: 0;
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin: 8px 0;
            transition: all 0.3s ease;
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            animation: fadeIn 0.7s ease-in-out;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        
        th, td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            transition: all 0.2s ease;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        tr {
            animation: fadeInRow 0.5s ease-in-out;
        }
        
        @keyframes fadeInRow {
            from { opacity: 0; transform: translateX(10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            transition: all 0.2s ease;
            margin: 2px 0;
        }
        
        .badge-primary {
            background: var(--primary);
            color: white;
        }
        
        .badge-success {
            background: var(--success);
            color: white;
        }
        
        .badge-warning {
            background: var(--warning);
            color: white;
        }
        
        .badge-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn {
            padding: 6px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 13px;
            margin: 2px 0;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            transition: all 0.3s ease;
        }
        
        .alert {
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            animation: fadeIn 0.5s ease-in-out;
            font-size: 14px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Navigation buttons at top */
        .top-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .top-nav a {
            padding: 8px 12px;
            background: white;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .top-nav a:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .top-nav a i {
            margin-right: 6px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .stat-value {
                font-size: 20px;
            }
            
            .header h1 {
                font-size: 24px;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-container {
                padding: 10px;
            }
            
            .top-nav a {
                padding: 6px 10px;
                font-size: 13px;
            }
            
            th, td {
                padding: 8px 10px;
                font-size: 14px;
            }
            
            .btn {
                padding: 5px 8px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 400px) {
            .top-nav {
                justify-content: center;
            }
            
            .top-nav a {
                flex: 1 0 calc(50% - 8px);
                text-align: center;
            }
        }
        
        /* Action buttons in tables */
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Top Navigation -->
        <div class="top-nav">
            <a href="#recent-registrations">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="index.php">
                <i class="fas fa-home"></i> Properties
            </a>
           
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Admin Dashboard</h1>
                <div class="user-info">
                    Welcome, <?= htmlspecialchars($_SESSION['first_name'] ?? 'Admin') ?>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <?php
                $userCounts = [];
                foreach ($users as $user) {
                    $userCounts[$user['role']] = $user['count'];
                }
                
                $propertyCounts = [];
                foreach ($properties as $property) {
                    $propertyCounts[$property['status']] = $property['count'];
                }
                ?>
                
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="stat-value"><?= array_sum($userCounts) ?></div>
                    <div>
                        <span class="badge badge-primary">Landlords: <?= $userCounts['landlord'] ?? 0 ?></span>
                        <span class="badge badge-success">Tenants: <?= $userCounts['tenant'] ?? 0 ?></span>
                    </div>
                </div>
                
                <div class="stat-card">
    <h3>Total Properties</h3>
    <div class="stat-value"><?= array_sum($propertyCounts) ?></div>
    <div>
        <span class="badge badge-success">Available: <?= $propertyCounts['available'] ?? 0 ?></span>
        <span class="badge badge-warning">Rented: <?= $propertyCounts['rented'] ?? 0 ?></span>
    </div>
</div>
                

            </div>
            
            
            <!-- Recent Registrations -->
            <div class="table-container" id="recent-registrations">
                <h2>Recent Registrations</h2>
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $user): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge <?= $user['role'] === 'landlord' ? 'badge-primary' : 'badge-success' ?>">
                                        <?= ucfirst($user['role']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" name="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?')">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
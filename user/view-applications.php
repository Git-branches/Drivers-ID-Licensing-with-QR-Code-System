<?php
require_once '../config/database.php';
requireLogin();

// Get all applications for the user
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY submitted_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$applications = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - LicenseHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --card-bg: #ffffff;
            --gradient-start: #3b82f6;
            --gradient-end: #14b8a6;
            --sidebar-width: 260px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            padding: 2rem 0;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 0 1.5rem;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
        }

        .nav-item {
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            position: relative;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.25);
            color: white;
            transform: translateX(5px);
        }

        .nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 4px;
            height: 0;
            background: white;
            transition: height 0.3s ease;
            transform: translateY(-50%);
        }

        .nav-item:hover::before, .nav-item.active::before {
            height: 60%;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
            background: var(--bg-secondary);
            position: relative;
            z-index: 1;
        }

        .page-header {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            position: relative;
            z-index: 2;
            animation: slideUp 0.6s ease both;
        }

        .page-header h2 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Card */
        .card {
            background: var(--card-bg);
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: relative;
            z-index: 2;
            animation: slideUp 0.6s ease 0.2s both;
        }

        .card-header {
            border-bottom: 1px solid var(--border-color);
        }

        .card-header h5 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        /* Table */
        .table-custom {
            background: var(--card-bg);
            border-radius: 10px;
            overflow: hidden;
        }

        .table-custom thead {
            background: var(--bg-secondary);
        }

        .table-custom th, .table-custom td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .table-custom tr:hover {
            background: rgba(59, 130, 246, 0.05);
        }

        /* Badges */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            border: 1px solid transparent;
        }

        .badge.bg-warning {
            background: #fcd34d;
            color: #1f2937;
            border-color: #f59e0b;
        }

        .badge.bg-success {
            background: #10b981;
            color: white;
            border-color: #059669;
        }

        .badge.bg-danger {
            background: #ef4444;
            color: white;
            border-color: #dc2626;
        }

        /* Buttons */
        .btn-apply, .btn-view {
            border: none;
            border-radius: 10px;
            padding: 0.5rem 1rem;
            transition: all 0.3s;
        }

        .btn-apply, .btn-view {
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
            color: white;
        }

        .btn-apply:hover, .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
            color: white;
        }

        /* Animations */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 200px;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .page-header {
                padding: 1rem;
            }

            .page-header h2 {
                font-size: 1.5rem;
            }

            .table-custom th, .table-custom td {
                padding: 0.75rem;
                font-size: 0.9rem;
            }

            .btn-apply, .btn-view {
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }
        }

        /* Sidebar Toggle Button */
        .toggle-btn {
            display: none;
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.5rem;
            color: var(--text-primary);
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .toggle-btn:hover {
            border-color: var(--gradient-start);
            box-shadow: 0 0 8px rgba(59, 130, 246, 0.3);
        }

        @media (max-width: 992px) {
            .toggle-btn {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-id-card me-2"></i> LicenseHub
        </div>
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-home me-2"></i> Dashboard
        </a>
        <a href="apply.php" class="nav-item">
            <i class="fas fa-file-alt me-2"></i> New Application
        </a>
        <a href="view-applications.php" class="nav-item active">
            <i class="fas fa-list me-2"></i> My Applications
        </a>
        <a href="../auth/logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>My Applications</h2>
                <p class="text-muted mb-0">View all your submitted applications</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="apply.php" class="btn btn-apply">
                    <i class="fas fa-plus me-2"></i> New Application
                </a>
                <button class="toggle-btn" id="toggleSidebar"><i class="fas fa-bars"></i></button>
            </div>
        </div>

        <!-- Applications Table -->
        <div class="card">
            <div class="card-header py-3">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i> All Applications</h5>
            </div>
            <div class="card-body">
                <?php if ($applications->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Application ID</th>
                                    <th>License Type</th>
                                    <th>Full Name</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($app = $applications->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $app['id']; ?></td>
                                        <td><?php echo ucfirst($app['license_type']); ?></td>
                                        <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($app['submitted_at'])); ?></td>
                                        <td>
                                            <span class="badge <?php
                                                $badge_class = [
                                                    'pending' => 'bg-warning text-dark',
                                                    'approved' => 'bg-success',
                                                    'rejected' => 'bg-danger'
                                                ];
                                                echo $badge_class[$app['status']];
                                            ?>">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="application-details.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-view">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5>No Applications Found</h5>
                        <p class="text-muted">Start by submitting your first application!</p>
                        <a href="apply.php" class="btn btn-apply mt-2">
                            <i class="fas fa-plus me-2"></i> Apply Now
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        try {
            // Sidebar Toggle for Mobile
            const toggleBtn = document.getElementById('toggleSidebar');
            const sidebar = document.getElementById('sidebar');
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });

            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 992 && !e.target.closest('.sidebar') && !e.target.closest('.toggle-btn')) {
                    sidebar.classList.remove('active');
                }
            });

            // Animate card, header, and table rows on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                        entry.target.classList.add('animated');
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.card, .page-header, .table-custom tbody tr').forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = `opacity 0.6s ease, transform 0.6s ease`;
                el.style.transitionDelay = `${index * 0.1}s`;
                observer.observe(el);
            });
        } catch (error) {
            console.error('JavaScript error:', error);
        }
    </script>
</body>
</html>
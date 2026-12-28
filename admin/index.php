<?php

// Giao diện quản trị tài khoản và các quyền quản trị.

session_start();
require_once '../config/database.php';
require_once '../includes/get_user.php';

// === Kiểm tra quyền 
if (!isset($_SESSION['userID']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: ../public/login.php");
    exit;
}

// === Thống kê số lượng user theo role
$result = $conn->query("
    SELECT 
        SUM(CASE WHEN roleID = 1 THEN 1 ELSE 0 END) AS total_admin,
        SUM(CASE WHEN roleID = 2 THEN 1 ELSE 0 END) AS total_manager,
        SUM(CASE WHEN roleID = 3 THEN 1 ELSE 0 END) AS total_user
    FROM users
");
$stats = $result->fetch_assoc();

// === Select danh sách Role
$roles = [];
$r = $conn->query("SELECT roleID, role_name FROM roles");
while ($row = $r->fetch_assoc()) {
    $roles[] = $row;
}

// Xử lý tìm kiếm
$search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%%";

// === Lấy danh sách user
$stmt = $conn->prepare("
    SELECT u.userID, u.full_name, u.email, u.roleID, r.role_name
    FROM users u
    JOIN roles r ON u.roleID = r.roleID
    WHERE u.full_name LIKE ? OR u.email LIKE ?
    ORDER BY u.roleID ASC, u.created_at DESC
");
$stmt->bind_param("ss", $search, $search);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Phân quyền</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .active-menu {
            background: linear-gradient(135deg, #4F46E5 0%, #2A53A2 100%);
            color: white !important;
            border-radius: 24px;
        }

        #right-panel {
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            width: 0;
            opacity: 0;
            overflow: hidden;
        }

        #right-panel.active {
            width: 400px;
            opacity: 1;
        }

        tbody tr {
            border-bottom: 1px solid #cbd5e1;
        }

        .sidebar-overlay { display: none; }
        .sidebar-overlay.active { display: block; }

        @media (max-width: 1024px) {
            #right-panel.active {
                position: fixed;
                right: 0;
                top: 0;
                height: 100vh;
                z-index: 60;
                width: 100%;
            }
        }

        /* ══════════════════════════════════════
           MOBILE STAT CARDS — 3 trên 1 hàng
        ══════════════════════════════════════ */
        @media (max-width: 768px) {
            .stat-card-mobile {
                display: flex;
                align-items: center;
                gap: 10px;
                background: white;
                border-radius: 16px;
                padding: 10px 12px;
                box-shadow: 0 1px 6px rgba(0,0,0,0.06);
                flex: 1;
                min-width: 0;
            }
            .stat-card-mobile .stat-icon {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                font-size: 15px;
            }
            .stat-card-mobile .stat-body {
                min-width: 0;
                flex: 1;
            }
            .stat-card-mobile .stat-label {
                font-size: 9px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #94a3b8;
                white-space: nowrap;
            }
            .stat-card-mobile .stat-num {
                font-size: 18px;
                font-weight: 900;
                color: #1e293b;
                line-height: 1.1;
            }
            .stat-card-mobile .stat-badge {
                font-size: 9px;
                font-weight: 700;
                padding: 1px 6px;
                border-radius: 20px;
                white-space: nowrap;
            }

            /* Bảng mobile: ẩn cột email, chỉ giữ tên + quyền + đổi quyền */
            .col-email-desktop { display: none !important; }

            /* Mobile user card thay bảng */
            .desktop-table { display: none !important; }
            .mobile-user-list { display: block !important; }

            /* Search full width */
            .search-form input {
                width: 100%;
            }
        }

        @media (min-width: 769px) {
            .stat-cards-mobile-row { display: none !important; }
            .mobile-user-list { display: none !important; }
        }

        /* ── Mobile user card ── */
        .mobile-user-list { display: none; }

        .m-user-card {
            background: white;
            border-radius: 14px;
            border: 1px solid #e8ecf0;
            padding: 10px 12px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .m-user-info {
            min-width: 0;
            flex: 1;
        }
        .m-user-name {
            font-size: 12px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .m-user-email {
            font-size: 10px;
            color: #94a3b8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
        }
        .m-user-actions {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }
        .m-user-actions select {
            font-size: 10px;
            padding: 4px 6px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            outline: none;
            color: #334155;
            font-weight: 600;
            max-width: 90px;
        }
        .m-user-actions button {
            font-size: 10px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 8px;
            background: #10b981;
            color: white;
            white-space: nowrap;
            border: none;
            cursor: pointer;
        }
    </style>
</head>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">

    <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] overflow-hidden gap-2 md:gap-3">

        <?php include '../includes/sidebar_manager.php'; ?>

        <main class="flex-1 flex flex-col overflow-hidden min-w-0">

            <div class="flex items-center gap-3 mb-2">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 bg-white rounded-xl shadow border">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1">
                    <?php include '../includes/header.php'; ?>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto bg-white/40 rounded-[30px] p-2 md:p-3">

                <!-- ══ DESKTOP: 3 stat cards lớn (giữ nguyên) ══ -->
                <div class="hidden md:grid grid-cols-1 md:grid-cols-3 gap-2 gap-3 mb-2 md:mb-3">
                    <div class="bg-white/80 backdrop-blur p-6 rounded-[28px] shadow-xl flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-500 uppercase">Admin</p>
                            <p class="text-3xl font-black text-slate-800"><?= $stats['total_admin'] ?></p>
                            <span class="inline-block mt-1 px-2 py-1 text-xs rounded-full bg-emerald-100 text-emerald-700">Phân quyền</span>
                        </div>
                        <div class="w-14 h-14 rounded-2xl bg-indigo-100 flex items-center justify-center">
                            <i class="bi bi-shield-check text-indigo-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="bg-white/80 backdrop-blur p-6 rounded-[28px] shadow-xl flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-500 uppercase">Manager</p>
                            <p class="text-3xl font-black text-slate-800"><?= $stats['total_manager'] ?></p>
                            <span class="inline-block mt-1 px-2 py-1 text-xs rounded-full bg-amber-100 text-amber-700">Quản lý CLB</span>
                        </div>
                        <div class="w-14 h-14 rounded-2xl bg-orange-100 flex items-center justify-center">
                            <i class="bi bi-person-check text-orange-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="bg-white/80 backdrop-blur p-6 rounded-[28px] shadow-xl flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-500 uppercase">User</p>
                            <p class="text-3xl font-black text-slate-800"><?= $stats['total_user'] ?></p>
                            <span class="inline-block mt-1 px-2 py-1 text-xs rounded-full bg-slate-100 text-slate-600">Thành viên</span>
                        </div>
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center">
                            <i class="bi bi-person text-slate-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <!-- ══ MOBILE: 3 stat cards nhỏ trên 1 hàng ══ -->
                <div class="stat-cards-mobile-row flex gap-2 mb-3 md:hidden">
                    <div class="stat-card-mobile">
                        <div class="stat-icon bg-indigo-100">
                            <i class="bi bi-shield-check text-indigo-600"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-label">Admin</div>
                            <div class="stat-num"><?= $stats['total_admin'] ?></div>
                        </div>
                    </div>
                    <div class="stat-card-mobile">
                        <div class="stat-icon bg-orange-100">
                            <i class="bi bi-person-check text-orange-500"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-label">Manager</div>
                            <div class="stat-num"><?= $stats['total_manager'] ?></div>
                        </div>
                    </div>
                    <div class="stat-card-mobile">
                        <div class="stat-icon bg-slate-100">
                            <i class="bi bi-person text-slate-500"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-label">User</div>
                            <div class="stat-num"><?= $stats['total_user'] ?></div>
                        </div>
                    </div>
                </div>

                <!-- ══ CARD CHỨA BẢNG ══ -->
                <div class="bg-white rounded-[30px] p-3 md:p-6 shadow">

                    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-2 md:mb-3 gap-2 md:gap-3">
                        <h3 class="text-base md:text-xl font-black">Danh sách tài khoản</h3>
                        <form method="GET" class="search-form">
                            <input name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                                placeholder="Tìm tên hoặc email"
                                class="px-4 py-2 border rounded-xl text-sm w-full md:w-auto">
                        </form>
                    </div>

                    <!-- ══ DESKTOP TABLE (giữ nguyên) ══ -->
                    <div class="desktop-table overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-100">
                                    <th class="px-6 py-3 text-left">Tên</th>
                                    <th class="px-6 py-3 text-left">Email</th>
                                    <th class="px-6 py-3 text-left">Quyền</th>
                                    <th class="px-6 py-3 text-right">Đổi quyền</th>
                                </tr>
                            </thead>
                            <tbody class="[&>tr]:border-b [&>tr]:border-slate-100">
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td class="px-6 py-3 font-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                                        <td class="px-6 py-3"><?= htmlspecialchars($u['email']) ?></td>
                                        <td class="px-6 py-3">
                                            <?php
                                            $roleClass = match ($u['role_name']) {
                                                'Admin'   => 'bg-emerald-100 text-emerald-700',
                                                'Manager' => 'bg-amber-100 text-amber-700',
                                                default   => 'bg-slate-100 text-slate-600'
                                            };
                                            ?>
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $roleClass ?>">
                                                <?= $u['role_name'] ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-3 text-right">
                                            <?php if ($u['userID'] != $_SESSION['userID']): ?>
                                                <form action="update_role.php" method="POST" class="inline-flex gap-2">
                                                    <input type="hidden" name="userID" value="<?= $u['userID'] ?>">
                                                    <select name="roleID" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white shadow-sm focus:ring-2 focus:ring-indigo-500">
                                                        <?php foreach ($roles as $r): ?>
                                                            <?php if ($r['roleID'] == 1 && $u['roleID'] != 1) continue; ?>
                                                            <option value="<?= $r['roleID'] ?>"
                                                                <?= $u['roleID'] == $r['roleID'] ? 'selected' : '' ?>
                                                                <?= $r['roleID'] == 1 ? 'disabled' : '' ?>>
                                                                <?= $r['role_name'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button class="px-3 py-1 bg-emerald-500 text-white rounded">Lưu</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400">Bạn</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- ══ MOBILE LIST ══ -->
                    <div class="mobile-user-list">
                        <?php foreach ($users as $u):
                            $roleClass = match ($u['role_name']) {
                                'Admin'   => 'bg-emerald-100 text-emerald-700',
                                'Manager' => 'bg-amber-100 text-amber-700',
                                default   => 'bg-slate-100 text-slate-600'
                            };
                            $isMe = $u['userID'] == $_SESSION['userID'];
                        ?>
                            <div class="m-user-card">
                                <!-- Tên + email -->
                                <div class="m-user-info">
                                    <div class="m-user-name"><?= htmlspecialchars($u['full_name']) ?></div>
                                    <div class="m-user-email"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                              
                                <!-- Đổi quyền -->
                                <?php if (!$isMe): ?>
                                    <form action="update_role.php" method="POST" class="m-user-actions">
                                        <input type="hidden" name="userID" value="<?= $u['userID'] ?>">
                                        <select name="roleID">
                                            <?php foreach ($roles as $r): ?>
                                                <?php if ($r['roleID'] == 1 && $u['roleID'] != 1) continue; ?>
                                                <option value="<?= $r['roleID'] ?>"
                                                    <?= $u['roleID'] == $r['roleID'] ? 'selected' : '' ?>
                                                    <?= $r['roleID'] == 1 ? 'disabled' : '' ?>>
                                                    <?= $r['role_name'] ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit">Lưu</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 flex-shrink-0">Bạn</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (overlay) {
                overlay.classList.toggle('opacity-0');
                overlay.classList.toggle('pointer-events-none');
            }
        }
    </script>

</body>

</html>
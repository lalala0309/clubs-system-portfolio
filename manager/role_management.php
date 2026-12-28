<?php

// Giao diện quản lý tài khoản và phân loại người dùng.

session_start();
require_once '../config/database.php';
require_once '../includes/get_user.php';
require_once '../includes/auth_manager.php';

// Chỉ ADMIN và MANAGER mới được vào
$role = $_SESSION['role'] ?? null;
if ($role !== 'ADMIN' && $role !== 'MANAGER') {
    header("Location: ../member/home.php");
    exit;
}

// --- Lấy danh sách người dùng (loại trừ ADMIN, không cho đổi) ---
$search = trim($_GET['search'] ?? '');
$filterType = $_GET['filter'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = "WHERE r.role_name != 'ADMIN'";
$params = [];
$types = '';

if ($search !== '') {
    $where .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.student_code LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
    $types .= 'sss';
}
if ($filterType === 'STUDENT') {
    $where .= " AND u.user_type = 'STUDENT'";
} elseif ($filterType === 'STAFF') {
    $where .= " AND u.user_type = 'STAFF'";
}

// Đếm tổng
$sqlCount = "SELECT COUNT(*) FROM users u JOIN roles r ON u.roleID = r.roleID $where";
$stmtC = $conn->prepare($sqlCount);
if ($types)
    $stmtC->bind_param($types, ...$params);
$stmtC->execute();
$totalRows = $stmtC->get_result()->fetch_row()[0];
$totalPages = max(1, ceil($totalRows / $perPage));

// Lấy dữ liệu trang
$sql = "
    SELECT u.userID, u.full_name, u.email, u.avatar_url,
           u.student_code, u.user_type, u.status, u.created_at,
           r.role_name
    FROM users u
    JOIN roles r ON u.roleID = r.roleID
    $where
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes = $types . 'ii';
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Thống kê nhanh
$statsResult = $conn->query("
    SELECT
        COUNT(*) as total,
        SUM(user_type = 'STUDENT') as students,
        SUM(user_type = 'STAFF') as staff
    FROM users u
    JOIN roles r ON u.roleID = r.roleID
    WHERE r.role_name != 'ADMIN'
");
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Phân quyền người dùng</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .badge-student {
            background: #dbeafe;
            color: #1e40af;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            letter-spacing: 0.5px;
        }

        .badge-staff {
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            letter-spacing: 0.5px;
        }

        .badge-role-manager {
            background: #f3e8ff;
            color: #6b21a8;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 6px;
        }

        .badge-role-member {
            background: #f0fdf4;
            color: #166534;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 6px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            border: 1px solid #f1f5f9;
            padding: 16px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .type-toggle {
            display: inline-flex;
            background: #f1f5f9;
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }

        .type-toggle button {
            padding: 5px 14px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
            background: transparent;
            color: #64748b;
        }

        .type-toggle button.active-student {
            background: #dbeafe;
            color: #1e40af;
        }

        .type-toggle button.active-staff {
            background: #fef3c7;
            color: #92400e;
        }

        .user-row {
            transition: background 0.1s;
        }

        .user-row:hover {
            background: #f8fafc;
        }

        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            transform: translateY(80px);
            opacity: 0;
            transition: all 0.25s ease;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast.success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .toast.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            flex-shrink: 0;
        }

        .avatar-fallback {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .filter-btn {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid #e2e8f0;
            background: white;
            color: #475569;
            transition: all 0.15s;
            text-decoration: none;
        }

        .filter-btn:hover {
            background: #f8fafc;
        }

        .filter-btn.active {
            background: #1e293b;
            color: white;
            border-color: #1e293b;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: white;
            border-radius: 18px;
            padding: 28px;
            width: 400px;
            max-width: calc(100vw - 40px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
            animation: popIn 0.2s ease;
        }

        @keyframes popIn {
            from {
                transform: scale(0.9);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .main-card {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: white;
            border-radius: 22px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
    </style>
</head>

<body class="p-1 md:p-2 bg-slate-50">
    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] overflow-hidden gap-3">
        <?php include '../includes/sidebar_manager.php'; ?>

        <main class="flex-1 flex flex-col overflow-hidden min-w-0">
            <!-- Header -->
            <div class="flex items-center gap-3 mb-3">
                <button onclick="toggleSidebar()"
                    class="lg:hidden p-2 bg-white rounded-xl shadow border hover:bg-slate-50">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1">
                    <?php include '../includes/header.php'; ?>
                </div>
            </div>

            <!-- Content -->
            <div class="main-card">
                <div class="p-4">
                    <!-- Page Title -->
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h1 class="text-xl font-bold text-slate-800">Phân quyền người dùng</h1>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-3 gap-3 mb-5">
                        <div class="stat-card">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Tổng người
                                dùng
                            </p>
                            <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
                        </div>
                        <div class="stat-card">
                            <p class="text-xs font-semibold text-blue-400 uppercase tracking-wider mb-1">Sinh viên</p>
                            <p class="text-2xl font-bold text-blue-700"><?= $stats['students'] ?></p>
                        </div>
                        <div class="stat-card">
                            <p class="text-xs font-semibold text-amber-500 uppercase tracking-wider mb-1">Cán bộ</p>
                            <p class="text-2xl font-bold text-amber-700"><?= $stats['staff'] ?></p>
                        </div>
                    </div>

                    <!-- Toolbar -->
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-4">
                        <form method="GET" class="flex flex-wrap gap-3 items-center">
                            <!-- Search -->
                            <div class="relative flex-1 min-w-[200px]">
                                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                    placeholder="Tìm tên, email, mã sinh viên..."
                                    class="w-full pl-9 pr-4 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-100 focus:border-blue-400">
                            </div>

                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-800 transition">
                                <i class="bi bi-funnel me-1"></i>Lọc
                            </button>

                            <!-- Filter -->
                            <div class="flex gap-2">
                                <a href="?search=<?= urlencode($search) ?>&filter=all"
                                    class="filter-btn <?= $filterType === 'all' ? 'bg-white text-black border-slate-300' : '' ?>">
                                    Tất cả
                                </a>
                                <a href="?search=<?= urlencode($search) ?>&filter=STUDENT"
                                    class="filter-btn <?= $filterType === 'STUDENT' ? 'active' : '' ?>">
                                    <i class="bi bi-mortarboard me-1"></i>Sinh viên
                                </a>
                                <a href="?search=<?= urlencode($search) ?>&filter=STAFF"
                                    class="filter-btn <?= $filterType === 'STAFF' ? 'active' : '' ?>">
                                    <i class="bi bi-briefcase me-1"></i>Cán bộ
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Table -->
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                        <?php if (empty($users)): ?>
                            <div class="py-16 text-center text-slate-400">
                                <i class="bi bi-people text-4xl block mb-2"></i>
                                <p>Không tìm thấy người dùng nào</p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-slate-50">
                                            <th class="text-left text-xs font-semibold text-slate-500 px-5 py-3">
                                                Người dùng</th>
                                            <th class="text-left text-xs font-semibold text-slate-500 px-4 py-3">
                                                Mã SV</th>
                                            <th class="text-left text-xs font-semibold text-slate-500 px-4 py-3">
                                                Vai trò hệ thống</th>
                                            <th class="text-center text-xs font-semibold text-slate-500 px-4 py-3">
                                                Loại tài khoản</th>
                                            <th class="text-left text-xs font-semibold text-slate-500 px-4 py-3">
                                                Ngày tạo</th>
                                            <th class="px-4 py-3"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        <?php foreach ($users as $u): ?>
                                            <?php
                                            $initials = strtoupper(mb_substr($u['full_name'] ?? 'U', 0, 1));
                                            $currentType = $u['user_type'] ?? 'STUDENT';
                                            ?>
                                            <tr class="user-row" id="row-<?= $u['userID'] ?>">
                                                <!-- Avatar + Name -->
                                                <td class="px-5 py-3">
                                                    <div class="flex items-center gap-3">
                                                        <?php if ($u['avatar_url']): ?>
                                                            <img src="<?= htmlspecialchars($u['avatar_url']) ?>"
                                                                class="avatar-circle" alt="">
                                                        <?php else: ?>
                                                            <div class="avatar-fallback"><?= $initials ?></div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <p class="font-semibold text-slate-800 leading-tight">
                                                                <?= htmlspecialchars($u['full_name'] ?? 'N/A') ?>
                                                            </p>
                                                            <p class="text-xs text-slate-400 mt-0.5">
                                                                <?= htmlspecialchars($u['email']) ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>

                                                <!-- Student Code -->
                                                <td class="px-4 py-3">
                                                    <?php if (($u['user_type'] ?? 'STUDENT') === 'STUDENT'): ?>
                                                        <span class="text-slate-600 font-mono text-xs">
                                                            <?= $u['student_code']
                                                                ? htmlspecialchars($u['student_code'])
                                                                : '<span class="text-slate-300">—</span>' ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-slate-300 text-xs">—</span>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- System Role -->
                                                <td class="px-4 py-3">
                                                    <?php if ($u['role_name'] === 'MANAGER'): ?>
                                                        <span class="badge-role-manager">MANAGER</span>
                                                    <?php else: ?>
                                                        <span class="badge-role-member">MEMBER</span>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- User Type Toggle -->
                                                <td class="px-4 py-3 text-center">
                                                    <div class="type-toggle" id="toggle-<?= $u['userID'] ?>">
                                                        <button onclick="setUserType(<?= $u['userID'] ?>, 'STUDENT', this)"
                                                            class="<?= $currentType === 'STUDENT' ? 'active-student' : '' ?>">
                                                            <i class="bi bi-mortarboard me-1"></i>Sinh viên
                                                        </button>

                                                        <button onclick="setUserType(<?= $u['userID'] ?>, 'STAFF', this)"
                                                            class="<?= $currentType === 'STAFF' ? 'active-staff' : '' ?>">
                                                            <i class="bi bi-briefcase me-1"></i>Cán bộ
                                                        </button>
                                                    </div>
                                                </td>
                                                <!-- Created At -->
                                                <td class="px-4 py-3 text-xs text-slate-400 whitespace-nowrap">
                                                    <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                                                </td>

                                                <!-- Detail button -->
                                                <td class="px-4 py-3">
                                                    <button onclick="openDetail(<?= htmlspecialchars(json_encode($u)) ?>)"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                                                        <i class="bi bi-eye text-base"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <div class="flex items-center justify-between px-5 py-3 border-t border-slate-100">
                                    <p class="text-xs text-slate-400">
                                        Hiển thị <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> /
                                        <?= $totalRows ?>
                                        người dùng
                                    </p>
                                    <div class="flex gap-1">
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <a href="?search=<?= urlencode($search) ?>&filter=<?= $filterType ?>&page=<?= $i ?>"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-sm font-medium
                                      <?= $i === $page ? 'bg-slate-800 text-white' : 'text-slate-500 hover:bg-slate-100' ?>">
                                                <?= $i ?>
                                            </a>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div><!-- end overflow -->
        </main>
    </div>

    <!-- Toast -->
    <div id="toast" class="toast">
        <i id="toast-icon" class="bi"></i>
        <span id="toast-msg"></span>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="modal-overlay" onclick="if(event.target===this)closeModal()">
        <div class="modal-box">
            <div class="flex justify-between items-start mb-5">
                <h2 class="text-base font-bold text-slate-800">Chi tiết người dùng</h2>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-700">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div id="modalContent"></div>
        </div>
    </div>

    <script>
        // ── Đổi loại người dùng ──────────────────────────────────────────────
        function setUserType(userID, type, btn) {
            const toggle = btn.parentElement;
            const buttons = toggle.querySelectorAll('button');

            // Optimistic UI
            buttons.forEach(b => { b.classList.remove('active-student', 'active-staff'); });
            btn.classList.add(type === 'STUDENT' ? 'active-student' : 'active-staff');

            fetch('update_user_type.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userID, user_type: type })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast('success', `Đã đổi sang ${type}`);
                        updateRowBadge(userID, type);
                    } else {
                        showToast('error', data.message || 'Có lỗi xảy ra');
                        // Revert
                        buttons.forEach(b => { b.classList.remove('active-student', 'active-staff'); });
                    }
                })
                .catch(() => {
                    showToast('error', 'Không thể kết nối máy chủ');
                    buttons.forEach(b => { b.classList.remove('active-student', 'active-staff'); });
                });
        }

        function updateRowBadge(userID, type) {
            // cập nhật badge nếu có trong modal
        }

        // ── Toast ────────────────────────────────────────────────────────────
        function showToast(type, msg) {
            const toast = document.getElementById('toast');
            const icon = document.getElementById('toast-icon');
            const text = document.getElementById('toast-msg');

            toast.className = 'toast ' + type;
            icon.className = 'bi ' + (type === 'success' ? 'bi-check-circle-fill' : 'bi-x-circle-fill');
            text.textContent = msg;

            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2800);
        }

        // ── Detail Modal ─────────────────────────────────────────────────────
        function openDetail(u) {
            const typeBadge = u.user_type === 'STAFF'
                ? '<span class="badge-staff">STAFF</span>'
                : '<span class="badge-student">STUDENT</span>';

            const roleBadge = u.role_name === 'MANAGER'
                ? '<span class="badge-role-manager">MANAGER</span>'
                : '<span class="badge-role-member">MEMBER</span>';

            const avatar = u.avatar_url
                ? `<img src="${u.avatar_url}" class="w-16 h-16 rounded-full border-2 border-slate-200 object-cover">`
                : `<div class="w-16 h-16 rounded-full flex items-center justify-center text-white text-2xl font-bold" style="background:linear-gradient(135deg,#667eea,#764ba2)">${(u.full_name || 'U')[0].toUpperCase()}</div>`;

            const hobbies = u.hobbies
                ? u.hobbies.split(',').map(h => `<span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-xs">${h.trim()}</span>`).join(' ')
                : '<span class="text-slate-400 text-xs">Chưa cập nhật</span>';

            document.getElementById('modalContent').innerHTML = `
        <div class="flex items-center gap-4 mb-5">
            ${avatar}
            <div>
                <p class="font-bold text-slate-800 text-base">${u.full_name || 'N/A'}</p>
                <p class="text-xs text-slate-400">${u.email}</p>
                <div class="mt-1.5 flex gap-1.5">${roleBadge} ${typeBadge}</div>
            </div>
        </div>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between py-2 border-b border-slate-50">
                <span class="text-slate-500">Mã sinh viên</span>
                <span class="font-mono text-slate-700">${u.student_code || '—'}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-slate-50">
                <span class="text-slate-500">Ngày tạo tài khoản</span>
                <span class="text-slate-700">${new Date(u.created_at).toLocaleDateString('vi-VN')}</span>
            </div>
            <div class="py-2">
                <p class="text-slate-500 mb-1.5">Sở thích</p>
                <div class="flex flex-wrap gap-1.5">${hobbies}</div>
            </div>
        </div>
    `;
            document.getElementById('detailModal').classList.add('open');
        }

        function closeModal() {
            document.getElementById('detailModal').classList.remove('open');
        }
    </script>

</body>

</html>
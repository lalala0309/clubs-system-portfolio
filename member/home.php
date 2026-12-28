<?php

// Trang tổng quan câu lạc bộ của thành viên.

session_start();
require_once '../includes/get_user.php';
require_once './get_my_clubs.php';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/member/home.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
</head>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">

    <div id="sidebar-overlay" onclick="toggleSidebar()"
        class="sidebar-overlay fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] overflow-hidden gap-2 md:gap-3">

        <?php include '../includes/sidebar_member.php'; ?>

        <main class="flex-1 flex flex-col overflow-hidden min-w-0">
            <div class="flex items-center gap-3 mb-2">
                <button onclick="toggleSidebar()"
                    class="lg:hidden p-2 bg-white rounded-xl shadow-sm border border-slate-100 text-indigo-600">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1">
                    <?php include '../includes/header.php'; ?>
                </div>
            </div>

            <div
                class="flex-1 overflow-y-auto bg-white/40 backdrop-blur-sm rounded-[30px] md:rounded-[45px] p-4 md:p-8 border border-white">
                <div class="mb-2 md:mb-3">
                    <div class="flex items-end justify-between">
                        <div>
                            <h2
                                class="text-base text-lg md:text-2xl font-black text-slate-800 tracking-tight uppercase">
                                Câu lạc bộ của tôi
                            </h2>
                            <p class="text-[11px] md:text-[13px] text-slate-400 mt-0.5 font-medium">
                                Bạn tham gia <?php echo count($myClubs); ?> câu lạc bộ
                            </p>
                        </div>
                        <div class="pb-1 hidden md:block">
                            <i class="bi bi-grid-fill text-indigo-500 text-xl"></i>
                        </div>
                    </div>
                    <div class="h-[2px] w-full bg-slate-200 mt-3 md:mt-4 relative">
                        <div class="absolute left-0 top-0 h-full w-12 md:w-20 bg-indigo-500"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-2 md:gap-3">
                    <?php foreach ($myClubs as $clb):
                        // Tính trạng thái hết hạn ngay tại PHP để gán data-expire và class
                        $expireRaw = $clb['fee_expire_date'] ?? null;
                        $expireStatus = 'expired'; // Mặc định: không có ngày = hết hạn
                        if ($expireRaw) {
                            $today = new DateTime();
                            $today->setTime(0, 0, 0);
                            $expireDate = new DateTime($expireRaw);
                            $diff = (int) $today->diff($expireDate)->format('%r%a');
                            if ($diff < 0)
                                $expireStatus = 'expired';
                            elseif ($diff <= 7)
                                $expireStatus = 'soon';
                            else
                                $expireStatus = 'ok';
                        }
                        ?>
                        <!-- data-expire dùng cho JS sort, data-status dùng cho CSS class -->
                        <div class="relative <?php echo $expireStatus === 'expired' ? 'warn-expired' : ($expireStatus === 'soon' ? 'warn-soon' : ''); ?>"
                            data-expire="<?php echo htmlspecialchars($expireRaw ?? ''); ?>">

                            <input type="radio" name="court_select" id="c-<?php echo $clb['clubID']; ?>"
                                class="hidden court-input" onchange="loadClubDetail(<?php echo $clb['clubID']; ?>)">

                            <label for="c-<?php echo $clb['clubID']; ?>"
                                class="club-card border-2 border-transparent p-2 md:py-2 md:px-4 flex items-center justify-between shadow-sm hover:shadow-md cursor-pointer group bg-white rounded-[20px] md:rounded-[25px] transition-all">

                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 md:w-12 md:h-12 bg-blue-50 rounded-xl md:rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"
                                            class="w-6 h-6 md:w-7 md:h-7 text-slate-700 block">
                                            <path
                                                d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-5.784 6A2.24 2.24 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.3 6.3 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1zM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5" />
                                        </svg>
                                    </div>

                                    <div>
                                        <!-- Tên CLB + tag trạng thái -->
                                        <h3
                                            class="text-sm md:text-sm font-bold text-slate-800 flex items-center gap-1.5 flex-wrap">
                                            <span
                                                class="line-clamp-1"><?php echo htmlspecialchars($clb['club_name']); ?></span>
                                            <?php if ($expireStatus === 'expired'): ?>
                                                <span
                                                    class="text-[9px] md:text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-red-100 text-red-500 whitespace-nowrap border border-red-400">
                                                    Hết hạn
                                                </span>
                                            <?php elseif ($expireStatus === 'soon'): ?>
                                                <span
                                                    class="text-[9px] md:text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-orange-100 text-orange-400 whitespace-nowrap border border-orange-300">
                                                    Sắp hết hạn
                                                </span>
                                            <?php endif; ?>
                                        </h3>

                                        <p
                                            class="text-[10px] md:text-xs text-indigo-500 font-semibold uppercase md:capitalize">
                                            Thành viên
                                        </p>
                                        <p class="text-[9px] md:text-[11px] text-slate-400 mt-0.5">
                                            Tham gia: <?php echo date('d/m/Y', strtotime($clb['join_date'])); ?>
                                        </p>
                                    </div>
                                </div>

                                <div
                                    class="status-icon w-8 h-8 md:w-8 md:h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-300 shrink-0">
                                    <svg class="w-4 h-4 md:w-4 md:h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>

        <!-- RIGHT PANEL -->
        <aside id="right-panel"
            class="bg-white flex flex-col shrink-0 shadow-2xl lg:rounded-l-[40px] border-l border-indigo-50">
            <div class="p-5 md:p-8 h-full flex flex-col w-full lg:w-[400px]">

                <div class="flex justify-between items-center mb-6 md:mb-8">
                    <div>
                        <h2 id="club-name"
                            class="text-lg md:text-xl font-black text-indigo-600 uppercase tracking-tight"></h2>
                        <p class="text-[10px] md:text-xs font-bold text-slate-400">Thành viên</p>
                    </div>
                    <button onclick="closePanel()"
                        class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-red-50 hover:text-red-500 transition-all">✕</button>
                </div>

                <div class="flex-1 space-y-4 md:space-y-6 overflow-y-auto">
                    <div class="bg-indigo-50/50 p-4 md:p-6 rounded-[20px] md:rounded-[30px] border border-indigo-100">
                        <h4 class="text-xs md:text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span class="w-2 h-2 bg-indigo-500 rounded-full"></span> Thông tin
                        </h4>
                        <ul class="space-y-3 text-sm text-slate-600">
                            <li class="flex justify-between">
                                <span>Ngày thành lập</span>
                                <span id="founded-date" class="font-bold"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Thành viên</span>
                                <span id="member-count" class="font-bold"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Sân bãi</span>
                                <span id="ground-count" class="font-bold"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Ngày gia nhập</span>
                                <span id="join-date" class="font-bold"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Đóng phí</span>
                                <span id="fee-paid" class="font-bold"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Hết hạn</span>
                                <span id="fee-expire" class="font-bold transition-colors"></span>
                            </li>
                            <li class="flex justify-between">
                                <span>Phí hàng tháng</span>
                                <span id="monthly-fee" class="font-bold text-indigo-600"></span>
                            </li>
                        </ul>
                    </div>
                    <button id="btn-leave" data-id=""
                        class="mt-auto w-full py-4 bg-slate-800 text-white rounded-[22px] font-bold shadow-xl active:scale-95 transition">
                        Rời câu lạc bộ
                    </button>

                    <div class="p-4 md:p-6">
                        <h4 class="text-xs md:text-sm font-bold text-slate-800 mb-3 md:mb-4 flex items-center gap-2">
                            <span class="w-1.5 h-1.5 md:w-2 md:h-2 bg-indigo-500 rounded-full"></span> Sân đã đặt tuần
                            này
                        </h4>
                        <ul id="weekly-schedule" class="space-y-2 text-[11px] md:text-xs text-slate-600"></ul>
                    </div>


                </div>


            </div>
        </aside>

    </div>

</body>
<script src="../assets/js/member/home.js"></script>

</html>
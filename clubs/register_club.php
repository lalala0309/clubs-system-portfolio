<?php

// Giao diện xem và đăng ký tham gia câu lạc bộ.

session_start();
require_once '../includes/get_user.php';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký Câu lạc bộ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/member/register_club.css">
</head>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">
    <div id="sidebar-overlay" onclick="toggleSidebar()"
        class="sidebar-overlay fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] gap-2 md:gap-3 overflow-hidden">

        <?php include '../includes/sidebar_member.php'; ?>

        <main class="flex-1 flex flex-col overflow-hidden min-w-0">
            <div class="flex items-center gap-3 mb-2">
                <button onclick="toggleSidebar()"
                    class="lg:hidden p-2.5 bg-white rounded-xl shadow-sm border border-slate-100 text-indigo-600 active:scale-95 transition">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1">
                    <?php include '../includes/header.php'; ?>
                </div>
            </div>

            <div
                class="flex-1 overflow-y-auto bg-white/40 backdrop-blur-sm rounded-[30px] md:rounded-[45px] p-5 md:p-10 border border-white">
                <div class="mb-4">
                    <div class="flex items-end justify-between">
                        <div>
                            <h2
                                class="text-base text-lg md:text-2xl font-black text-slate-800 tracking-tight uppercase">
                                Đăng ký câu lạc bộ</h2>
                            <p class="text-[11px] md:text-[13px] text-slate-400 mt-0.5 font-medium">Đăng ký để sử dụng
                                các tiện ích của câu lạc bộ</p>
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
                    <?php
                    require './get_all_clubs.php';
                    $clubs = getAllClubs($conn);
                    foreach ($clubs as $clb):
                        ?>
                        <div class="relative">
                            <input type="radio" name="court_select" id="c-<?php echo $clb['id']; ?>"
                                class="hidden court-input" onchange="loadClubDetail(<?php echo $clb['id']; ?>)">
                            <label for="c-<?php echo $clb['id']; ?>"
                                class="club-card p-2 md:p-4 flex items-center justify-between shadow-sm hover:shadow-md cursor-pointer group bg-white rounded-[20px] md:rounded-[25px] transition-all">
                                <div class="flex items-center gap-2 md:gap-3">
                                    <div
                                        class="w-10 h-10 md:w-14 md:h-14 <?php echo $clb['bg']; ?> rounded-xl md:rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"
                                            class="w-7 h-7 md:w-9 md:h-9 text-slate-700 block">
                                            <path
                                                d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5.784 6A2.24 2.24 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.3 6.3 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1zM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm md:text-lg font-bold text-slate-800 line-clamp-1">
                                            <?php echo $clb['name']; ?>
                                        </h3>
                                        <p class="text-[11px] md:text-sm text-slate-400 font-medium line-clamp-1">
                                            <?php echo $clb['desc']; ?>
                                        </p>
                                    </div>
                                </div>
                                <div
                                    class="w-8 h-8 md:w-10 md:h-10 rounded-full bg-slate-50 flex items-center justify-center text-slate-300 group-hover:bg-indigo-600 group-hover:text-white transition-all shrink-0">
                                    <i class="bi bi-arrow-right-short text-2xl"></i>
                                </div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>

        <aside id="right-panel"
            class="bg-white flex flex-col shrink-0 shadow-2xl lg:rounded-l-[40px] border-l border-indigo-50">
            <div class="p-6 md:p-8 h-full flex flex-col w-full lg:w-[400px]">
                <div class="flex justify-between items-center mb-6 md:mb-8">
                    <div>
                        <h2 id="display-name" class="text-lg md:text-xl font-black text-indigo-600 uppercase">Tên CLB
                        </h2>
                        <p id="display-role" class="text-[10px] font-bold text-slate-400"></p>
                    </div>
                    <button onclick="closePanel()"
                        class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-red-50 hover:text-red-500 transition-all">✕</button>
                </div>

                <div class="flex-1 space-y-5 md:space-y-6 overflow-y-auto pr-1">
                    <div class="bg-indigo-50/50 p-5 md:p-6 rounded-[25px] md:rounded-[30px] border border-indigo-100">
                        <h4 class="text-xs md:text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span class="w-2 h-2 bg-indigo-500 rounded-full"></span> Thông tin câu lạc bộ
                        </h4>
                        <ul class="space-y-3 text-[12px] md:text-sm text-slate-600">
                            <li class="flex justify-between"><span>Ngày thành lập</span> <span id="founded"
                                    class="font-bold text-slate-800"></span></li>
                            <li class="flex justify-between"><span>Phí tham gia (đồng/tháng)</span> <span
                                    id="monthly_fee" class="font-bold text-slate-800"></span></li>
                            <li class="flex justify-between"><span>Thành viên</span> <span id="members"
                                    class="font-bold text-slate-800"></span></li>
                            <li class="flex justify-between"><span>Môn thể thao</span> <span id="sports"
                                    class="font-bold text-slate-800"></span></li>
                            <li class="flex justify-between"><span>Số lượng sân</span> <span id="grounds"
                                    class="font-bold text-slate-800"></span></li>
                        </ul>
                    </div>

                    <div class="px-4">
                        <h4 class="text-xs md:text-sm font-bold text-slate-800 mb-2">Lưu ý</h4>
                        <p class="text-[11px] md:text-xs text-slate-500 leading-relaxed">"Việc đăng ký tham gia
                            câu lạc bộ thể hiện sự đồng ý của bạn trong việc đóng góp phí vận hành và tuân thủ quy định
                            sử dụng cơ sở vật chất."</p>
                    </div>

                    <button id="btn-register"
                        class="mt-6 w-full py-3.5 md:py-4 bg-blue-600 text-white rounded-[18px] md:rounded-[22px] font-bold shadow-xl hover:bg-blue-700 transition transform active:scale-95">
                        Gửi yêu cầu
                    </button>
                </div>
            </div>
        </aside>
    </div>
</body>
<script src="../assets/js/member/register_club.js"></script>

</html>
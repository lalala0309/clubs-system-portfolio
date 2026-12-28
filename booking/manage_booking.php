<?php

// Giao diện quản lý lịch đặt, thông tin sân và khung giờ.

session_start();
require_once '../includes/get_user.php';
require_once './get_all_sports.php';
require_once '../includes/auth_manager.php';

$week_offset = isset($_GET['week_offset']) ? (int) $_GET['week_offset'] : 0;
$active_sport_id = isset($_GET['sportID']) ? (int) $_GET['sportID'] : null;

$monday = new DateTime();
$monday->modify('monday this week');
if ($week_offset !== 0) {
    $monday->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' week');
}

$days = [];
$dayLabels = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'CN'];
for ($i = 0; $i < 7; $i++) {
    $days[] = [$dayLabels[$i], $monday->format('d/m')];
    $monday->modify('+1 day');
}
$week_range = $days[0][1] . ' - ' . $days[6][1];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sân</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        #right-panel {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            width: 0;
            opacity: 0;
            pointer-events: none;
        }

        #right-panel.active {
            width: 300px;
            opacity: 1;
            pointer-events: auto;
        }

        .view-hidden {
            display: none !important;
        }

        .custom-scroll::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }

        .custom-scroll::-webkit-scrollbar-thumb {
            background: #E2E8F0;
            border-radius: 10px;
        }

        .grid-table {
            border-collapse: collapse;
            min-width: 100%;
            table-layout: fixed;
        }

        .grid-table th,
        .grid-table td {
            border: 1px solid #e2e8f0;
            width: calc(100% / 8);
        }

        .grid-cell {
            height: 38px;
            padding: 0;
            overflow: hidden;
            vertical-align: middle;
            position: relative;
            transition: background 0.15s;
        }

        .cell-available {
            background: white;
            cursor: pointer;
        }

        .cell-available:hover {
            background: #f5f8ff;
            outline: 2px solid #6366f1;
            outline-offset: -2px;
            z-index: 10;
        }

        .cell-content {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            font-size: 8px;
            line-height: 1.1;
            padding: 2px;
            text-align: center;
            overflow: hidden;
        }

        .court-tab.active {
            background: #6366f1 !important;
            color: white !important;
            border-color: #6366f1 !important;
        }

        .time-cell {
            height: 38px;
            white-space: nowrap;
            line-height: 38px;
            padding: 0;
        }

        #main-sidebar.show {
            transform: translateX(0);
        }

        .sidebar-overlay {
            display: none;
        }

        .sidebar-overlay.active {
            display: block;
        }

        .cell-past {
            background: #f1f5f9 !important;
            cursor: not-allowed !important;
            position: relative;
        }

        #lock-panel,
        #setting-panel,
        #open-close-panel {
            width: 300px;
            opacity: 0;
            pointer-events: none;
            transform: translateX(40px);
            transition: all .3s ease;
        }

        #lock-panel.show,
        #setting-panel.show,
        #open-close-panel.show {
            opacity: 1;
            pointer-events: auto;
            transform: translateX(0);
        }

        .cell-locked {
            background: #fef2f2 !important;
            cursor: not-allowed !important;
            position: relative;
            color: white;
            font-weight: bold;
        }

        .cell-locked:hover {
            background: #9ca3af !important;
            outline: none;
        }

        .cell-locked.highlight-group {
            background: #fee2e2 !important;
            border: 2px solid #ef4444;
            z-index: 10;
        }

        .unlock-tag {
            position: absolute;
            top: 2px;
            right: 2px;
            background: #ef4444;
            color: white;
            font-size: 9px;
            padding: 2px 5px;
            border-radius: 4px;
            cursor: pointer;
            z-index: 50;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: none;
        }

        .cell-locked.active-lock .unlock-tag,
        .cell-locked:hover .unlock-tag {
            display: block;
        }

        .cell-closed {
            background-color: #f1f5f9;
            cursor: not-allowed;
            position: relative;
        }

        .cell-closed::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: repeating-linear-gradient(135deg, rgba(148, 163, 184, 0.35) 0px, rgba(148, 163, 184, 0.35) 4px, transparent 4px, transparent 8px);
            pointer-events: none;
        }

        /* Tooltip Container - Mặc định cho Desktop */
        .lock-tooltip-box {
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            margin-top: 8px;
            z-index: 100;
            pointer-events: none;
            visibility: hidden;
            opacity: 0;
            transition: all 0.3s ease;
            width: 200px;
            /* Độ rộng desktop */
        }

        /* Hiển thị Tooltip khi hover */
        .group:hover .lock-tooltip-box {
            visibility: visible;
            opacity: 1;
        }

        .lock-tooltip-arrow {
            position: absolute;
            top: -4, 5px;
            left: 50%;
            transform: translateX(-50%) rotate(45deg);
            height: 8px;
            width: 8px;
            background: #ffffff;
            /* Tương ứng bg-slate-900 */
            border-left: 1px solid #a5a9ab;
            /* Tương ứng border-slate-700 */
            border-top: 1px solid #a5a9ab;
            z-index: 10;
        }

        /* Cho phép tooltip hiển thị ra ngoài ô khi sân bị khóa */
        .grid-cell.cell-locked,
        .grid-cell.cell-locked .cell-content {
            overflow: visible !important;
            z-index: 20;
        }


        /* Đảm bảo khi hover vào ô thì nó nổi lên trên cùng */
        .grid-cell.cell-locked:hover {
            z-index: 50;
        }

        /* ══════════════════════════════════════
           DESKTOP >=1024px: ẩn header/sidebar khi xem bảng
        ══════════════════════════════════════ */
        @media (max-width: 1024px) {
            #right-panel.active {
                position: fixed;
                right: 0;
                top: 0;
                height: 100vh;
                z-index: 60;
                width: 100%;
            }

            body:has(#view-timetable:not(.view-hidden)) header,
            body:has(#view-timetable:not(.view-hidden)) button[onclick="toggleSidebar()"] {
                display: none !important;
            }

            body:has(#view-timetable:not(.view-hidden)) #main-sidebar {
                transform: translateX(-100%) !important;
            }
        }

        /* ══════════════════════════════════════
           MOBILE <=768px
        ══════════════════════════════════════ */
        @media (max-width: 768px) {

            /* Bảng lịch */
            .grid-table {
                font-size: 7px;
            }

            .grid-table th:first-child,
            .time-cell {
                position: sticky;
                left: 0;
                z-index: 10;
                background: #f8fafc;
                width: 50px !important;
                min-width: 50px !important;
                box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
            }

            .time-cell {
                height: 50px !important;
                line-height: normal !important;
                font-size: 6px !important;
            }

            .grid-cell {
                min-width: 50px !important;
                height: 50px !important;
            }

            .grid-table th div:first-child {
                font-size: 6px !important;
            }

            .grid-table th div:last-child {
                font-size: 7px !important;
            }

            /* Header timetable compact */
            .timetable-header-mobile {
                display: flex !important;
                align-items: center;
                gap: 8px;
                padding: 10px 12px;
                border-bottom: 1px solid #e5e7eb;
                background: white;
                flex-shrink: 0;
            }

            .timetable-header-desktop {
                display: none !important;
            }

            /* Tabs sân ngang */
            #court-tabs-container {
                width: 100% !important;
                height: auto !important;
                flex-direction: row !important;
                gap: 8px !important;
                border-right: none !important;
                border-bottom: 1px solid #e5e7eb !important;
                padding: 6px 10px !important;
                background: #f8fafc;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                flex-shrink: 0;
            }

            #court-tabs-container .court-tab {
                width: 28px !important;
                height: 28px !important;
                font-size: 10px !important;
                border-radius: 6px !important;
                flex-shrink: 0;
            }

            /* Layout body bảng */
            #view-timetable {
                flex-direction: column !important;
            }

            #view-timetable>.flex.flex-1 {
                flex-direction: column !important;
            }

            #view-timetable>.flex.flex-1>.flex-1 {
                width: 100% !important;
            }

            /* Time text */
            .time-text {
                font-size: 6px !important;
                white-space: normal !important;
                line-height: 1.1 !important;
                display: block;
            }

            /* Hint "bấm lại để xem 7 ngày" trên header ngày đang chọn */
            .grid-table.view-1-day thead th.current-day-col::after {
                content: "← bấm lại →";
                display: block;
                font-size: 7px;
                font-weight: 600;
                color: #a5b4fc;
                letter-spacing: 0.02em;
                margin-top: 2px;
            }

            /* Bấm header ngày → xem 1 ngày */
            .grid-table thead th:not(:first-child) {
                cursor: pointer;
                transition: background 0.15s;
            }

            .grid-table thead th:not(:first-child):hover {
                background: #f0f4ff !important;
            }

            .grid-table thead th.current-day-col {
                background: #eef2ff !important;
            }

            .grid-table thead th.current-day-col div:first-child,
            .grid-table thead th.current-day-col div:last-child {
                color: #4f46e5 !important;
            }

            /* ─── CHẾ ĐỘ XEM 1 NGÀY ─── */

            /* Ẩn các cột không phải ngày đang chọn */
            .grid-table.view-1-day th:not(.current-day-col):not(:first-child),
            .grid-table.view-1-day td:not(.current-day-col):not(:first-child) {
                display: none !important;
            }

            /* Cột ngày đang chọn chiếm toàn bộ chiều rộng còn lại */
            .grid-table.view-1-day th.current-day-col,
            .grid-table.view-1-day td.current-day-col {
                width: calc(100% - 50px) !important;
            }

            /* Header cột ngày được chọn nổi bật hơn */
            .grid-table.view-1-day thead th.current-day-col {
                background: #eef2ff !important;
                padding: 6px 4px !important;
            }

            .grid-table.view-1-day thead th.current-day-col div:first-child {
                font-size: 9px !important;
                color: #4f46e5 !important;
                font-weight: 900 !important;
            }

            .grid-table.view-1-day thead th.current-day-col div:last-child {
                font-size: 13px !important;
                color: #4f46e5 !important;
                font-weight: 900 !important;
            }

            /* Cột giờ to hơn một chút */
            .grid-table.view-1-day .time-cell {
                height: 64px !important;
                padding: 0 6px !important;
            }

            .grid-table.view-1-day .time-text {
                font-size: 8px !important;
                font-weight: 700 !important;
                color: #64748b !important;
                white-space: nowrap !important;
                line-height: 1.3 !important;
            }

            /* Cell cao hơn, nội dung dễ đọc */
            .grid-table.view-1-day .grid-cell {
                height: 64px !important;
                overflow: hidden !important;
            }

            /* Cell trống (available) */
            .grid-table.view-1-day .cell-available {
                background: #fafbff !important;
            }

            .grid-table.view-1-day .cell-available:hover {
                background: #eef2ff !important;
            }

            /* Cell đã đặt (cell-booked) */
            .grid-table.view-1-day .grid-cell.cell-booked .cell-content,
            .grid-table.view-1-day .grid-cell.cell-available .cell-content {
                padding: 8px 10px !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 3px !important;
                overflow: hidden !important;
            }

            .grid-table.view-1-day .cell-content>div:first-child {
                font-size: 13px !important;
                font-weight: 700 !important;
                color: #1e293b !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                width: 100% !important;
                line-height: 1.3 !important;
                text-align: center !important;
            }

            .grid-table.view-1-day .cell-content>div:nth-child(2) {
                font-size: 11px !important;
                font-weight: 400 !important;
                color: #64748b !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                width: 100% !important;
                line-height: 1.3 !important;
                opacity: 1 !important;
                text-align: center !important;
            }

            /* Nút huỷ trong cell đặt rồi */
            .grid-table.view-1-day .cell-content .absolute {
                top: 4px !important;
                right: 4px !important;
                width: 20px !important;
                height: 20px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                background: rgba(255, 255, 255, 0.9) !important;
                border-radius: 50% !important;
                font-size: 12px !important;
            }

            /* Cell khóa */
            .grid-table.view-1-day .grid-cell.cell-locked {
                height: 64px !important;
            }

            .grid-table.view-1-day .cell-locked .cell-content {
                padding: 8px 10px !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 4px !important;
            }

            .grid-table.view-1-day .cell-locked .cell-content i {
                font-size: 16px !important;
            }

            .grid-table.view-1-day .unlock-tag {
                font-size: 10px !important;
                padding: 3px 8px !important;
                border-radius: 6px !important;
                top: 4px !important;
                right: 4px !important;
            }

            /* Cell đóng cửa */
            .grid-table.view-1-day .grid-cell.cell-closed {
                height: 64px !important;
            }

            /* Cell quá khứ */
            .grid-table.view-1-day .grid-cell.cell-past {
                height: 64px !important;
            }

            /* Ẩn nút sidebar toggle khi đang xem bảng (dùng back btn) */
            body:has(#view-timetable:not(.view-hidden)) .btn-sidebar-toggle {
                display: none !important;
            }

            /* Panels bên phải: full screen từ trên xuống */
            #lock-panel.show,
            #setting-panel.show,
            #open-close-panel.show {
                position: fixed !important;
                right: 0;
                top: 0;
                bottom: 0;
                width: 100% !important;
                z-index: 70;
                transform: translateX(0);
                border-radius: 0;
                overflow-y: auto;
            }

            /* Cấu hình Tooltip cho MOBILE */
            .lock-tooltip-box {
                left: 0;
                transform: none;
                width: 140px;
                /* Hẹp hơn cho mobile */
            }

            .lock-tooltip-arrow {
                left: 12px;
                background: #ffffff;
                transform: rotate(45deg);
            }
        }

        /* ══════════════════════════════════════
           BOTTOM SHEET ACTIONS (mobile only)
        ══════════════════════════════════════ */
        #actions-sheet {
            transform: translateY(100%);
            transition: transform 0.32s cubic-bezier(0.32, 0.72, 0, 1);
        }

        #actions-sheet.open {
            transform: translateY(0);
        }

        #actions-backdrop {
            opacity: 0;
            transition: opacity 0.25s ease;
            pointer-events: none;
        }

        #actions-backdrop.visible {
            opacity: 1;
            pointer-events: auto;
        }

        /* Môn cá nhân: ô còn chỗ */
        .cell-booked-partial {
            cursor: pointer !important;
        }

        .cell-booked-partial:hover {
            filter: brightness(0.95);
            outline-width: 2px !important;
        }

        /* Môn cá nhân: ô kín chỗ */
        .cell-booked-full {
            cursor: pointer !important;
        }

        .cell-booked-full:hover {
            filter: brightness(0.95);
        }
    </style>
</head>

<!-- ADD GROUND MODAL -->
<div id="add-ground-modal"
    class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center">
    <div class="bg-white w-full max-w-md rounded-2xl p-6 space-y-4 shadow-xl mx-4">
        <h3 class="font-bold text-indigo-600 text-lg">Thêm sân mới</h3>
        <input id="ground-name" placeholder="Tên sân"
            class="w-full p-3 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500">
        <div class="flex justify-end gap-2">
            <button onclick="closeAddGroundModal()" class="px-4 py-2 text-slate-500">Huỷ</button>
            <button onclick="submitAddGround()"
                class="px-4 py-2 bg-indigo-600 text-white rounded-xl font-bold">Thêm</button>
        </div>
    </div>
</div>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">
    <div id="sidebar-overlay" onclick="toggleSidebar()"
        class="sidebar-overlay fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    <!-- MOBILE ACTIONS BOTTOM SHEET -->
    <div id="actions-backdrop" class="fixed inset-0 z-[78] bg-black/40 backdrop-blur-sm md:hidden"
        onclick="closeActionsSheet()"></div>
    <div id="actions-sheet" class="fixed bottom-0 left-0 right-0 z-[79] bg-white rounded-t-3xl shadow-2xl md:hidden"
        style="max-height: 80vh; overflow-y: auto;">
        <div class="flex justify-center pt-3 pb-1">
            <div class="w-10 h-1.5 bg-slate-200 rounded-full"></div>
        </div>
        <div class="px-5 pb-2 border-b border-slate-100">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Quản lý sân</p>
        </div>
        <div class="py-2">
            <button onclick="closeActionsSheet(); openAddGroundModal()"
                class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-slate-50 active:bg-slate-100 transition">
                <span
                    class="w-9 h-9 bg-indigo-100 rounded-2xl flex items-center justify-center text-indigo-600 flex-shrink-0"><i
                        class="bi bi-plus-circle-fill text-base"></i></span>
                <span class="text-sm font-semibold text-slate-700">Thêm sân</span>
            </button>
            <button onclick="closeActionsSheet(); openOpenClosePanel()"
                class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-slate-50 active:bg-slate-100 transition">
                <span
                    class="w-9 h-9 bg-blue-100 rounded-2xl flex items-center justify-center text-blue-600 flex-shrink-0"><i
                        class="bi bi-clock-history text-base"></i></span>
                <span class="text-sm font-semibold text-slate-700">Giờ mở cửa</span>
            </button>
            <button onclick="closeActionsSheet(); openSettingModal()"
                class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-slate-50 active:bg-slate-100 transition">
                <span
                    class="w-9 h-9 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-600 flex-shrink-0"><i
                        class="bi bi-gear-fill text-base"></i></span>
                <span class="text-sm font-semibold text-slate-700">Lượt đặt sân</span>
            </button>
            <button onclick="closeActionsSheet(); openLockPanelManual()"
                class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-red-50 active:bg-red-100 transition">
                <span
                    class="w-9 h-9 bg-red-50 rounded-2xl flex items-center justify-center text-red-500 flex-shrink-0"><i
                        class="bi bi-lock-fill text-base"></i></span>
                <span class="text-sm font-semibold text-red-500">Khóa sân</span>
            </button>
        </div>
        <div class="h-4"></div>
    </div>

    <!-- MAP TOOLTIP -->
    <div id="map-tooltip"></div>

    <!-- INDIVIDUAL BOOKING DETAIL PANEL -->
    <div id="individual-detail-panel"
        class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center"
        onclick="closeIndividualPanel(event)">
        <div class="bg-white w-full max-w-sm rounded-2xl p-5 space-y-3 shadow-xl mx-4"
            onclick="event.stopPropagation()">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-700 text-sm" id="idp-title">Danh sách đặt sân</h3>
                    <p class="text-[10px] text-slate-400 mt-0.5" id="idp-subtitle"></p>
                </div>
                <button onclick="closeIndividualPanel()"
                    class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-slate-200">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
            <div id="idp-list" class="space-y-2 max-h-60 overflow-y-auto custom-scroll"></div>
        </div>
    </div>


    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] overflow-hidden gap-2 md:gap-3">
        <?php include '../includes/sidebar_manager.php'; ?>

        <main class="flex-1 flex flex-col overflow-hidden min-w-0">
            <div class="flex-shrink-0 flex items-center gap-2 md:gap-3 mb-2">
                <button onclick="toggleSidebar()"
                    class="btn-sidebar-toggle lg:hidden p-2 bg-white rounded-xl shadow-sm border border-slate-100 text-indigo-600">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1"><?php include '../includes/header.php'; ?></div>
            </div>

            <div class="flex-1 relative overflow-hidden">

                <!-- VIEW: Chọn môn -->
                <div id="view-clubs"
                    class="absolute inset-0 overflow-y-auto bg-white/40 backdrop-blur-sm rounded-[30px] md:rounded-[45px] px-4 py-4 md:px-6 py-1 border border-white">
                    <div class="mb-2 md:mb-1">
                        <div class="flex items-end justify-between">
                            <div>
                                <h2 class="text-base md:text-sm font-black text-slate-800 tracking-tight uppercase">
                                    Quản lý lịch đặt sân</h2>
                            </div>

                            <!-- ── TOGGLE BẢNG / GIẢ LẬP (chỉ ở màn chọn môn) ── -->
                            <div class="flex bg-white border border-slate-200 rounded-xl p-0.5 gap-0.5 shadow-sm">
                                <button id="tab-bang" onclick="switchClubView('bang')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-indigo-600 text-white shadow-sm">
                                    Bảng
                                </button>
                                <button id="tab-gialap" onclick="switchClubView('gialap')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all text-slate-400 hover:text-slate-600">
                                    Giả lập
                                </button>
                            </div>
                        </div>
                        <div class="h-[2px] w-full bg-slate-200 mt-4 relative">
                            <div class="absolute left-0 top-0 h-full w-20 bg-indigo-500"></div>
                        </div>
                    </div>

                    <!-- Danh sách thẻ môn (chế độ Bảng) -->
                    <div id="clubs-list-view">
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-2 md:gap-3">
                            <?php foreach ($sports as $sport): ?>
                                <div onclick="openTimetable(<?= $sport['sportID'] ?>, '<?= $sport['sport_name'] ?>')"
                                    data-sport-id="<?= $sport['sportID'] ?>"
                                    class="club-card p-2 md:p-4 flex items-center justify-between shadow-sm hover:shadow-md cursor-pointer group bg-white rounded-[20px] md:rounded-[25px] transition-all">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 md:w-14 md:h-14 bg-blue-50 rounded-xl md:rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110">
                                            <i class="bi bi-dribbble text-indigo-500 text-base"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-sm md:text-lg font-bold text-slate-800 line-clamp-1">Sân
                                                <?= htmlspecialchars($sport['sport_name']) ?>
                                            </h3>
                                            <p class="text-[11px] text-indigo-500 font-medium leading-tight">Các sân thuộc
                                                <?= htmlspecialchars($sport['sport_name']) ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="w-10 h-10 rounded-full bg-slate-50 flex items-center justify-center">
                                        <i class="bi bi-arrow-right"></i>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Chế độ Giả lập: nhúng map-image.php qua iframe -->
                    <div id="clubs-map-view" class="hidden" style="height: calc(100% - 80px); min-height: 400px;">
                        <iframe id="map-iframe" src="../area-map/map-image.php"
                            style="width:100%;height:100%;border:none;border-radius:16px;" allow="same-origin">
                        </iframe>
                    </div>
                </div>

                <!-- VIEW: Bảng lịch -->
                <div id="view-timetable"
                    class="view-hidden absolute inset-0 flex flex-col overflow-hidden bg-white/70 backdrop-blur-sm rounded-[30px] border border-white">

                    <!-- ====== HEADER DESKTOP (chỉ bảng đặt sân, không có nút Giả lập) ====== -->
                    <div
                        class="timetable-header-desktop px-5 py-3 border-b border-slate-100 flex items-center justify-between bg-white/50">
                        <div class="flex items-center gap-3">
                            <button onclick="backToClubs()"
                                class="w-7 h-7 rounded-full bg-white shadow-sm flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all border border-slate-100">
                                <i class="bi bi-chevron-left text-xs"></i>
                            </button>
                            <div>
                                <h2 id="current-club-title"
                                    class="text-xs font-black text-indigo-700 uppercase leading-none">SÂN</h2>
                                <div class="flex items-center gap-2 mt-1">
                                    <p id="selected-court-label"
                                        class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">SÂN SỐ 01
                                    </p>
                                    <span id="court-limit-badge"
                                        class="hidden text-[9px] px-2 py-[2px] rounded-full bg-indigo-600 text-white font-bold">4/tuần</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">

                            <nav class="flex items-center justify-between bg-white">
                                <div class="flex items-center gap-1">
                                    <button onclick="openAddGroundModal()"
                                        class="group flex items-center gap-2 px-2 py-1.5 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all duration-200 font-semibold text-xs">
                                        <i
                                            class="bi bi-plus-circle-fill text-base group-hover:scale-110 transition-transform"></i>
                                        <span class="hidden sm:inline">Thêm sân</span>
                                    </button>
                                    <div class="w-[1px] h-6 bg-slate-200 mx-2"></div>
                                    <button onclick="openOpenClosePanel()"
                                        class="group flex items-center gap-2 px-2 py-1.5 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all duration-200 font-semibold text-xs">
                                        <i class="bi bi-clock-history text-base"></i><span>Giờ mở cửa</span>
                                    </button>
                                    <div class="w-[1px] h-6 bg-slate-200 mx-2"></div>
                                    <button onclick="openSettingModal()"
                                        class="group flex items-center gap-2 px-2 py-1.5 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-all duration-200 font-semibold text-xs">
                                        <i
                                            class="bi bi-gear-fill text-base group-hover:rotate-90 transition-transform duration-500"></i><span>Lượt
                                            đặt sân</span>
                                    </button>
                                </div>
                                <div class="w-[1px] h-6 bg-slate-200 mx-2"></div>
                                <div class="flex items-center">
                                    <button onclick="openLockPanelManual()"
                                        class="group flex items-center gap-2 px-2 py-1.5 rounded-xl text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-100 transition-all duration-200 font-bold text-xs">
                                        <i class="bi bi-lock-fill text-base"></i><span>Khóa sân</span>
                                    </button>
                                </div>
                            </nav>

                            <!-- Chuyển tuần -->
                            <div id="week-nav"
                                class="flex items-center gap-2 bg-white px-2 py-1 rounded-lg border border-slate-100 shadow-sm">
                                <button onclick="changeWeek(<?= $week_offset - 1 ?>)"
                                    class="hover:text-indigo-600 px-1"><i
                                        class="bi bi-caret-left-fill text-[10px]"></i></button>
                                <span class="text-[9px] font-bold text-slate-500 uppercase"><?= $week_range ?></span>
                                <button onclick="changeWeek(<?= $week_offset + 1 ?>)"
                                    class="hover:text-indigo-600 px-1"><i
                                        class="bi bi-caret-right-fill text-[10px]"></i></button>
                            </div>
                        </div>
                    </div>
                    <!-- ====== END HEADER DESKTOP ====== -->

                    <!-- ====== HEADER MOBILE (không có toggle Bảng/Giả lập) ====== -->
                    <div class="timetable-header-mobile hidden">
                        <button onclick="backToClubs()"
                            class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center border border-slate-100 flex-shrink-0">
                            <i class="bi bi-chevron-left text-xs text-slate-600"></i>
                        </button>
                        <div class="flex-1 min-w-0">
                            <p id="current-club-title-m"
                                class="text-[10px] font-black text-indigo-700 uppercase leading-none truncate"></p>
                            <p id="selected-court-label-m"
                                class="text-[8px] font-bold text-slate-400 uppercase tracking-wider truncate mt-0.5">
                            </p>
                        </div>
                        <span id="court-limit-badge-m"
                            class="hidden text-[9px] px-2 py-[2px] rounded-full bg-indigo-600 text-white font-bold flex-shrink-0"></span>

                        <div class="flex items-center gap-1 bg-white px-1.5 py-1 rounded-lg border border-slate-100 shadow-sm flex-shrink-0"
                            id="week-nav-m">
                            <button onclick="changeWeek(<?= $week_offset - 1 ?>)" class="text-slate-500 px-0.5"><i
                                    class="bi bi-caret-left-fill text-[9px]"></i></button>
                            <span
                                class="text-[7px] font-bold text-slate-500 uppercase whitespace-nowrap"><?= $week_range ?></span>
                            <button onclick="changeWeek(<?= $week_offset + 1 ?>)" class="text-slate-500 px-0.5"><i
                                    class="bi bi-caret-right-fill text-[9px]"></i></button>
                        </div>
                        <button onclick="openActionsSheet()"
                            class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                            <i class="bi bi-list text-base"></i>
                        </button>
                    </div>
                    <!-- ====== END HEADER MOBILE ====== -->

                    <!-- Body: tabs + bảng / map -->
                    <div class="flex flex-1 min-h-0 overflow-hidden">

                        <!-- ====== COURT TABS SIDEBAR (ẩn khi đến từ giả lập) ====== -->
                        <!--
                            Visibility được điều khiển bởi JS:
                            - Mặc định: hiện (flex)
                            - Khi mở timetable từ map giả lập (selectGroundFromMap): ẩn luôn
                            - Khi mở timetable thông thường (openTimetable): hiện
                        -->
                        <div id="court-tabs-container"
                            class="w-12 border-r border-slate-100 flex flex-col items-center py-4 gap-2 bg-slate-50/30 overflow-y-auto custom-scroll flex-shrink-0">
                        </div>
                        <!-- ====== END COURT TABS SIDEBAR ====== -->

                        <!-- ── CHẾ ĐỘ BẢNG (luôn hiển thị trong view-timetable) ── -->
                        <div id="timetable-content" class="flex-1 overflow-auto custom-scroll">
                            <table class="grid-table">
                                <thead class="sticky top-0 z-20 bg-slate-50">
                                    <tr>
                                        <th
                                            class="p-2 text-[8px] font-black text-slate-400 uppercase w-20 bg-slate-100/50">
                                            Giờ</th>
                                        <?php foreach ($days as $d): ?>
                                            <th class="p-1" data-date="<?= $d[1] ?>">
                                                <div class="text-[7px] text-indigo-500 font-black uppercase leading-none">
                                                    <?= $d[0] ?>
                                                </div>
                                                <div class="text-[9px] text-slate-600 font-bold"><?= $d[1] ?></div>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $timeRanges = ["05:00-06:00", "06:00-07:00", "07:00-08:00", "08:00-09:00", "09:00-10:00", "10:00-11:00", "11:00-12:00", "12:00-13:00", "13:00-14:00", "14:00-15:00", "15:00-16:00", "16:00-17:00", "17:00-18:00", "18:00-19:00", "19:00-20:00", "20:00-21:00", "21:00-22:00", "22:00-23:00"];
                                    foreach ($timeRanges as $range): ?>
                                        <tr>
                                            <td class="time-cell text-center bg-[#FDFDFF] px-1">
                                                <span
                                                    class="time-text text-[9px] font-bold text-slate-500 tracking-tighter"><?= $range ?></span>
                                            </td>
                                            <?php for ($i = 0; $i < 7; $i++): ?>
                                                <td class="grid-cell cell-available" data-day="<?= $days[$i][1] ?>"
                                                    data-time="<?= $range ?>"></td>
                                            <?php endfor; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- ====== CHẾ ĐỘ GIẢ LẬP (MAP) - dùng trong view-timetable ====== -->
                        <div id="view-map" class="view-hidden flex-1 relative overflow-hidden flex flex-col">
                            <div id="map-canvas-wrapper" class="flex-1 relative">
                                <canvas id="mapCanvas"></canvas>
                                <div id="map-hint">Nhấp vào sân để xem lịch đặt sân</div>
                                <!-- Zoom controls trong map wrapper -->
                                <div id="map-zoom-bar">
                                    <button onclick="mapZoomOut()">−</button>
                                    <span id="map-zoom-label">100%</span>
                                    <button onclick="mapZoomIn()">+</button>
                                    <button onclick="mapResetZoom()" style="font-size:10px;font-weight:700;">↺</button>
                                </div>
                            </div>
                        </div>
                        <!-- ====== END CHẾ ĐỘ GIẢ LẬP ====== -->

                    </div>
                </div>

            </div>
        </main>

        <!-- LOCK PANEL -->
        <aside id="lock-panel"
            class="bg-white flex flex-col shrink-0 shadow-2xl rounded-l-[30px] border-l border-slate-100 hidden">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-700 uppercase text-xs">Khoá sân nhiều ngày</h3>
                    <button onclick="closeLockPanel()"
                        class="md:hidden w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-400"><i
                            class="bi bi-x-lg text-xs"></i></button>
                </div>
                <div><label class="text-xs font-semibold text-slate-500">Từ ngày</label><input type="date"
                        id="lock-from-date" class="w-full p-2 bg-slate-50 rounded-xl"></div>
                <div><label class="text-xs font-semibold text-slate-500">Giờ bắt đầu</label><select id="lock-from-hour"
                        class="w-full p-2 bg-slate-50 rounded-xl"></select></div>
                <div><label class="text-xs font-semibold text-slate-500">Đến ngày</label><input type="date"
                        id="lock-to-date" class="w-full p-2 bg-slate-50 rounded-xl"></div>
                <div><label class="text-xs font-semibold text-slate-500">Giờ kết thúc</label><select id="lock-to-hour"
                        class="w-full p-2 bg-slate-50 rounded-xl"></select></div>
                <div><label class="text-xs font-semibold text-slate-500">Chọn sân</label>
                    <div id="lock-ground-list"
                        class="max-h-32 overflow-auto bg-slate-50 rounded-xl p-2 space-y-1 text-xs"></div>
                </div>
                <!-- lí do khóa -->
                <div>
                    <label class="text-xs font-semibold text-slate-500">Lý do khóa sân</label>
                    <textarea id="lock-note"
                        class="w-full p-2 bg-slate-50 rounded-xl text-xs focus:ring-2 focus:ring-red-500 outline-none"
                        placeholder="Nhập lí do..." rows="2"></textarea>
                </div>
                <button onclick="submitLock()"
                    class="w-full py-2 bg-red-600 text-white rounded-xl font-bold">Khoá</button>
                <button onclick="closeLockPanel()" class="text-xs text-slate-400">Huỷ</button>
            </div>
        </aside>

        <!-- SETTING PANEL -->
        <aside id="setting-panel"
            class="bg-white flex flex-col shrink-0 shadow-2xl rounded-l-[30px] border-l border-slate-100 hidden">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-700 uppercase text-xs">Cài đặt giới hạn đặt sân</h3>
                    <button onclick="closeSettingPanel()"
                        class="md:hidden w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-500">Cán bộ</label>
                    <input id="staff-weekly-limit-input" type="number" min="1"
                        class="w-full p-2 bg-slate-50 rounded-xl">
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-500">Thành viên câu lạc bộ</label>
                    <input id="member-weekly-limit-input" type="number" min="1"
                        class="w-full p-2 bg-slate-50 rounded-xl">
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-500">
                        Thành viên ngoài câu lạc bộ
                    </label>

                    <input id="weekly-limit-input" type="number" min="1" class="w-full p-2 bg-slate-50 rounded-xl">
                </div>

                <button onclick="saveGroundSetting()" class="w-full py-2 bg-indigo-600 text-white rounded-xl font-bold">
                    Lưu
                </button>

                <button onclick="closeSettingPanel()" class="text-xs text-slate-400">
                    Huỷ
                </button>
            </div>
        </aside>

        <!-- OPEN/CLOSE PANEL -->
        <aside id="open-close-panel"
            class="bg-white flex flex-col shrink-0 shadow-2xl rounded-l-[30px] border-l border-slate-100 hidden">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-700 uppercase text-xs">Cài đặt giờ mở / đóng</h3>
                    <button onclick="closeOpenClosePanel()"
                        class="md:hidden w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-400"><i
                            class="bi bi-x-lg text-xs"></i></button>
                </div>
                <div><label class="text-xs font-semibold text-slate-500 block mb-1">Giờ mở</label><select
                        id="open-time-input"
                        class="w-full p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500"></select>
                </div>
                <div><label class="text-xs font-semibold text-slate-500 block mb-1">Giờ đóng</label><select
                        id="close-time-input"
                        class="w-full p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500"></select>
                </div>
                <div><label class="text-xs font-semibold text-slate-500">Chọn sân</label>
                    <div id="openclose-ground-list"
                        class="max-h-32 overflow-auto bg-slate-50 rounded-xl p-2 space-y-1 text-xs"></div>
                </div>
                <button onclick="saveOpenCloseTime()"
                    class="w-full py-2 bg-blue-600 text-white rounded-xl font-bold">Lưu</button>
                <button onclick="closeOpenClosePanel()" class="text-xs text-slate-400">Huỷ</button>
            </div>
        </aside>

    </div>

    <script>
        // ═══════════════════════════════════════════════════════════════
        // ====== STATE KHỞI TẠO ======
        // ═══════════════════════════════════════════════════════════════
        let currentGrounds = [];
        let currentCourtName = "Sân số 01";
        let selectedBooking = { groundID: null, booking_date: null, start_time: null, end_time: null };
        let currentSportID = <?= $active_sport_id ?? 'null' ?>;
        let originalTableHTML = '';
        let activeDayColIndex = -1;

        // ====== FLAG: có đang mở từ map giả lập không ======
        // true  → ẩn court-tabs-container khi ở chế độ bảng
        // false → hiện bình thường
        let openedFromMap = false;

        // ====== STATE MAP ======
        let mapCanvas = null;
        let mapSports = {};
        let mapIsDragging = false;
        let mapIsSpacePressed = false;
        let mapInitialized = false;
        let mapActiveGroundID = null;

        // ═══════════════════════════════════════════════════════════════
        // ====== BIẾN LƯU SPORT TYPE & CAPACITY CỦA SÂN ĐANG CHỌN ======
        // ═══════════════════════════════════════════════════════════════
        let currentSportType = 'team';     // 'individual' | 'team'
        let currentSportCapacity = 2

        // ═══════════════════════════════════════════════════════════════
        // ====== INIT ======
        // ═══════════════════════════════════════════════════════════════
        window.addEventListener('DOMContentLoaded', () => {
            originalTableHTML = document.getElementById('timetable-content').innerHTML;
            if (currentSportID) {
                const sportCard = document.querySelector(`.club-card[data-sport-id="${currentSportID}"]`);
                if (sportCard) {
                    const sportName = sportCard.querySelector('h3').innerText.replace('Sân ', '').trim();
                    openTimetable(currentSportID, sportName);
                }
            }
            generateTimeOptions();
        });

        // ═══════════════════════════════════════════════════════════════
        // ====== QUẢN LÝ COURT TABS SIDEBAR ======
        // Hiện/ẩn sidebar tabs (cột trái chứa nút S1, S2, ...)
        // Gọi showCourtTabs() khi mở timetable thường
        // Gọi hideCourtTabs() khi mở từ map giả lập
        // ═══════════════════════════════════════════════════════════════
        function showCourtTabs() {
            const container = document.getElementById('court-tabs-container');
            container.classList.remove('view-hidden');
        }

        function hideCourtTabs() {
            const container = document.getElementById('court-tabs-container');
            container.classList.add('view-hidden');
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== VIEW MODE SWITCH (bảng ↔ map trong timetable) ======
        // Lưu ý: trong view-timetable không còn nút toggle bảng/giả lập
        // Chế độ map chỉ được kích hoạt nội bộ (initMapCanvas, selectGroundFromMap)
        // ═══════════════════════════════════════════════════════════════
        function switchToTableView() {
            const tableContent = document.getElementById('timetable-content');
            const mapView = document.getElementById('view-map');
            const weekNav = document.getElementById('week-nav');
            const weekNavM = document.getElementById('week-nav-m');

            tableContent.classList.remove('view-hidden');
            mapView.classList.add('view-hidden');
            if (weekNav) weekNav.classList.remove('hidden');
            if (weekNavM) weekNavM.classList.remove('hidden');

            // ====== Hiện/ẩn tabs theo nguồn mở ======
            if (openedFromMap) {
                hideCourtTabs();
            } else {
                showCourtTabs();
            }
        }

        function switchToMapView() {
            const tableContent = document.getElementById('timetable-content');
            const mapView = document.getElementById('view-map');
            const weekNav = document.getElementById('week-nav');
            const weekNavM = document.getElementById('week-nav-m');

            tableContent.classList.add('view-hidden');
            mapView.classList.remove('view-hidden');
            if (weekNav) weekNav.classList.add('hidden');
            if (weekNavM) weekNavM.classList.add('hidden');
            // Ẩn tabs vì điều hướng qua map object
            hideCourtTabs();

            initMapCanvas();
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP CANVAS KHỞI TẠO ======
        // ═══════════════════════════════════════════════════════════════
        function initMapCanvas() {
            if (mapInitialized) {
                resizeMapCanvas();
                return;
            }
            mapInitialized = true;

            const wrapper = document.getElementById('map-canvas-wrapper');
            mapCanvas = new fabric.Canvas('mapCanvas', {
                width: wrapper.clientWidth,
                height: wrapper.clientHeight,
                backgroundColor: 'transparent',
                preserveObjectStacking: true,
                selection: false
            });

            // Wheel zoom
            mapCanvas.on('mouse:wheel', opt => {
                let z = mapCanvas.getZoom() * (0.999 ** opt.e.deltaY);
                z = Math.max(0.12, Math.min(6, z));
                mapCanvas.zoomToPoint({ x: opt.e.offsetX, y: opt.e.offsetY }, z);
                opt.e.preventDefault();
                opt.e.stopPropagation();
                updateMapZoomLabel();
            });

            // Pan
            mapCanvas.on('mouse:down', opt => {
                if (mapIsSpacePressed || !opt.target) {
                    mapIsDragging = true;
                    mapCanvas._lx = opt.e.clientX;
                    mapCanvas._ly = opt.e.clientY;
                    mapCanvas.defaultCursor = 'grabbing';
                }
            });
            mapCanvas.on('mouse:move', opt => {
                if (mapIsDragging) {
                    const vpt = mapCanvas.viewportTransform;
                    vpt[4] += opt.e.clientX - mapCanvas._lx;
                    vpt[5] += opt.e.clientY - mapCanvas._ly;
                    mapCanvas._lx = opt.e.clientX;
                    mapCanvas._ly = opt.e.clientY;
                    mapCanvas.requestRenderAll();
                }
                // Tooltip
                const tip = document.getElementById('map-tooltip');
                if (!mapIsDragging && opt.target && opt.target.courtData) {
                    const d = opt.target.courtData;
                    const s = mapSports[d.type];
                    tip.style.display = 'block';
                    tip.style.left = (opt.e.clientX + 14) + 'px';
                    tip.style.top = (opt.e.clientY + 14) + 'px';
                    tip.innerText = d.id + (s ? ' — ' + s.name : '');
                    mapCanvas.defaultCursor = 'pointer';
                } else {
                    tip.style.display = 'none';
                    if (!mapIsDragging) mapCanvas.defaultCursor = 'default';
                }
            });
            mapCanvas.on('mouse:up', () => {
                mapCanvas.setViewportTransform(mapCanvas.viewportTransform);
                mapIsDragging = false;
                mapCanvas.defaultCursor = 'default';
            });

            // ====== Click sân trên map → chuyển bảng, ẩn tabs ======
            mapCanvas.on('mouse:down:before', opt => {
                if (opt.target && opt.target.courtData && !mapIsDragging) {
                    const d = opt.target.courtData;
                    selectGroundFromMap(d.groundID, d.id);
                }
            });

            // Keyboard pan
            window.addEventListener('keydown', e => {
                if (e.code === 'Space') {
                    mapIsSpacePressed = true;
                    if (mapCanvas) mapCanvas.defaultCursor = 'grab';
                }
            });
            window.addEventListener('keyup', e => {
                if (e.code === 'Space') {
                    mapIsSpacePressed = false;
                    if (mapCanvas) mapCanvas.defaultCursor = 'default';
                }
            });

            loadMapSports().then(() => loadMapGrounds());
        }

        function resizeMapCanvas() {
            if (!mapCanvas) return;
            const wrapper = document.getElementById('map-canvas-wrapper');
            mapCanvas.setDimensions({ width: wrapper.clientWidth, height: wrapper.clientHeight });
            mapCanvas.renderAll();
        }

        window.addEventListener('resize', () => {
            if (!document.getElementById('view-map').classList.contains('view-hidden')) resizeMapCanvas();
        });

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP LOAD DATA ======
        // ═══════════════════════════════════════════════════════════════
        function loadMapSports() {
            return fetch('../area-map/get_sports.php')
                .then(res => res.json())
                .then(data => {
                    mapSports = {};
                    data.forEach(s => {
                        mapSports[s.code] = {
                            name: s.sport_name,
                            code: s.code,
                            img: '../' + s.image_url,
                            type: s.type
                        };
                    });
                });
        }

        function loadMapGrounds() {
            return fetch('../area-map/get_ground.php')
                .then(res => res.json())
                .then(data => {
                    if (!mapCanvas) return;
                    mapCanvas.clear();
                    data.forEach(g => {
                        createMapCourt(
                            g.sport_code, g.name,
                            parseFloat(g.pos_x), parseFloat(g.pos_y),
                            g.capacity || 2,
                            parseFloat(g.angle || 0),
                            parseFloat(g.scale_x || 1),
                            parseFloat(g.scale_y || 1),
                            g.groundID,
                            g.z_index
                        );
                    });
                    if (mapActiveGroundID) highlightMapGround(mapActiveGroundID);
                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP TẠO OBJECT SÂN (chỉ xem) ======
        // ═══════════════════════════════════════════════════════════════
        function createMapCourt(code, id, x, y, capacity, angle, scaleX, scaleY, groundID, zIndex) {
            const sp = mapSports[code];
            if (!sp) return;

            fabric.Image.fromURL(sp.img, function (img) {
                const MAX_SIZE = 60;
                const scale = Math.min(MAX_SIZE / img.width, MAX_SIZE / img.height);
                img.set({ left: 0, top: 0, originX: 'center', originY: 'center', scaleX: scale, scaleY: scale, angle: 0 });

                const lbl = new fabric.Text(id, {
                    left: 0, top: 0, originX: 'center', originY: 'center',
                    fontSize: 12, fontWeight: '600', fill: '#1e293b'
                });

                const group = new fabric.Group([img, lbl], {
                    left: x, top: y,
                    angle: angle, scaleX: scaleX, scaleY: scaleY,
                    originX: 'center', originY: 'center',
                    selectable: false, hasControls: false, evented: true,
                    courtData: { groundID, type: code, id, capacity, mode: sp.type }
                });

                if (!mapCanvas) return;
                mapCanvas.add(group);
                mapCanvas.moveTo(group, zIndex);
                mapCanvas.renderAll();
            });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP HIGHLIGHT SÂN ======
        // ═══════════════════════════════════════════════════════════════
        function highlightMapGround(groundID) {
            if (!mapCanvas) return;
            mapCanvas.getObjects().forEach(obj => {
                if (!obj.courtData) return;
                if (obj.courtData.groundID == groundID) {
                    obj.set({ opacity: 1, shadow: new fabric.Shadow({ color: 'rgba(79,70,229,0.6)', blur: 20, offsetX: 0, offsetY: 0 }) });
                } else {
                    obj.set({ opacity: 0.55, shadow: null });
                }
            });
            mapCanvas.renderAll();
        }

        function clearMapHighlight() {
            if (!mapCanvas) return;
            mapCanvas.getObjects().forEach(obj => { if (obj.courtData) obj.set({ opacity: 1, shadow: null }); });
            mapCanvas.renderAll();
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP CLICK SÂN → CHUYỂN SANG BẢNG, ẨN TABS ======
        // Khi user click sân trên canvas map:
        //   1. Đánh dấu openedFromMap = true
        //   2. Chuyển về chế độ bảng (switchToTableView sẽ ẩn tabs)
        //   3. Kích hoạt đúng tab sân (để load lịch) nhưng KHÔNG hiện sidebar
        // ═══════════════════════════════════════════════════════════════
        function selectGroundFromMap(groundID, groundName) {
            if (!groundID) return;

            // Highlight trên map
            mapActiveGroundID = groundID;
            highlightMapGround(groundID);

            // Tìm tab tương ứng
            const tab = document.querySelector(`.court-tab[data-ground-id="${groundID}"]`);
            if (!tab) return;

            // ====== Đánh dấu nguồn = map → ẩn tabs khi về bảng ======
            openedFromMap = true;

            // Chuyển sang chế độ bảng (gọi switchToTableView để ẩn tabs)
            switchToTableView();

            // Load dữ liệu lịch cho sân được chọn
            // Không truyền index S nữa, chỉ dùng groundID qua btn
            changeCourt(null, tab);

            // Scroll tab vào view (dù ẩn nhưng giữ state)
            tab.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

            // Ẩn hint
            const hint = document.getElementById('map-hint');
            if (hint) hint.style.opacity = '0';
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MAP ZOOM CONTROLS ======
        // ═══════════════════════════════════════════════════════════════
        function mapZoomIn() { if (!mapCanvas) return; mapCanvas.setZoom(Math.min(6, mapCanvas.getZoom() * 1.2)); updateMapZoomLabel(); }
        function mapZoomOut() { if (!mapCanvas) return; mapCanvas.setZoom(Math.max(0.12, mapCanvas.getZoom() / 1.2)); updateMapZoomLabel(); }
        function mapResetZoom() { if (!mapCanvas) return; mapCanvas.setZoom(1); mapCanvas.viewportTransform = [1, 0, 0, 1, 0, 0]; mapCanvas.renderAll(); updateMapZoomLabel(); }
        function updateMapZoomLabel() {
            // Cập nhật cả label trong map-zoom-bar (trong map wrapper)
            const lbl = document.getElementById('map-zoom-label');
            if (lbl && mapCanvas) lbl.textContent = Math.round(mapCanvas.getZoom() * 100) + '%';
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MOBILE ACTIONS SHEET ======
        // ═══════════════════════════════════════════════════════════════
        function openActionsSheet() {
            document.getElementById('actions-backdrop').classList.add('visible');
            requestAnimationFrame(() => document.getElementById('actions-sheet').classList.add('open'));
        }
        function closeActionsSheet() {
            document.getElementById('actions-sheet').classList.remove('open');
            document.getElementById('actions-backdrop').classList.remove('visible');
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MỞ TIMETABLE TỪ DANH SÁCH MÔN (không phải từ map) ======
        // ═══════════════════════════════════════════════════════════════
        function openTimetable(sportID, sportName) {
            currentSportID = sportID;
            // ====== Reset: mở từ danh sách → hiện tabs bình thường ======
            openedFromMap = false;

            const title = 'Sân ' + sportName;
            document.getElementById('current-club-title').innerText = title;
            document.getElementById('current-club-title-m').innerText = title;
            document.getElementById('view-clubs').classList.add('view-hidden');
            document.getElementById('view-timetable').classList.remove('view-hidden');

            // Reset map highlight
            mapActiveGroundID = null;
            clearMapHighlight();

            // Reload grounds cho map nếu đã init
            if (mapInitialized) loadMapGrounds();

            // Mặc định hiển thị chế độ bảng với tabs
            switchToTableView();

            fetch(`get_all_grounds_by_sport.php?sportID=${sportID}`)
                .then(res => res.json())
                .then(data => renderCourts(data));
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== RENDER COURT TABS ======
        // ═══════════════════════════════════════════════════════════════
        function renderCourts(grounds) {
            const container = document.getElementById('court-tabs-container');
            const timetableContent = document.getElementById('timetable-content');
            container.innerHTML = '';

            if (!grounds || grounds.length === 0) {
                document.getElementById('selected-court-label').innerText = 'Chưa có sân';
                document.getElementById('selected-court-label-m').innerText = 'Chưa có sân';
                document.getElementById('court-limit-badge').classList.add('hidden');
                document.getElementById('court-limit-badge-m').classList.add('hidden');
                timetableContent.innerHTML = `
                <div class="w-full h-full flex flex-col items-center justify-center text-center">
                    <i class="bi bi-exclamation-circle text-4xl text-slate-300 mb-4"></i>
                    <div class="text-lg font-bold text-slate-400 uppercase">Không có sân</div>
                    <div class="text-sm text-slate-400 mt-2">Vui lòng thêm sân để sử dụng</div>
                </div>`;
                return;
            }

            timetableContent.innerHTML = originalTableHTML;
            const savedGroundID = sessionStorage.getItem('reopen_ground_id');

            grounds.forEach((g, i) => {
                const isActive = (savedGroundID && g.groundID == savedGroundID) || (!savedGroundID && i == 0);
                // ====== Hiển thị g.name thay vì index S ======
                // Nút tab dùng g.name (ví dụ: "S1", "Sân A", tuỳ DB)
                // data-ground-id dùng để changeCourt tra cứu ground
                container.innerHTML += `
                <button data-ground-id="${g.groundID}" onclick="changeCourt(null, this)"
                    class="court-tab w-8 h-8 rounded-md border bg-white shadow-sm text-[9px] font-black transition-all ${isActive ? 'active' : 'text-slate-400'}"
                    title="${g.name}">
                    ${g.name}
                </button>`;
            });

            renderLockGroundList(grounds);
            renderOpenCloseGroundList(grounds);
            currentGrounds = grounds;

            const targetBtn = savedGroundID
                ? container.querySelector(`[data-ground-id="${savedGroundID}"]`)
                : container.querySelector('.court-tab');

            if (targetBtn) {
                // ====== changeCourt truyền null ======
                changeCourt(null, targetBtn);
                selectedBooking.groundID = targetBtn.dataset.groundId;
            }
            sessionStorage.removeItem('reopen_ground_id');
            setTimeout(bindDayHeaderClick, 50);
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== CHANGE COURT (chuyển sân active) ======
        // Tham số index đã bỏ (không còn dùng để lấy tên S).
        // Giữ nguyên chữ ký hàm (index, btn) để không vỡ các chỗ gọi cũ,
        // nhưng index bị bỏ qua — tên lấy từ ground.name qua groundID.
        // ═══════════════════════════════════════════════════════════════
        function changeCourt(index, btn) {
            const groundID = btn.dataset.groundId;
            selectedBooking.groundID = groundID;

            const ground = currentGrounds.find(g => g.groundID == groundID);
            currentCourtName = ground ? 'Sân ' + ground.name : 'Sân';

            document.getElementById('selected-court-label').innerText = currentCourtName;
            document.getElementById('selected-court-label-m').innerText = currentCourtName;

            document.querySelectorAll('.court-tab').forEach(el => {
                el.classList.remove('active');
                el.classList.add('text-slate-400');
            });
            btn.classList.add('active');
            btn.classList.remove('text-slate-400');

            const badge = document.getElementById('court-limit-badge');
            const badgeM = document.getElementById('court-limit-badge-m');
            if (ground) {
                badge.innerText = `${ground.weekly_limit}/tuần`;
                badgeM.innerText = `${ground.weekly_limit}/tuần`;
                badge.classList.remove('hidden');
                badgeM.classList.remove('hidden');
            }

            document.querySelectorAll('.grid-cell').forEach(cell => {
                cell.className = 'grid-cell cell-available';
                cell.innerHTML = '';
            });

            fetch(`get_booked_slots.php?groundID=${groundID}&week_offset=<?= $week_offset ?>`)
                .then(res => res.json())
                .then(data => {
                    // ====== Hỗ trợ cả format cũ (array) và format mới (object) ======
                    if (Array.isArray(data)) {
                        // Format cũ: giữ nguyên hoàn toàn (môn tập thể không đổi server)
                        currentSportType = 'team';
                        currentSportCapacity = 2;
                        markBookedSlots(data);
                    } else {
                        // Format mới: có sport_type, sport_capacity, bookings
                        currentSportType = data.sport_type || 'team';
                        currentSportCapacity = data.sport_capacity || 2;
                        markBookedSlots(data.bookings, data.sport_type, data.sport_capacity);
                    }
                    disablePastSlots();
                    return fetch(`get_locked_slots.php?groundID=${groundID}&week_offset=<?= $week_offset ?>`);
                })
                .then(r => r.json())
                .then(markLockedSlots)
                .then(() => {
                    const g = currentGrounds.find(g => g.groundID == groundID);
                    if (g) disableClosedHours(g.open_time, g.close_time);
                    setTimeout(bindDayHeaderClick, 50);
                });
        }
        // ═══════════════════════════════════════════════════════════════
        // ====== BIND DAY HEADER CLICK (mobile 1-day view) ======
        // ═══════════════════════════════════════════════════════════════
        function bindDayHeaderClick() {
            const headers = document.querySelectorAll('.grid-table thead th');
            headers.forEach((th, index) => {
                if (index === 0) return;
                th.onclick = () => {
                    const table = document.querySelector('.grid-table');
                    const isSelected = th.classList.contains('current-day-col') && table.classList.contains('view-1-day');
                    if (isSelected) {
                        table.classList.remove('view-1-day');
                        document.querySelectorAll('.current-day-col').forEach(el => el.classList.remove('current-day-col'));
                        activeDayColIndex = -1;
                    } else {
                        table.classList.add('view-1-day');
                        activeDayColIndex = index;
                        applyDayColumn(index);
                    }
                };
            });
        }

        function applyDayColumn(colIndex) {
            document.querySelectorAll('.current-day-col').forEach(el => el.classList.remove('current-day-col'));
            const headers = document.querySelectorAll('.grid-table thead th');
            if (headers[colIndex]) headers[colIndex].classList.add('current-day-col');
            document.querySelectorAll('.grid-table tbody tr').forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells[colIndex]) cells[colIndex].classList.add('current-day-col');
            });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== CHUYỂN TUẦN ======
        // ═══════════════════════════════════════════════════════════════
        function changeWeek(offset) {
            const url = new URL(window.location.href);
            url.searchParams.set('week_offset', offset);
            if (currentSportID) {
                url.searchParams.set('sportID', currentSportID);
                const activeGroundID = document.querySelector('.court-tab.active')?.getAttribute('data-ground-id');
                if (activeGroundID) sessionStorage.setItem('reopen_ground_id', activeGroundID);
            }
            window.location.href = url.href;
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== BACK VỀ DANH SÁCH MÔN ======
        // ═══════════════════════════════════════════════════════════════
        function backToClubs() {
            document.getElementById('view-timetable').classList.add('view-hidden');
            document.getElementById('view-clubs').classList.remove('view-hidden');
            const url = new URL(window.location.href);
            url.searchParams.delete('sportID');
            window.history.replaceState({}, '', url.href);
            currentSportID = null;
            sessionStorage.clear();
            document.querySelector('.grid-table')?.classList.remove('view-1-day');
            activeDayColIndex = -1;
            // Reset map
            mapActiveGroundID = null;
            clearMapHighlight();
            // Reset flag
            openedFromMap = false;
            // Reset về bảng (hiện tabs)
            showCourtTabs();
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MARK BOOKED SLOTS ======
        // sportType và capacity chỉ dùng cho môn cá nhân.
        // Môn tập thể: giữ nguyên logic cũ hoàn toàn.
        // ═══════════════════════════════════════════════════════════════
        function markBookedSlots(bookings, sportType, capacity) {
            // ── Nếu không truyền hoặc là môn tập thể: logic cũ ──────────
            if (!sportType || sportType === 'team') {
                bookings.forEach(b => {
                    document.querySelectorAll('.grid-cell').forEach(cell => {
                        if (cell.dataset.day === b.booking_date && cell.dataset.time === `${b.start_time}-${b.end_time}`) {
                            cell.classList.remove('cell-available');
                            cell.classList.add('cell-booked');
                            cell.innerHTML = `
                    <div class="cell-content" style="position:relative">
                        <div style="font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;width:100%">${b.full_name}</div>
                        <div style="opacity:0.7;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;width:100%">${b.email}</div>
                        <button onclick="event.stopPropagation();cancelBooking(${b.id})"
                            style="position:absolute;top:2px;right:2px;background:rgba(255,255,255,0.9);border:none;border-radius:50%;width:18px;height:18px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#ef4444;font-size:11px;padding:0">
                            <i class="bi bi-x-circle-fill"></i>
                        </button>
                    </div>`;
                        }
                    });
                });
                return; // ← dừng tại đây, không chạy logic cá nhân
            }

            // ── Môn cá nhân: gom booking theo (ngày + giờ) ──────────────
            // Map key: "day|time" → array of bookings
            const slotMap = {};
            bookings.forEach(b => {
                const key = `${b.booking_date}|${b.start_time}-${b.end_time}`;
                if (!slotMap[key]) slotMap[key] = [];
                slotMap[key].push(b);
            });

            document.querySelectorAll('.grid-cell').forEach(cell => {
                const key = `${cell.dataset.day}|${cell.dataset.time}`;
                if (!slotMap[key]) return; // ô trống, giữ nguyên

                const list = slotMap[key];
                const count = list.length;
                const cap = capacity || 2;
                const isFull = count >= cap;

                cell.classList.remove('cell-available');
                cell.classList.add(isFull ? 'cell-booked-full' : 'cell-booked-partial');

                // Lưu data để dùng khi click
                cell._individualBookings = list;
                cell._slotCapacity = cap;

                // Màu nền: đỏ nhạt nếu kín, xanh nhạt nếu còn chỗ
                const bgColor = isFull ? '#fee2e2' : '#ecfdf5';
                const textColor = isFull ? '#dc2626' : '#059669';
                const borderColor = isFull ? '#fca5a5' : '#6ee7b7';

                cell.innerHTML = `
            <div class="cell-content" style="position:relative;cursor:pointer;">
                <div style="
                    font-size:13px;
                    font-weight:900;
                    color:${textColor};
                    line-height:1;
                ">${count}/${cap}</div>
                <div style="
                    font-size:8px;
                    color:${textColor};
                    opacity:0.75;
                    margin-top:1px;
                ">${isFull ? 'Kín' : 'Còn chỗ'}</div>
            </div>`;

                cell.style.background = bgColor;
                cell.style.outline = `2px solid ${borderColor}`;
                cell.style.outlineOffset = '-2px';
                cell.style.cursor = 'pointer';

                // Click → mở panel danh sách
                cell.onclick = (e) => {
                    e.stopPropagation();
                    openIndividualDetailPanel(list, cap, cell.dataset.day, cell.dataset.time);
                };
            });
        }


        // ═══════════════════════════════════════════════════════════════
        // ====== INDIVIDUAL DETAIL PANEL ======
        // ═══════════════════════════════════════════════════════════════
        function openIndividualDetailPanel(bookings, capacity, day, time) {
            document.getElementById('idp-title').innerText = `Danh sách đặt sân`;
            document.getElementById('idp-subtitle').innerText =
                `${day} · ${time} · ${bookings.length}/${capacity} chỗ`;

            const list = document.getElementById('idp-list');
            if (bookings.length === 0) {
                list.innerHTML = `<p class="text-xs text-slate-400 text-center py-4">Chưa có ai đặt</p>`;
            } else {
                list.innerHTML = bookings.map((b, i) => `
            <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-xs flex-shrink-0">
                    ${i + 1}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-xs font-bold text-slate-700 truncate">${b.full_name}</div>
                    <div class="text-[10px] text-slate-400 truncate">${b.email}</div>
                </div>
                <button onclick="cancelBooking(${b.id})"
                    class="w-6 h-6 rounded-full bg-red-50 flex items-center justify-center text-red-400 hover:bg-red-100 transition flex-shrink-0">
                    <i class="bi bi-x text-xs"></i>
                </button>
            </div>
        `).join('');
            }

            document.getElementById('individual-detail-panel').classList.remove('hidden');
        }

        function closeIndividualPanel(event) {
            // Nếu click backdrop (không phải nội dung bên trong) thì đóng
            if (!event || event.target === document.getElementById('individual-detail-panel')) {
                document.getElementById('individual-detail-panel').classList.add('hidden');
            }
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== DISABLE PAST SLOTS ======
        // ═══════════════════════════════════════════════════════════════
        function disablePastSlots() {
            const now = new Date();
            const maxDate = new Date();
            maxDate.setDate(now.getDate() + 14);
            document.querySelectorAll('.grid-cell').forEach(cell => {
                const day = cell.dataset.day; const time = cell.dataset.time;
                if (!day || !time) return;
                const [d, m] = day.split('/');
                const [h] = time.split('-')[0].split(':');
                const cellTime = new Date(new Date().getFullYear(), m - 1, d, h, 0);
                if (cellTime < now || cellTime > maxDate) {
                    cell.classList.remove('cell-available');
                    cell.classList.add('cell-past');
                    cell.onclick = null;
                }
            });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== MARK LOCKED SLOTS ======
        // ═══════════════════════════════════════════════════════════════
        function markLockedSlots(locks) {
            locks.forEach(l => {
                document.querySelectorAll('.grid-cell').forEach(cell => {
                    if (cell.dataset.day !== formatVNDate(l.lock_date)) return;
                    const [slotStart, slotEnd] = cell.dataset.time.split('-');
                    const lockStart = l.start_time.slice(0, 5);
                    const lockEnd = l.end_time.slice(0, 5);
                    let lockStartMin = toMin(lockStart), lockEndMin = toMin(lockEnd);
                    if (lockEndMin <= lockStartMin) lockEndMin += 24 * 60;
                    let slotStartMin = toMin(slotStart), slotEndMin = toMin(slotEnd);
                    if (slotEndMin <= slotStartMin) slotEndMin += 24 * 60;
                    if (slotStartMin < lockEndMin && slotEndMin > lockStartMin) {
                        cell.classList.remove('cell-available', 'cell-past');
                        cell.classList.add('cell-locked');
                        cell.setAttribute('data-lock-group', l.lock_date);
                        cell.innerHTML = `
                            <div class="cell-content text-red-500 relative group">
                                <i class="bi bi-lock-fill text-[14px]"></i>
                                <div class="lock-tooltip-box">
                                    <div class="bg-white text-slate-800 text-[10px] py-2 px-3 rounded-xl shadow-lg border border-slate-300 relative">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <i class="bi bi-info-circle-fill text-red-400 text-[10px]"></i>
                                            <span class="font-black uppercase tracking-wider text-[8px] text-slate-500">Lý do khóa</span>
                                        </div>
                                        
                                        <p class="text-slate-700 leading-tight font-medium break-words whitespace-normal text-left md:text-center">
                                            ${l.note || 'Không có lý do'}
                                        </p>
                                        <div class="lock-tooltip-arrow absolute h-2 w-2 bg-white rotate-45 -top-1 border-l border-t border-slate-300"></div>
                                    </div>
                                </div>
                                <span class="unlock-tag" 
                                    onclick="handleUnlockClick(event, '${l.lock_date}', '${selectedBooking.groundID}')">
                                    Huỷ khoá
                                </span>
                        </div>`;
                        cell.onmouseenter = () => highlightGroup(l.lock_date, true);
                        cell.onmouseleave = () => highlightGroup(l.lock_date, false);
                        cell.onclick = (e) => {
                            document.querySelectorAll('.cell-locked').forEach(c => c.classList.remove('active-lock'));
                            document.querySelectorAll(`[data-lock-group="${l.lock_date}"]`).forEach(c => c.classList.add('active-lock'));
                            e.stopPropagation();
                        };
                    }
                });
            });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== DISABLE CLOSED HOURS ======
        // ═══════════════════════════════════════════════════════════════
        function disableClosedHours(open, close) {
            const openMin = toMin(open.slice(0, 5));
            const closeMin = toMin(close.slice(0, 5));
            document.querySelectorAll('.grid-cell').forEach(cell => {
                const [start] = cell.dataset.time.split('-');
                const startMin = toMin(start);
                if (startMin < openMin || startMin >= closeMin) {
                    cell.classList.remove('cell-available');
                    cell.classList.add('cell-closed');
                    cell.onclick = null;
                }
            });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== ADD GROUND MODAL ======
        // ═══════════════════════════════════════════════════════════════
        function openAddGroundModal() {
            if (!currentSportID) return alert("Chọn môn trước");
            document.getElementById('add-ground-modal').classList.remove('hidden');
        }
        function closeAddGroundModal() { document.getElementById('add-ground-modal').classList.add('hidden'); }
        function submitAddGround() {
            const name = document.getElementById('ground-name').value.trim();
            if (!name) return alert("Nhập tên sân");
            const fd = new FormData();
            fd.append('name', name); fd.append('sportID', currentSportID);
            fetch('./handle_add_ground.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        closeAddGroundModal();
                        fetch(`get_all_grounds_by_sport.php?sportID=${currentSportID}`)
                            .then(res => res.json()).then(renderCourts);
                        if (mapInitialized) loadMapGrounds();
                    } else alert("Đã xảy ra lỗi hệ thống");
                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== LOCK PANEL ======
        // ═══════════════════════════════════════════════════════════════
        function openLockPanelManual() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('lock-from-date').value = today;
            document.getElementById('lock-to-date').value = today;
            renderHourOptions();
            document.getElementById('lock-from-hour').value = "06:00";
            document.getElementById('lock-to-hour').value = "07:00";
            const panel = document.getElementById('lock-panel');
            panel.classList.remove('hidden');
            setTimeout(() => panel.classList.add('show'), 10);
        }
        function closeLockPanel() { const p = document.getElementById('lock-panel'); p.classList.remove('show'); setTimeout(() => p.classList.add('hidden'), 300); }
        function submitLock() {
            const fromDate = document.getElementById('lock-from-date').value;
            const fromHour = document.getElementById('lock-from-hour').value;
            const toDate = document.getElementById('lock-to-date').value;
            const toHour = document.getElementById('lock-to-hour').value;
            // Lấy thêm giá trị note
            const note = document.getElementById('lock-note').value.trim();

            if (!fromDate || !toDate) return alert("Chọn ngày");
            if (fromDate > toDate) return alert("Ngày không hợp lệ");
            if (fromDate === toDate && fromHour >= toHour) return alert("Giờ không hợp lệ");
            const checked = document.querySelectorAll('.lock-ground-checkbox:checked');
            if (checked.length === 0) return alert("Chọn ít nhất 1 sân");
            const fd = new FormData();
            fd.append('from', fromDate + ' ' + fromHour);
            fd.append('to', toDate + ' ' + toHour);
            // 2. Đưa note vào FormData để gửi lên server
            fd.append('note', note);
            checked.forEach(c => fd.append('grounds[]', c.value));
            fetch('./handle_lock_ground.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        alert("Khoá sân thành công");
                        document.getElementById('lock-note').value = ''; // Xóa trắng ô nhập sau khi thành công
                        closeLockPanel(); reloadCurrentGround();
                    }
                    else alert("Đã có lỗi xảy ra trong hệ thống");
                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== SETTING PANEL ======
        // ═══════════════════════════════════════════════════════════════
        function openSettingModal() {

            if (!currentSportID) {
                return alert("Chọn môn trước");
            }

            const panel = document.getElementById('setting-panel');

            panel.classList.remove('hidden');

            setTimeout(() => {
                panel.classList.add('show');
            }, 10);

            fetch(`get_sport_limit.php?sportID=${currentSportID}`)
                .then(r => r.json())
                .then(data => {

                    document.getElementById('weekly-limit-input').value =
                        data.weekly_limit ?? 0;

                    document.getElementById('staff-weekly-limit-input').value =
                        data.staff_weekly_limit ?? 0;

                    document.getElementById('member-weekly-limit-input').value =
                        data.member_weekly_limit ?? 0;

                });
        }
        function closeSettingPanel() { const p = document.getElementById('setting-panel'); p.classList.remove('show'); setTimeout(() => p.classList.add('hidden'), 300); }
        function saveGroundSetting() {

            const weeklyLimit = document.getElementById('weekly-limit-input').value;
            const staffLimit = document.getElementById('staff-weekly-limit-input').value;
            const memberLimit = document.getElementById('member-weekly-limit-input').value;

            if (!weeklyLimit || weeklyLimit <= 0) {
                return alert("Nhập giới hạn thành viên ngoài CLB");
            }

            if (!staffLimit || staffLimit <= 0) {
                return alert("Nhập giới hạn cán bộ");
            }

            if (!memberLimit || memberLimit <= 0) {
                return alert("Nhập giới hạn thành viên CLB");
            }

            fetch('save_ground_setting.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sportID: currentSportID,
                    weekly_limit: weeklyLimit,
                    staff_weekly_limit: staffLimit,
                    member_weekly_limit: memberLimit
                })
            })
                .then(r => r.json())
                .then(data => {

                    if (data.success) {

                        currentGrounds.forEach(g => {
                            g.weekly_limit = weeklyLimit;
                            g.staff_weekly_limit = staffLimit;
                            g.member_weekly_limit = memberLimit;
                        });

                        const badge = document.getElementById('court-limit-badge');
                        const badgeM = document.getElementById('court-limit-badge-m');

                        badge.innerText = `${weeklyLimit}/tuần`;
                        badge.classList.remove('hidden');

                        badgeM.innerText = `${weeklyLimit}/tuần`;
                        badgeM.classList.remove('hidden');

                        alert("Đã lưu");
                        closeSettingPanel();

                    } else {
                        alert("Lưu thất bại");
                    }

                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== OPEN/CLOSE PANEL ======
        // ═══════════════════════════════════════════════════════════════
        function openOpenClosePanel() {
            const panel = document.getElementById('open-close-panel');
            const activeBtn = document.querySelector('.court-tab.active');
            if (!activeBtn) return alert("Chọn sân");
            const ground = currentGrounds.find(g => g.groundID == activeBtn.dataset.groundId);
            if (ground) {
                document.getElementById('open-time-input').value = ground.open_time.slice(0, 5);
                document.getElementById('close-time-input').value = ground.close_time.slice(0, 5);
            }
            panel.classList.remove('hidden');
            setTimeout(() => panel.classList.add('show'), 10);
        }
        function closeOpenClosePanel() { const p = document.getElementById('open-close-panel'); p.classList.remove('show'); setTimeout(() => p.classList.add('hidden'), 300); }
        function saveOpenCloseTime() {
            const open = document.getElementById('open-time-input').value;
            const close = document.getElementById('close-time-input').value;
            if (!open || !close) return alert("Chọn giờ");
            const checked = document.querySelectorAll('.openclose-ground-checkbox:checked');
            if (checked.length == 0) return alert("Chọn sân");
            let grounds = [...checked].map(c => c.value);
            fetch("save_ground_open_close.php", {
                method: "POST", headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ open_time: open, close_time: close, grounds })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        grounds.forEach(id => { const g = currentGrounds.find(x => x.groundID == id); if (g) { g.open_time = open; g.close_time = close; } });
                        alert("Đã lưu"); closeOpenClosePanel(); reloadCurrentGround();
                    } else alert("Lỗi hệ thống");
                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== CANCEL BOOKING ======
        // ═══════════════════════════════════════════════════════════════
        function cancelBooking(bookingID) {
            if (!confirm("Bạn có chắc muốn huỷ lịch này?")) return;
            fetch('handle_cancel_booking.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bookingID })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') { alert("Đã huỷ thành công"); reloadCurrentGround(); }
                    else alert(data.message);
                });
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== UNLOCK GROUND ======
        // ═══════════════════════════════════════════════════════════════
        function handleUnlockClick(event, lockDate, groundID) {
            event.stopPropagation();
            if (confirm(`Bạn có chắc muốn mở khoá toàn bộ các ô trong ngày ${lockDate}?`)) {
                fetch('handle_unlock_ground.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ groundID, from: lockDate + ' 00:00', to: lockDate + ' 23:59' })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) { alert("Đã huỷ khoá thành công"); reloadCurrentGround(); }
                        else alert("Huỷ thất bại");
                    });
            }
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== RELOAD CURRENT GROUND ======
        // ═══════════════════════════════════════════════════════════════
        function reloadCurrentGround() {
            const activeBtn = document.querySelector('.court-tab.active');
            // ====== index không cần thiết nữa, truyền null ======
            if (activeBtn) changeCourt(null, activeBtn);
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== RENDER PANEL LISTS ======
        // ═══════════════════════════════════════════════════════════════
        function renderLockGroundList(grounds) {
            document.getElementById('lock-ground-list').innerHTML = grounds.map(g =>
                `<label class="flex items-center gap-2"><input type="checkbox" value="${g.groundID}" class="lock-ground-checkbox"><span>${g.name}</span></label>`
            ).join('');
        }

        function renderOpenCloseGroundList(grounds) {
            document.getElementById('openclose-ground-list').innerHTML = grounds.map(g =>
                `<label class="flex items-center gap-2"><input type="checkbox" value="${g.groundID}" class="openclose-ground-checkbox"><span>${g.name}</span></label>`
            ).join('');
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== GENERATE TIME OPTIONS ======
        // ═══════════════════════════════════════════════════════════════
        function renderHourOptions() {
            const fromSelect = document.getElementById('lock-from-hour');
            const toSelect = document.getElementById('lock-to-hour');
            fromSelect.innerHTML = toSelect.innerHTML = '';
            for (let h = 6; h <= 21; h++) {
                const hour = String(h).padStart(2, '0') + ':00';
                fromSelect.innerHTML += `<option value="${hour}">${hour}</option>`;
                toSelect.innerHTML += `<option value="${hour}">${hour}</option>`;
            }
        }

        function generateTimeOptions() {
            const openSelect = document.getElementById("open-time-input");
            const closeSelect = document.getElementById("close-time-input");
            for (let i = 0; i < 24; i++) {
                const hour = i.toString().padStart(2, '0') + ":00";
                openSelect.innerHTML += `<option value="${hour}">${hour}</option>`;
                closeSelect.innerHTML += `<option value="${hour}">${hour}</option>`;
            }
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== HELPER FUNCTIONS ======
        // ═══════════════════════════════════════════════════════════════
        function highlightGroup(groupId, active) {
            document.querySelectorAll(`[data-lock-group="${groupId}"]`).forEach(cell => cell.classList.toggle('highlight-group', active));
        }

        function toMin(t) { const [h, m] = t.split(':'); return +h * 60 + +m; }
        function formatVNDate(date) { const [y, m, d] = date.split('-'); return `${d.padStart(2, '0')}/${m.padStart(2, '0')}`; }

        document.addEventListener('click', e => {
            if (!e.target.closest('.cell-locked'))
                document.querySelectorAll('.cell-locked').forEach(c => c.classList.remove('active-lock'));
        });

        // ═══════════════════════════════════════════════════════════════
        // ====== TOGGLE SIDEBAR (mobile) ======
        // ═══════════════════════════════════════════════════════════════
        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (overlay) { overlay.classList.toggle('opacity-0'); overlay.classList.toggle('pointer-events-none'); }
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== CLUB VIEW SWITCH (Bảng / Giả lập ở màn chọn môn) ======
        // Chỉ hoạt động ở view-clubs, không liên quan tới view-timetable
        // ═══════════════════════════════════════════════════════════════
        function switchClubView(mode) {
            const listView = document.getElementById('clubs-list-view');
            const mapView = document.getElementById('clubs-map-view');
            const tabBang = document.getElementById('tab-bang');
            const tabGialap = document.getElementById('tab-gialap');

            if (mode === 'gialap') {
                listView.classList.add('hidden');
                mapView.classList.remove('hidden');
                tabGialap.classList.add('bg-indigo-600', 'text-white', 'shadow-sm');
                tabGialap.classList.remove('text-slate-400');
                tabBang.classList.remove('bg-indigo-600', 'text-white', 'shadow-sm');
                tabBang.classList.add('text-slate-400');
                // ====== Lắng nghe message từ iframe map khi user click sân ======
                window.addEventListener('message', onMapGroundClick);
            } else {
                listView.classList.remove('hidden');
                mapView.classList.add('hidden');
                tabBang.classList.add('bg-indigo-600', 'text-white', 'shadow-sm');
                tabBang.classList.remove('text-slate-400');
                tabGialap.classList.remove('bg-indigo-600', 'text-white', 'shadow-sm');
                tabGialap.classList.add('text-slate-400');
                window.removeEventListener('message', onMapGroundClick);
            }
        }

        // ═══════════════════════════════════════════════════════════════
        // ====== NHẬN SỰ KIỆN CLICK SÂN TỪ IFRAME (view-clubs giả lập) ======
        // Khi click sân từ iframe map ở màn chọn môn:
        //   openTimetable (openedFromMap = false, tabs hiện bình thường)
        //   Sau đó chọn đúng sân qua changeCourt
        // ═══════════════════════════════════════════════════════════════
        function onMapGroundClick(event) {
            if (event.origin !== window.location.origin) return;
            const data = event.data;
            if (data && data.type === 'groundClick') {
                // Mở từ iframe → coi như mở thường (hiện tabs)
                openTimetable(data.sportID, data.sportName);

                const waitAndSelect = setInterval(() => {
                    const btn = document.querySelector(`.court-tab[data-ground-id="${data.groundID}"]`);
                    if (btn) {
                        clearInterval(waitAndSelect);
                        changeCourt(null, btn);
                    }
                }, 100);
            }
        }
    </script>
</body>

</html>
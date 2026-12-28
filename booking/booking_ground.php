<?php

// Giao diện thành viên chọn môn, sân và khung giờ đặt sân.

session_start();
require_once '../includes/get_user.php';
require_once './get_my_grounds.php';
require_once './get_sports.php';
require_once '../includes/auth_member.php';

$week_offset = isset($_GET['week_offset']) ? (int) $_GET['week_offset'] : 0;
$active_sport_id = isset($_GET['sportID']) ? (int) $_GET['sportID'] : null;
$active_ground_id = isset($_GET['groundID']) ? (int) $_GET['groundID'] : null;
$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'map';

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

$monday = new DateTime();
$monday->modify('monday this week');
if ($week_offset !== 0) {
    $monday->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' week');
}
$start = $monday->format('Y-m-d');
$jsMonday = $start;
$endDate = clone $monday;
$endDate->modify('+6 day');
$end = $endDate->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt sân</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/member/booking_ground.css">
    <style>
        /* ── Toggle switch ── */
        .view-toggle-bar {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 3px;
            gap: 2px;
        }

        .view-toggle-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            background: transparent;
            color: #64748b;
            white-space: nowrap;
        }

        .view-toggle-btn.active {
            background: white;
            color: #4f46e5;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.10);
        }

        .view-toggle-btn i {
            font-size: 12px;
        }

        /* ── Body layout ── */
        .page-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
            position: relative;
        }

        /* ── Panel header cố định ── */
        .panel-header {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px 8px;
            background: white;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 22px 22px 0 0;
        }

        /* ── Panel body chiếm phần còn lại ── */
        .panel-body {
            flex: 1;
            min-height: 0;
            position: relative;
            overflow: hidden;
        }

        /* ── Map view ── */
        #view-map {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
        }

        #map-iframe-wrapper {
            flex: 1;
            position: relative;
            overflow: hidden;
            background: #f0f2f5;
        }

        #map-iframe-wrapper iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }

        #map-hint-overlay {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(79, 70, 229, 0.92);
            color: white;
            padding: 7px 18px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.3px;
            pointer-events: none;
            z-index: 10;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 6px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateX(-50%) translateY(0);
            }

            50% {
                transform: translateX(-50%) translateY(-5px);
            }
        }

        /* ── Table (danh sách môn) view ── */
        #view-clubs-panel {
            position: absolute;
            inset: 0;
            overflow-y: auto;
            padding: 16px;
        }

        #inline-club-title {
            white-space: nowrap;
            /* không xuống dòng */
            overflow: hidden;
            /* ẩn phần dư */
            text-overflow: ellipsis;
            /* ... nếu dài */
        }

        /* ── Timetable panel slide từ phải lên (overlay trên map) ── */
        #inline-timetable-panel {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            background: white;
            z-index: 20;
            transform: translateY(100%);
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            pointer-events: none;
        }

        #inline-timetable-panel.open {
            transform: translateY(0);
            pointer-events: auto;
        }

        #inline-timetable-panel .tt-header {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 14px;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }

        #inline-timetable-panel .tt-body {
            flex: 1;
            min-height: 0;
            overflow: auto;
        }

        /* ── Bảng lịch cho chế độ Bảng (Table mode) ── */
        #view-timetable-panel {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            background: white;
            z-index: 20;
            transform: translateY(100%);
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            pointer-events: none;
        }

        #view-timetable-panel.open {
            transform: translateY(0);
            pointer-events: auto;
        }

        #view-timetable-panel .tt-header {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 14px;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }

        #view-timetable-panel .tt-body {
            flex: 1;
            min-height: 0;
            display: flex;
            overflow: hidden;
        }

        /* ── Right panel xác nhận ── */
        #right-panel,
        #inline-right-panel {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            width: 0;
            opacity: 0;
            pointer-events: none;
            flex-shrink: 0;
            overflow: hidden;
        }

        #right-panel.active,
        #inline-right-panel.active {
            width: 300px;
            opacity: 1;
            pointer-events: auto;
        }

        /* ── Outer wrapper ── */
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

        @media (max-width: 1024px) {

            #right-panel.active,
            #inline-right-panel.active {
                position: fixed;
                right: 0;
                top: 0;
                height: 100vh;
                z-index: 60;
                width: 100% !important;
            }

            .lock-tooltip-box {
                left: 0;
                transform: none;
                width: 140px;
            }
            .lock-tooltip-arrow {
                left: 12px;
                transform: rotate(45deg);
            }
        }

        .cell-locked {
            background: #fef2f2 !important;
            cursor: not-allowed !important;
            pointer-events: auto !important; 
            position: relative;
        }

        .grid-cell.cell-locked, 
        .grid-cell.cell-locked .cell-content,
        .grid-cell.cell-locked .lock-content {
            overflow: visible !important; 
            z-index: 20;
        }

        .grid-cell.cell-locked:hover {
            z-index: 50;
        }

        /* Khung Tooltip (Mặc định cho Desktop) */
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
        }

        .group:hover .lock-tooltip-box {
            visibility: visible;
            opacity: 1;
        }

        .lock-tooltip-arrow {
            position: absolute;
            top: -5px;
            left: 50%;
            transform: translateX(-50%) rotate(45deg);
            height: 9px;
            width: 9px;
            background: #ffffff !important;
            border-left: 1px solid #cbd5e1 !important;
            border-top: 1px solid #cbd5e1 !important;
            z-index: 10;
        }
    </style>
</head>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">
    <div id="sidebar-overlay" onclick="toggleSidebar()"
        class="sidebar-overlay fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    <div class="flex h-[calc(100vh-0.5rem)] md:h-[calc(100vh-1rem)] overflow-hidden gap-2 md:gap-3">
        <?php include '../includes/sidebar_member.php'; ?>

        <!-- MAIN COLUMN -->
        <main class="flex-1 flex flex-col min-h-0 min-w-0 gap-2">

            <!-- ── Global header (luôn hiển thị) ── -->
            <div class="flex-shrink-0 flex items-center gap-3">
                <button onclick="toggleSidebar()"
                    class="lg:hidden p-2 bg-white rounded-xl shadow-sm border border-slate-100 text-indigo-600">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1"><?php include '../includes/header.php'; ?></div>
            </div>

            <!-- ── Main card (header cố định + body chuyển đổi) ── -->
            <div class="main-card">

                <!-- Panel header: tiêu đề + toggle luôn hiện -->
                <div class="panel-header">
                    <div>
                        <h2 class="text-xs md:text-xl font-black text-slate-800 tracking-tight uppercase">Đặt sân</h2>
                        <p class="text-[10px] md:text-[12px] text-slate-400 mt-0.5 font-medium">Vui lòng chọn loại sân
                            bạn muốn sử dụng</p>
                    </div>
                    <!-- Toggle mode -->
                    <div class="view-toggle-bar flex-shrink-0">
                        <button id="btn-map-mode"
                            class="view-toggle-btn <?php echo $view_mode === 'map' ? 'active' : ''; ?>"
                            onclick="switchViewMode('map')">
                            <i class="bi bi-map"></i> Giả lập
                        </button>
                        <button id="btn-table-mode"
                            class="view-toggle-btn <?php echo $view_mode === 'table' ? 'active' : ''; ?>"
                            onclick="switchViewMode('table')">
                            <i class="bi bi-table"></i> Bảng
                        </button>
                    </div>
                </div>

                <!-- Panel body: chuyển đổi giữa các view -->
                <div class="panel-body">

                    <!-- ══ VIEW MAP (Giả lập) ══ -->
                    <div id="view-map" class="<?php echo $view_mode !== 'map' ? 'hidden' : ''; ?>">
                        <div id="map-iframe-wrapper">
                            <iframe id="mapFrame" src="../area-map/map_booking.php" title="Sơ đồ sân"></iframe>
                            <!-- <div id="map-hint-overlay">
                                <i class="bi bi-cursor-fill"></i>
                                Nhấn vào sân để đặt lịch
                            </div> -->
                        </div>

                        <!-- Inline timetable (slide lên phủ map) -->
                        <div id="inline-timetable-panel">
                            <!-- Header timetable -->
                            <div class="tt-header">
                                <div class="flex items-center gap-2 flex-nowrap">
                                    <button onclick="closeInlineTimetable()"
                                        class="w-7 h-7 rounded-full bg-white shadow-sm flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all border border-slate-100">
                                        <i class="bi bi-chevron-down text-xs"></i>
                                    </button>
                                    <div>
                                        <h3 id="inline-club-title"
                                            class="text-[11px] font-extrabold text-indigo-700 uppercase whitespace-nowrap">
                                            ĐẶT SÂN
                                        </h3>
                                        <p id="inline-court-label"
                                            class="text-[9px] font-bold text-slate-400 uppercase tracking-widest"></p>
                                    </div>
                                    <div id="inline-weeklyUsageBadge"
                                        class="flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">
                                        <i class="bi bi-calendar-check"></i>
                                        <span>Đang tải...</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="flex items-center gap-1 bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">
                                        <button id="inline-prev-week" class="hover:text-indigo-600 px-1">
                                            <i class="bi bi-caret-left-fill text-[10px]"></i>
                                        </button>
                                        <span id="inline-week-range"
                                            class="whitespace-nowrap text-[9px] font-bold text-slate-500 uppercase"><?php echo $week_range; ?></span>
                                        <button id="inline-next-week" class="hover:text-indigo-600 px-1">
                                            <i class="bi bi-caret-right-fill text-[10px]"></i>
                                        </button>
                                    </div>
                                    <div class="relative">
                                        <button id="inline-legendToggle"
                                            class="w-5 h-5 rounded-full bg-slate-200 hover:bg-indigo-100 text-slate-600 flex items-center justify-center text-[11px]">
                                            <i class="bi bi-question-lg"></i>
                                        </button>
                                        <div id="inline-colorLegend"
                                            class="hidden absolute top-8 right-0 bg-white shadow-xl border border-slate-200 rounded-xl p-4 w-64 text-[11px] space-y-3 z-50">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="font-bold text-slate-700 uppercase text-[10px]">Chú thích
                                                </div>
                                                <button
                                                    onclick="document.getElementById('inline-colorLegend').classList.add('hidden')"
                                                    class="w-6 h-6 flex items-center justify-center rounded-full bg-slate-100">
                                                    <i class="bi bi-x-lg text-[10px]"></i>
                                                </button>
                                            </div>
                                            <div class="flex items-start gap-2">
                                                <div
                                                    class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-green-100">
                                                </div>
                                                <span>Lịch bạn đã đặt (có thể huỷ)</span>
                                            </div>

                                            <div class="flex items-start gap-2">
                                                <div
                                                    class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-blue-100">
                                                </div>
                                                <span>Lịch người khác có ưu tiên thấp hơn bạn có thể ghi đè</span>
                                            </div>

                                            <div class="flex items-start gap-2">
                                                <div
                                                    class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-red-100">
                                                </div>
                                                <span>Lịch người khác có ưu tiên bằng hoặc cao hơn không thể ghi
                                                    đè</span>
                                            </div>

                                            <div class="flex items-start gap-2">
                                                <div class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0"
                                                    style="background: white"></div>
                                                <span>Khung giờ trống</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Body: bảng giờ + right panel xác nhận -->
                            <div style="flex:1;min-height:0;display:flex;overflow:hidden;">
                                <div class="tt-body" style="flex:1;overflow:auto;">
                                    <table class="grid-table" id="inline-grid-table">
                                        <thead class="sticky top-0 z-20 bg-slate-50">
                                            <tr>
                                                <th
                                                    class="p-2 text-[8px] font-black text-slate-400 uppercase w-20 bg-slate-100/50">
                                                    Giờ</th>
                                                <?php foreach ($days as $d): ?>
                                                    <th class="p-1" data-date="<?php echo $d[1]; ?>">
                                                        <div
                                                            class="text-[7px] text-indigo-500 font-black uppercase leading-none">
                                                            <?php echo $d[0]; ?>
                                                        </div>
                                                        <div class="text-[9px] text-slate-600 font-bold">
                                                            <?php echo $d[1]; ?>
                                                        </div>
                                                    </th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody id="inline-timeTableBody"></tbody>
                                    </table>
                                </div>
                                <!-- Right panel inline -->
                                <div id="inline-right-panel" class="bg-white border-l border-indigo-50 shadow-xl">
                                    <div class="p-5 h-full flex flex-col" style="width:300px;">
                                        <div class="flex justify-between items-center mb-6">
                                            <h2 class="text-xs font-black text-indigo-600 uppercase tracking-widest">Xác
                                                nhận đặt sân</h2>
                                            <button onclick="closeInlinePanel()"
                                                class="w-6 h-6 flex items-center justify-center rounded-full hover:bg-slate-100 text-slate-400">
                                                <i class="bi bi-x-lg text-xs"></i>
                                            </button>
                                        </div>
                                        <div class="space-y-4">
                                            <div
                                                class="p-5 bg-indigo-50 rounded-[20px] border border-indigo-100 text-center">
                                                <div class="text-indigo-600 font-black text-xl" id="inline-info-time">
                                                    00:00-00:00</div>
                                                <div class="text-slate-500 font-bold text-[10px] uppercase mt-1 tracking-widest"
                                                    id="inline-info-date">Thứ ...</div>
                                            </div>
                                            <div class="p-3 bg-slate-50 rounded-2xl flex items-center gap-3">
                                                <div
                                                    class="w-9 h-9 bg-white rounded-xl shadow-sm flex items-center justify-center text-indigo-500">
                                                    <i class="bi bi-geo-alt-fill"></i>
                                                </div>
                                                <span
                                                    class="text-xs font-bold text-slate-700 tracking-tight uppercase italic"
                                                    id="inline-info-court"></span>
                                            </div>
                                            <button id="inline-btn-confirm"
                                                class="w-full py-3 bg-indigo-600 text-white rounded-2xl font-black text-[11px] uppercase">
                                                Xác nhận gửi yêu cầu
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div><!-- /#inline-timetable-panel -->
                    </div><!-- /#view-map -->


                    <!-- ══ VIEW TABLE (Bảng) ══ -->
                    <!-- Danh sách môn -->
                    <div id="view-clubs-panel" class="<?php echo $view_mode !== 'table' ? 'hidden' : ''; ?>">
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-2 md:gap-3">
                            <?php foreach ($sports as $sport): ?>
                                <div onclick="openTimetable(<?php echo $sport['sportID']; ?>, '<?php echo $sport['sport_name']; ?>')"
                                    data-sport-id="<?php echo $sport['sportID']; ?>"
                                    class="club-card p-3 md:p-4 flex items-center justify-between shadow-sm hover:shadow-md cursor-pointer group bg-white rounded-[18px] border border-slate-100 transition-all">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 md:w-12 md:h-12 bg-blue-50 rounded-xl flex items-center justify-center transition-transform group-hover:scale-110">
                                            <i class="bi bi-dribbble text-indigo-500 text-base md:text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-sm md:text-base font-bold text-slate-800 line-clamp-1">Sân
                                                <?php echo htmlspecialchars($sport['sport_name']); ?>
                                            </h3>
                                            <p class="text-[11px] text-indigo-500 font-medium leading-tight">Các sân thuộc
                                                CLB bạn tham gia</p>
                                        </div>
                                    </div>
                                    <div class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center">
                                        <i class="bi bi-arrow-right text-sm"></i>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Bảng lịch (slide lên phủ, dùng cho chế độ Bảng) -->
                    <div id="view-timetable-panel">
                        <div class="tt-header">
                            <div class="flex items-center gap-2">
                                <button onclick="backToClubs()"
                                    class="w-7 h-7 rounded-full bg-white shadow-sm flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all border border-slate-100">
                                    <i class="bi bi-chevron-left text-xs"></i>
                                </button>
                                <div>
                                    <h3 id="current-club-title"
                                        class="text-[11px] font-extrabold text-indigo-700 uppercase whitespace-nowrap">
                                        ĐẶT SÂN</h3>
                                    <p id="selected-court-label"
                                        class="text-[9px] font-bold text-slate-400 uppercase tracking-widest"></p>
                                </div>
                                <div id="weeklyUsageBadge"
                                    class="flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">
                                    <i class="bi bi-calendar-check"></i>
                                    <span>Đang tải...</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <div
                                    class="flex items-center gap-1 bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">
                                    <button onclick="changeWeek(<?php echo $week_offset - 1; ?>)"
                                        class="hover:text-indigo-600 px-1">
                                        <i class="bi bi-caret-left-fill text-[10px]"></i>
                                    </button>
                                    <span
                                        class="whitespace-nowrap text-[9px] font-bold text-slate-500 uppercase"><?php echo $week_range; ?></span>
                                    <button onclick="changeWeek(<?php echo $week_offset + 1; ?>)"
                                        class="hover:text-indigo-600 px-1">
                                        <i class="bi bi-caret-right-fill text-[10px]"></i>
                                    </button>
                                </div>
                                <div class="relative">
                                    <button id="legendToggle"
                                        class="w-5 h-5 rounded-full bg-slate-200 hover:bg-indigo-100 text-slate-600 flex items-center justify-center text-[11px]">
                                        <i class="bi bi-question-lg"></i>
                                    </button>
                                    <div id="colorLegend"
                                        class="hidden absolute top-8 right-0 bg-white shadow-xl border border-slate-200 rounded-xl p-4 w-64 text-[11px] space-y-3 z-50">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="font-bold text-slate-700 uppercase text-[10px]">Chú thích</div>
                                            <button onclick="closeLegend()"
                                                class="w-6 h-6 flex items-center justify-center rounded-full bg-slate-100 md:hidden">
                                                <i class="bi bi-x-lg text-[10px]"></i>
                                            </button>
                                        </div>
                                        <div class="flex items-start gap-2">
                                            <div class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-green-100">
                                            </div><span>Lượt ưu tiên của bạn, có thể đè lịch người khác không ưu
                                                tiên</span>
                                        </div>
                                        <div class="flex items-start gap-2">
                                            <div class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-red-100">
                                            </div><span>Người khác còn lượt ưu tiên, bạn không thể đè</span>
                                        </div>
                                        <div class="flex items-start gap-2">
                                            <div class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0"
                                                style="background:#fef9c3"></div><span>Bạn hết lượt ưu tiên, có thể bị
                                                đè nếu đặt tiếp</span>
                                        </div>
                                        <div class="flex items-start gap-2">
                                            <div class="w-4 h-4 min-w-[16px] rounded border flex-shrink-0 bg-blue-100">
                                            </div><span>Người khác hết ưu tiên, bạn có thể dùng ưu tiên để đặt</span>
                                        </div>
                                        <div
                                            class="md:hidden mt-3 pt-3 border-t border-slate-100 text-slate-400 text-[10px]">
                                            Nhấn vào tên ngày trên bảng để xem 1 ngày. Nhấn lại để về 7 ngày.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Body: tabs sân + bảng + right panel -->
                        <div class="tt-body">
                            <div id="court-tabs-container"
                                class="w-12 border-r border-slate-100 flex flex-col items-center py-4 gap-2 bg-slate-50/30 overflow-y-auto custom-scroll flex-shrink-0">
                            </div>
                            <div class="flex-1 overflow-auto custom-scroll min-h-0">
                                <table class="grid-table">
                                    <thead class="sticky top-0 z-20 bg-slate-50">
                                        <tr>
                                            <th
                                                class="p-2 text-[8px] font-black text-slate-400 uppercase w-20 bg-slate-100/50">
                                                Giờ</th>
                                            <?php foreach ($days as $d): ?>
                                                <th class="p-1" data-date="<?php echo $d[1]; ?>">
                                                    <div
                                                        class="text-[7px] text-indigo-500 font-black uppercase leading-none">
                                                        <?php echo $d[0]; ?>
                                                    </div>
                                                    <div class="text-[9px] text-slate-600 font-bold"><?php echo $d[1]; ?>
                                                    </div>
                                                </th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="timeTableBody"></tbody>
                                </table>
                            </div>
                            <!-- Right panel xác nhận (chế độ Bảng) -->
                            <div id="right-panel" class="bg-white border-l border-indigo-50 shadow-xl">
                                <div class="p-5 h-full flex flex-col" style="width:300px;">
                                    <div class="flex justify-between items-center mb-6">
                                        <h2 class="text-xs font-black text-indigo-600 uppercase tracking-widest">Xác
                                            nhận đặt sân</h2>
                                        <button onclick="closePanel()"
                                            class="w-6 h-6 flex items-center justify-center rounded-full hover:bg-slate-100 text-slate-400">
                                            <i class="bi bi-x-lg text-xs"></i>
                                        </button>
                                    </div>
                                    <div class="space-y-4">
                                        <div
                                            class="p-5 bg-indigo-50 rounded-[20px] border border-indigo-100 text-center">
                                            <div class="text-indigo-600 font-black text-xl" id="info-time">00:00-00:00
                                            </div>
                                            <div class="text-slate-500 font-bold text-[10px] uppercase mt-1 tracking-widest"
                                                id="info-date">Thứ ...</div>
                                        </div>
                                        <div class="p-3 bg-slate-50 rounded-2xl flex items-center gap-3">
                                            <div
                                                class="w-9 h-9 bg-white rounded-xl shadow-sm flex items-center justify-center text-indigo-500">
                                                <i class="bi bi-geo-alt-fill"></i>
                                            </div>
                                            <span
                                                class="text-xs font-bold text-slate-700 tracking-tight uppercase italic"
                                                id="info-court"></span>
                                        </div>
                                        <button id="btn-confirm"
                                            class="w-full py-3 bg-indigo-600 text-white rounded-2xl font-black text-[11px] uppercase">
                                            Xác nhận gửi yêu cầu
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div><!-- /#view-timetable-panel -->

                    <!-- INDIVIDUAL BOOKING DETAIL PANEL (dùng chung cho cả 2 chế độ) -->
                    <div id="individual-detail-panel"
                        class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm z-[80] flex items-center justify-center"
                        onclick="closeIndividualDetailPanel()">
                        <div class="bg-white w-full max-w-sm rounded-2xl p-5 space-y-3 shadow-xl mx-4"
                            onclick="event.stopPropagation()">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="font-bold text-slate-700 text-sm" id="idp-title">Danh sách đặt sân</h3>
                                    <p class="text-[10px] text-slate-400 mt-0.5" id="idp-subtitle"></p>
                                </div>
                                <button onclick="closeIndividualDetailPanel()"
                                    class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-slate-200">
                                    <i class="bi bi-x-lg text-xs"></i>
                                </button>
                            </div>
                            <div id="idp-list" class="space-y-2 max-h-60 overflow-y-auto"></div>
                            <button id="idp-book-btn"
                                class="hidden w-full py-2.5 bg-indigo-600 text-white rounded-xl font-bold text-xs uppercase">
                                Đặt chỗ này
                            </button>
                        </div>
                    </div>
                </div><!-- /.panel-body -->
            </div><!-- /.main-card -->
        </main>
    </div>

    <!-- ── Config ── -->
    <script>
        window.APP_CONFIG = {
            CURRENT_USER_ID: <?php echo $userID; ?>,
            CURRENT_SPORT_ID: <?php echo $active_sport_id ?? 'null'; ?>,
            WEEK_OFFSET: <?php echo $week_offset; ?>,
            DAYS: <?php echo json_encode($days); ?>,
            JSMONDAY: "<?= $jsMonday ?>"
        };

        // ══════════════════════════════════════════════
        //  SWITCH VIEW MODE (Map ↔ Table)
        // ══════════════════════════════════════════════
        function switchViewMode(mode) {
            const mapView = document.getElementById('view-map');
            const clubsPanel = document.getElementById('view-clubs-panel');
            const btnMap = document.getElementById('btn-map-mode');
            const btnTable = document.getElementById('btn-table-mode');
            const ttPanel = document.getElementById('view-timetable-panel');

            if (mode === 'map') {
                mapView.classList.remove('hidden');
                clubsPanel.classList.add('hidden');
                btnMap.classList.add('active');
                btnTable.classList.remove('active');
                // Đóng timetable của bảng nếu đang mở
                ttPanel.classList.remove('open');
            } else {
                mapView.classList.add('hidden');
                clubsPanel.classList.remove('hidden');
                btnTable.classList.add('active');
                btnMap.classList.remove('active');
                // Đóng timetable inline của map
                document.getElementById('inline-timetable-panel').classList.remove('open');
            }
        }
        // ══════════════════════════════════════════════
        //  INLINE TIMETABLE (chế độ Giả lập)
        // ══════════════════════════════════════════════
        let inlineWeekOffset = <?php echo $week_offset; ?>;
        let inlineCurrentGroundID = null;
        let inlineCurrentSportID = null;          // FIX: lưu sportID riêng cho inline
        let inlineCurrentCourtName = '';
        let inlineSelectedBooking = {};
        let inlineExpireDate = null;
        let inlineCountdownInterval = null;
        let inlineActiveDayColIndex = -1;
        let inlineMyPriorityLevel = 1;            // FIX: lưu priority level cho inline

        // Lắng nghe message từ iframe sơ đồ
        window.addEventListener('message', function (e) {
            if (e.origin !== window.location.origin) return;
            if (!e.data || e.data.type !== 'groundClick') return;
            const { groundID, groundName, sportID, sportName } = e.data;
            openInlineTimetable(groundID, groundName, sportID, sportName);
        });

        function openInlineTimetable(groundID, groundName, sportID, sportName) {
            inlineCurrentGroundID = groundID;
            inlineCurrentSportID = sportID;
            inlineCurrentCourtName = 'Sân ' + groundName;

            document.getElementById('inline-club-title').innerText = sportName;
            document.getElementById('inline-court-label').innerText = inlineCurrentCourtName;
            document.getElementById('inline-info-court').innerText = inlineCurrentCourtName;

            const hint = document.getElementById('map-hint-overlay');
            if (hint) hint.style.display = 'none';

            document.getElementById('inline-timetable-panel').classList.add('open');

            fetch(`./get_grounds_by_sport.php?sportID=${sportID}&userID=${window.APP_CONFIG.CURRENT_USER_ID}`)
                .then(r => r.json())
                .then(allGrounds => {
                    const ground = allGrounds.find(g => g.groundID == groundID);
                    if (!ground) return;

                    fetch(`./get_user_priority.php?sportID=${sportID}`)
                        .then(r => r.json())
                        .then(priorityData => {

                            inlineMyPriorityLevel = parseInt(priorityData.priority) || 1;

                            inlineExpireDate = null;

                            const now = new Date();

                            if (ground.fee_expire_date) {
                                const exp = new Date(ground.fee_expire_date);
                                exp.setHours(23, 59, 59, 999);
                                inlineExpireDate = exp;
                                inlineStartCountdown();
                            }

                            window.APP_CONFIG.CURRENT_SPORT_ID = sportID;

                            document.getElementById('inline-weeklyUsageBadge').style.display = 'flex';

                            inlineRenderTimeTable(
                                ground.open_time.slice(0, 5),
                                ground.close_time.slice(0, 5)
                            );

                            inlineLoadSlots(groundID);

                            inlineLoadWeeklyUsage(
                                groundID,
                                window.APP_CONFIG.JSMONDAY
                            );

                            inlineBindDayHeaderClick();
                        });
                    inlineExpireDate = null;

                    const now = new Date();
                    if (ground.fee_expire_date) {
                        const exp = new Date(ground.fee_expire_date);
                        exp.setHours(23, 59, 59, 999);
                        inlineExpireDate = exp;
                        inlineStartCountdown();
                    }

                    window.APP_CONFIG.CURRENT_SPORT_ID = sportID;

                    document.getElementById('inline-weeklyUsageBadge').style.display = 'flex';
                    inlineRenderTimeTable(ground.open_time.slice(0, 5), ground.close_time.slice(0, 5));
                    inlineLoadSlots(groundID);
                    inlineLoadWeeklyUsage(groundID, window.APP_CONFIG.JSMONDAY);
                    inlineBindDayHeaderClick();
                });
        }

        function inlineRenderTimeTable(openTime, closeTime) {
            const DAYS = window.APP_CONFIG.DAYS;
            const ranges = inlineGenerateTimeRanges(openTime, closeTime);
            const tbody = document.getElementById('inline-timeTableBody');
            tbody.innerHTML = '';
            ranges.forEach(range => {
                let row = `<tr><td class="time-cell text-center bg-[#FDFDFF] px-1"><span class="time-text text-[9px] font-bold text-slate-500">${range}</span></td>`;
                DAYS.forEach(d => {
                    row += `<td class="grid-cell cell-available" data-day="${d[1]}" data-time="${range}"
                                onclick="inlineOpenPanel('${range}','${d[0]} - ${d[1]}')"></td>`;
                });
                row += `</tr>`;
                tbody.innerHTML += row;
            });
        }

        function inlineGenerateTimeRanges(open, close) {
            const ranges = [];
            let cur = new Date(`2000-01-01T${open}`);
            const end = new Date(`2000-01-01T${close}`);
            while (cur < end) {
                let nxt = new Date(cur); nxt.setHours(nxt.getHours() + 1);
                ranges.push(`${cur.toTimeString().slice(0, 5)}-${nxt.toTimeString().slice(0, 5)}`);
                cur = nxt;
            }
            return ranges;
        }

        function inlineLoadSlots(groundID) {
            Promise.all([
                fetch(`./get_locked_slots.php?groundID=${groundID}&week_offset=${inlineWeekOffset}`).then(r => r.json()),
                fetch(`./get_booked_slots.php?groundID=${groundID}&week_offset=${inlineWeekOffset}`).then(r => r.json())
            ]).then(([locks, rawBookings]) => {
                // ── Phân biệt format cũ (array = team) vs mới (object = individual) ──
                if (Array.isArray(rawBookings)) {
                    inlineMarkBookedSlots(rawBookings, 'team', null);
                } else {
                    inlineMarkBookedSlots(rawBookings.bookings, rawBookings.sport_type, rawBookings.sport_capacity);
                }
                inlineMarkLockedSlots(locks);
                inlineDisablePastSlots();
            });
        }

        function inlineMarkBookedSlots(bookings, sportType, capacity) {
            const thMap = { 0: 'CN', 1: 'Thứ 2', 2: 'Thứ 3', 3: 'Thứ 4', 4: 'Thứ 5', 5: 'Thứ 6', 6: 'Thứ 7' };

            // Reset tất cả ô
            document.querySelectorAll('#inline-timeTableBody .grid-cell').forEach(cell => {
                cell.className = 'grid-cell cell-available';
                cell.innerHTML = '';
                cell.style.background = '';
                cell.style.outline = '';
                cell.style.cursor = '';
                delete cell.dataset.bookingId;
                delete cell.dataset.bookedBy;
                delete cell.dataset.existingPriority;
                cell._individualBookings = null;
                cell.onclick = () => {
                    const [d, m] = cell.dataset.day.split('/');
                    const dateObj = new Date(new Date().getFullYear(), m - 1, d);
                    inlineOpenPanel(cell.dataset.time, `${thMap[dateObj.getDay()]} - ${cell.dataset.day}`);
                };
            });

            // ── TEAM ──────────────────────────
            if (!sportType || sportType === 'team') {
                bookings.forEach(b => {
                    document.querySelectorAll('#inline-timeTableBody .grid-cell').forEach(cell => {
                        if (cell.dataset.day !== b.booking_date) return;
                        if (cell.dataset.time !== `${b.start_time}-${b.end_time}`) return;

                        cell.classList.remove('cell-available');
                        const existingPriority = parseInt(b.priority) || 1;

                        if (b.userID == window.APP_CONFIG.CURRENT_USER_ID) {
                            cell.dataset.bookingId = b.bookingID;
                            cell.classList.add('cell-my-booking');
                            cell.onclick = () => inlineOpenCancelPanel(b);
                        } else if (existingPriority < inlineMyPriorityLevel) {
                            cell.dataset.bookedBy = b.userID;
                            cell.dataset.existingPriority = existingPriority;
                            cell.classList.add('cell-can-override');
                            cell.onclick = () => {
                                const [d, m] = cell.dataset.day.split('/');
                                const dateObj = new Date(new Date().getFullYear(), m - 1, d);
                                inlineOpenOverridePanel(b, `${thMap[dateObj.getDay()]} - ${cell.dataset.day}`);
                            };
                        } else {
                            cell.dataset.bookedBy = b.userID;
                            cell.dataset.existingPriority = existingPriority;
                            cell.classList.add('cell-no-override');
                            cell.onclick = null;
                        }

                        cell.innerHTML = `<div class="cell-content">
                    <div class="w-full text-center font-semibold truncate">${b.full_name}</div>
                    <div class="w-full text-center opacity-60 truncate">${b.email}</div>
                </div>`;
                    });
                });
                return; // dừng,  không chạy logic individual
            }

            // ── INDIVIDUAL: gom booking theo slot ────────────────────────────
            const slotMap = {};
            bookings.forEach(b => {
                const key = `${b.booking_date}|${b.start_time}-${b.end_time}`;
                if (!slotMap[key]) slotMap[key] = [];
                slotMap[key].push(b);
            });

            document.querySelectorAll('#inline-timeTableBody .grid-cell').forEach(cell => {
                const key = `${cell.dataset.day}|${cell.dataset.time}`;
                if (!slotMap[key]) return;

                const list = slotMap[key];
                const count = list.length;
                const cap = capacity || 2;
                const isFull = count >= cap;
                const myBookingInSlot = list.find(b => b.userID == window.APP_CONFIG.CURRENT_USER_ID);

                cell.classList.remove('cell-available');
                cell._individualBookings = list;
                cell._slotCapacity = cap;

                const bgColor = isFull ? '#fee2e2' : '#ecfdf5';
                const textColor = isFull ? '#dc2626' : '#059669';
                const borderColor = isFull ? '#fca5a5' : '#6ee7b7';

                cell.innerHTML = `
            <div class="cell-content" style="position:relative;cursor:pointer;">
                <div style="font-size:12px;font-weight:900;color:${textColor};line-height:1;">
                    ${count}/${cap}
                </div>
                <div style="font-size:7px;color:${textColor};opacity:0.75;margin-top:1px;">
                    ${isFull ? 'Kín' : 'Còn chỗ'}
                </div>
                ${myBookingInSlot ? '<div style="font-size:6px;color:#059669;font-weight:700;">✓ Đã đặt</div>' : ''}
            </div>`;

                cell.style.background = bgColor;
                cell.style.outline = `2px solid ${borderColor}`;
                cell.style.outlineOffset = '-2px';
                cell.style.cursor = 'pointer';

                cell.onclick = (e) => {
                    e.stopPropagation();

                    openIndividualDetailPanel(
                        list,
                        cap,
                        cell.dataset.day,
                        cell.dataset.time,
                        // callback cho map mode
                        (time, day) => {
                            const [d, m] = day.split('/');

                            const dateObj = new Date(
                                new Date().getFullYear(),
                                m - 1,
                                d
                            );

                            const thMap = {
                                0: 'CN',
                                1: 'Thứ 2',
                                2: 'Thứ 3',
                                3: 'Thứ 4',
                                4: 'Thứ 5',
                                5: 'Thứ 6',
                                6: 'Thứ 7'
                            };

                            inlineOpenPanel(
                                time,
                                `${thMap[dateObj.getDay()]} - ${day}`
                            );
                        }
                    );
                };
            });
        }

        function inlineMarkLockedSlots(locks) {
            locks.forEach(lock => {
                const lockDate = inlineFormatVNDate(lock.lock_date);
                const lockStart = lock.start_time.slice(0, 5);
                const lockEnd = lock.end_time.slice(0, 5);
                document.querySelectorAll('#inline-timeTableBody .grid-cell').forEach(cell => {
                    if (cell.dataset.day !== lockDate) return;
                    const [s, e] = cell.dataset.time.split('-');
                    if (inlineToMin(s) < inlineToMin(lockEnd) && inlineToMin(e) > inlineToMin(lockStart)) {
                        cell.classList.remove('cell-available', 'cell-my-booking', 'cell-can-override', 'cell-no-override');
                        cell.classList.add('cell-locked');
                        cell.onclick = null;
                        cell.innerHTML = `
                            <div class="cell-content text-red-500 relative group">
                                <i class="bi bi-lock-fill text-[14px] "></i>
                                <div class="lock-tooltip-box">
                                    <div class="bg-white text-slate-800 text-[10px] py-2 px-3 rounded-xl shadow-lg border border-slate-200 relative">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <i class="bi bi-info-circle-fill text-[10px]" style="color: #ff6b6b !important;"></i>
                                            <span class="font-black uppercase tracking-wider text-[8px] text-slate-500">Lý do khóa</span>
                                        </div>
                                        <p class="text-slate-700 leading-tight font-medium break-words whitespace-normal text-center md:text-center">
                                            ${lock.note || 'Không có lý do'}
                                        </p>
                                        <div class="lock-tooltip-arrow absolute h-2 w-2 bg-white rotate-45 -top-1 border-l border-t border-slate-200"></div>
                                    </div>
                                </div>
                            </div>`;
                    }
                });
            });
        }

        function inlineDisablePastSlots() {
            const now = new Date();
            const maxDate = new Date(); maxDate.setDate(now.getDate() + 14);
            document.querySelectorAll('#inline-timeTableBody .grid-cell').forEach(cell => {
                const day = cell.dataset.day, time = cell.dataset.time;
                if (!day || !time) return;
                const [d, m] = day.split('/');
                const [h, min] = time.split('-')[0].split(':');
                const cellTime = new Date(new Date().getFullYear(), m - 1, d, h, min);
                if (cellTime < now || cellTime > maxDate) {
                    cell.classList.remove('cell-available', 'cell-my-booking', 'cell-can-override', 'cell-no-override');
                    cell.classList.add('cell-past');
                    cell.onclick = null;
                }
            });
        }

        function inlineOpenPanel(time, date) {
            delete inlineSelectedBooking.bookingID;
            delete inlineSelectedBooking.bookedBy;
            delete inlineSelectedBooking.existingPriority;
            const [start, end] = time.split('-');
            inlineSelectedBooking = {
                groundID: inlineCurrentGroundID,
                start_time: start,
                end_time: end,
                booking_date: date.split(' - ')[1]
            };
            const btn = document.getElementById('inline-btn-confirm');
            btn.innerText = 'Xác nhận gửi yêu cầu';
            btn.className = 'w-full py-3 bg-indigo-600 text-white rounded-2xl font-black text-[11px] uppercase';
            document.getElementById('inline-info-time').innerText = time;
            document.getElementById('inline-info-date').innerText = date;
            document.getElementById('inline-info-court').innerText = inlineCurrentCourtName;
            document.getElementById('inline-right-panel').classList.add('active');
        }

        // thêm hàm ghi đè cho inline (giống chế độ Bảng)
        function inlineOpenOverridePanel(booking, dateLabel) {
            delete inlineSelectedBooking.bookingID;
            inlineSelectedBooking = {
                groundID: inlineCurrentGroundID,
                bookedBy: booking.userID,
                existingPriority: booking.priority,
                start_time: booking.start_time,
                end_time: booking.end_time,
                booking_date: booking.booking_date
            };
            const btn = document.getElementById('inline-btn-confirm');
            btn.innerText = 'Ghi đè & Đặt sân';
            btn.className = 'w-full py-3 bg-amber-500 text-white rounded-2xl font-black text-[11px] uppercase';
            document.getElementById('inline-info-time').innerText = `${booking.start_time}-${booking.end_time}`;
            document.getElementById('inline-info-date').innerText = dateLabel;
            document.getElementById('inline-info-court').innerText = inlineCurrentCourtName;
            document.getElementById('inline-right-panel').classList.add('active');
        }

        function inlineOpenCancelPanel(booking) {
            inlineSelectedBooking = {
                groundID: inlineCurrentGroundID,
                bookingID: booking.bookingID
            };
            document.getElementById('inline-info-time').innerText = booking.start_time + '-' + booking.end_time;
            document.getElementById('inline-info-date').innerText = booking.booking_date;
            document.getElementById('inline-info-court').innerText = inlineCurrentCourtName;
            const btn = document.getElementById('inline-btn-confirm');
            btn.innerText = 'Huỷ đặt sân';
            btn.className = 'w-full py-3 bg-red-600 text-white rounded-2xl font-black text-[11px] uppercase';
            document.getElementById('inline-right-panel').classList.add('active');
        }

        function closeInlinePanel() {
            document.getElementById('inline-right-panel').classList.remove('active');
        }

        function closeInlineTimetable() {
            document.getElementById('inline-timetable-panel').classList.remove('open');
            closeInlinePanel();
            const hint = document.getElementById('map-hint-overlay');
            if (hint) hint.style.display = '';
        }

        document.getElementById('inline-btn-confirm')?.addEventListener('click', () => {
            // Huỷ lịch
            if (inlineSelectedBooking.bookingID) {
                if (!confirm('Bạn chắc chắn muốn huỷ lịch này?')) return;
                fetch('./cancel_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ bookingID: inlineSelectedBooking.bookingID })
                }).then(r => r.json()).then(data => {
                    if (data.status === 'success') {
                        alert('Huỷ thành công');
                        closeInlinePanel();
                        inlineReloadCourt();
                        inlineRefreshWeeklyUsage();
                        reloadCurrentCourt();
                    } else { alert(data.message); }
                });
                return;
            }

            // Ghi đè lịch người khác
            if (inlineSelectedBooking.bookedBy) {
                if (!confirm('Bạn có độ ưu tiên cao hơn. Xác nhận ghi đè lịch người này?')) return;
                const fd = new FormData();
                for (let k in inlineSelectedBooking) fd.append(k, inlineSelectedBooking[k]);
                fetch('./handle_booking.php', { method: 'POST', body: fd }).then(r => r.json()).then(data => {
                    if (data.status === 'success') {
                        alert('Ghi đè và đặt sân thành công');
                        closeInlinePanel();
                        inlineReloadCourt();
                        inlineRefreshWeeklyUsage();    // cập nhật số lượt
                        reloadCurrentCourt();
                    } else { alert(data.message); }
                });
                return;
            }

            // Đặt mới
            if (!inlineSelectedBooking.groundID) return alert('Lỗi: Chưa chọn sân');
            const fd = new FormData();
            for (let k in inlineSelectedBooking) fd.append(k, inlineSelectedBooking[k]);
            fetch('./handle_booking.php', { method: 'POST', body: fd }).then(r => r.json()).then(data => {
                if (data.status === 'success') {
                    alert('Đặt sân thành công');
                    closeInlinePanel();
                    inlineReloadCourt();
                    inlineRefreshWeeklyUsage();        //cập nhật số lượt
                    reloadCurrentCourt();
                } else { alert(data.message); }
            });
        });

        function inlineReloadCourt() {
            if (inlineCurrentGroundID) inlineLoadSlots(inlineCurrentGroundID);
        }

        // hàm riêng để refresh badge số lượt inline sau khi đặt/huỷ
        function inlineRefreshWeeklyUsage() {
            if (inlineCurrentGroundID) {
                inlineLoadWeeklyUsage(inlineCurrentGroundID, window.APP_CONFIG.JSMONDAY);
            }
        }

        // Chuyển tuần inline
        document.getElementById('inline-prev-week')?.addEventListener('click', () => inlineChangeWeek(-1));
        document.getElementById('inline-next-week')?.addEventListener('click', () => inlineChangeWeek(+1));

        function inlineChangeWeek(delta) {
            closeInlinePanel();
            inlineWeekOffset += delta;
            const monday = new Date();
            monday.setDate(monday.getDate() - (monday.getDay() === 0 ? 6 : monday.getDay() - 1));
            monday.setDate(monday.getDate() + inlineWeekOffset * 7);
            const fmt = d => String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0');
            const sunday = new Date(monday); sunday.setDate(monday.getDate() + 6);
            document.getElementById('inline-week-range').innerText = fmt(monday) + ' - ' + fmt(sunday);

            const dayLabels = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'CN'];
            const newDays = [];
            for (let i = 0; i < 7; i++) {
                const d = new Date(monday); d.setDate(monday.getDate() + i);
                newDays.push([dayLabels[i], fmt(d)]);
            }
            window.APP_CONFIG.DAYS = newDays;
            const jsMonday = monday.getFullYear() + '-' + String(monday.getMonth() + 1).padStart(2, '0') + '-' + String(monday.getDate()).padStart(2, '0');
            window.APP_CONFIG.JSMONDAY = jsMonday;

            if (inlineCurrentGroundID) {
                const sportID = inlineCurrentSportID || window.APP_CONFIG.CURRENT_SPORT_ID; // FIX: dùng sportID đã lưu
                fetch(`./get_grounds_by_sport.php?sportID=${sportID}&userID=${window.APP_CONFIG.CURRENT_USER_ID}`)
                    .then(r => r.json())
                    .then(allGrounds => {
                        const ground = allGrounds.find(g => g.groundID == inlineCurrentGroundID);
                        if (!ground) return;
                        inlineRenderTimeTable(ground.open_time.slice(0, 5), ground.close_time.slice(0, 5));
                        inlineLoadSlots(inlineCurrentGroundID);
                        inlineLoadWeeklyUsage(inlineCurrentGroundID, jsMonday);
                        inlineBindDayHeaderClick();
                    });
                const ths = document.querySelectorAll('#inline-grid-table thead th');
                newDays.forEach((d, i) => {
                    const th = ths[i + 1]; if (!th) return;
                    th.querySelector('div:first-child').innerText = d[0];
                    th.querySelector('div:last-child').innerText = d[1];
                });
            }
        }

        function inlineLoadWeeklyUsage(groundID, date) {
            fetch(`./get_weekly_usage.php?groundID=${groundID}&date=${date}`)
                .then(r => r.json())
                .then(data => {
                    const badge = document.getElementById('inline-weeklyUsageBadge');
                    const typeLabel = { staff: 'Cán bộ', member: 'Thành viên', guest: 'Sinh viên' };
                    const typeClass = { staff: 'staff', member: 'member', guest: 'guest' };
                    const label = typeLabel[data.user_type] || 'Sinh viên';
                    const cls = typeClass[data.user_type] || 'guest';

                    let expireHtml = '';
                    if (data.fee_expire && data.user_type === 'member') {
                        const exp = new Date(data.fee_expire);
                        const fmt = `${String(exp.getDate()).padStart(2, '0')}/${String(exp.getMonth() + 1).padStart(2, '0')}/${exp.getFullYear()}`;
                        expireHtml = `<span id="inline-countdown-text" class="text-indigo-500 font-bold">HSD: ${fmt}</span>`;
                    }

                    badge.innerHTML = `
                        <span class="user-type-badge ${cls}">${label}</span>
                        <span>Còn <b>${data.remain}</b>/${data.limit} lượt</span>
                        ${expireHtml}
                    `;

                    badge.className = data.remain <= 0
                        ? 'flex items-center gap-2 px-2 py-1 rounded-full text-red-600 bg-red-50 text-[10px] font-bold'
                        : 'flex items-center gap-2 px-2 py-1 rounded-full text-green-700 bg-green-50 text-[10px] font-bold';
                });
        }

        function inlineShowFeeWarning() {
            const tbody = document.getElementById('inline-timeTableBody');
            tbody.innerHTML = `<tr><td colspan="8" class="py-16 text-center">
                <i class="bi bi-exclamation-circle text-4xl text-slate-400 block mb-3"></i>
                <p class="text-slate-500 font-bold">Vui lòng đóng phí để sử dụng tiện ích câu lạc bộ</p>
            </td></tr>`;
            document.getElementById('inline-weeklyUsageBadge').style.display = 'none';
        }

        function inlineStartCountdown() {
            if (inlineCountdownInterval) clearInterval(inlineCountdownInterval);
            inlineCountdownInterval = setInterval(() => {
                const el = document.getElementById('inline-countdown-text');
                if (!el) return;
                const diff = inlineExpireDate - new Date();
                if (diff <= 0) { clearInterval(inlineCountdownInterval); el.innerText = 'Hết hạn'; return; }
                const s = Math.floor(diff / 1000);
                el.innerText = `${Math.floor(s / 86400)}n ${Math.floor((s % 86400) / 3600)}g`;
            }, 1000);
        }

        function inlineBindDayHeaderClick() {
            const headers = document.querySelectorAll('#inline-grid-table thead th');
            headers.forEach((th, index) => {
                if (index === 0) return;
                th.style.cursor = 'pointer';
                th.onclick = () => {
                    const table = document.getElementById('inline-grid-table');
                    const isSelected = th.classList.contains('current-day-col') && table.classList.contains('view-1-day');
                    if (isSelected) {
                        table.classList.remove('view-1-day');
                        document.querySelectorAll('#inline-grid-table .current-day-col').forEach(el => el.classList.remove('current-day-col'));
                        inlineActiveDayColIndex = -1;
                    } else {
                        table.classList.add('view-1-day');
                        inlineActiveDayColIndex = index;
                        document.querySelectorAll('#inline-grid-table .current-day-col').forEach(el => el.classList.remove('current-day-col'));
                        headers[index].classList.add('current-day-col');
                        document.querySelectorAll('#inline-grid-table tbody tr').forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells[index]) cells[index].classList.add('current-day-col');
                        });
                    }
                };
            });
        }

        function inlineToMin(t) { const [h, m] = t.split(':'); return (+h) * 60 + (+m); }
        function inlineFormatVNDate(mysqlDate) {
            const d = new Date(mysqlDate);
            return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0');
        }

        // Legend inline
        document.getElementById('inline-legendToggle')?.addEventListener('click', e => {
            e.stopPropagation();
            document.getElementById('inline-colorLegend').classList.toggle('hidden');
        });
        document.addEventListener('click', e => {
            const leg = document.getElementById('inline-colorLegend');
            if (leg && !leg.contains(e.target) && e.target !== document.getElementById('inline-legendToggle')) {
                leg.classList.add('hidden');
            }
        });
    </script>

    <!-- booking_ground.js (chỉ cho chế độ Bảng) -->
    <script src="../assets/js/member/booking_ground.js?v=<?= time() ?>"></script>
</body>

</html>
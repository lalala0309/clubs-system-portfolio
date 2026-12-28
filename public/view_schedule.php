<?php

// Giao diện xem lịch sân mà không cần đăng nhập.

require_once '../config/database.php';
$query = "SELECT sportID, sport_name FROM sports ORDER BY sport_name";
$result = $conn->query($query);
$sports = [];
while ($row = $result->fetch_assoc()) {
    $sports[] = $row;
}
?>

<!DOCTYPE html>
<html lang="vi" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lịch Đặt Sân</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s, color 0.3s;
            overflow-x: hidden;
        }

        .custom-scrollbar::-webkit-scrollbar {
            height: 6px;
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-track {
            background: #1f2937;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 10px;
        }

        .table-wrapper {
            overflow-x: auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        #scheduleTable {
            min-width: 700px;
            border-spacing: 0;
        }

        @media (max-width: 767px) {
            #scheduleTable {
                min-width: unset;
                font-size: 10px;
            }

            #scheduleTable th:first-child,
            #scheduleTable td:first-child {
                min-width: 60px;
                width: 60px;
                padding: 6px 4px !important;
                font-size: 9px;
            }

            #scheduleTable th:not(:first-child),
            #scheduleTable td:not(:first-child) {
                min-width: 30vw;
                width: 30vw;
                padding: 4px 3px !important;
            }

            #scheduleTable thead th {
                font-size: 9px !important;
                padding: 6px 4px !important;
                letter-spacing: 0 !important;
            }

            #scheduleTable .bg-blue-600 {
                padding: 4px 3px !important;
                border-radius: 6px !important;
            }

            #scheduleTable .bg-blue-600 span:first-child {
                font-size: 9px !important;
            }

            #scheduleTable .bg-blue-600 span:last-child {
                font-size: 8px !important;
            }

            #scheduleTable .py-4 {
                padding-top: 8px !important;
                padding-bottom: 8px !important;
            }

            #scheduleTable .text-\[12px\] {
                font-size: 9px !important;
            }
        }

        .sticky-col {
            position: sticky;
            left: 0;
            z-index: 40;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
        }

        .dark .sticky-col {
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-900 dark:bg-[#0f172a] dark:text-gray-200 min-h-screen">

    <div class="fixed bottom-4 right-4 md:bottom-auto md:top-4 md:right-4 z-[100] flex items-center gap-3">
        <button id="themeToggle"
            class="w-12 h-12 md:w-10 md:h-10 flex items-center justify-center rounded-full bg-blue-600 dark:bg-gray-800 shadow-lg border border-blue-500 dark:border-gray-700 hover:scale-110 transition-all">
            <i id="themeIcon" class="bi bi-moon-stars-fill text-lg text-white"></i>
        </button>
    </div>

    <div id="scheduleWrapper" class="flex flex-col min-h-screen bg-white dark:bg-[#0b0f1a]">
        <div
            class="bg-[#2A53A2] dark:bg-[#1e293b]/80 backdrop-blur-md border-b border-blue-700 dark:border-white/10 p-3 px-4 md:px-6 flex justify-between md:grid md:grid-cols-3 items-center sticky top-0 z-50 transition-colors duration-300">

            <div class="flex items-center gap-2">
                <select id="sportSelect"
                    class="bg-white/10 dark:bg-white/5 border border-white/20 text-white text-[10px] md:text-xs font-bold uppercase tracking-wider px-2 py-2 rounded-lg focus:outline-none focus:ring-2 cursor-pointer hover:bg-white/20 transition-all">
                    <?php foreach ($sports as $sport): ?>
                        <option class="text-gray-900" value="<?= $sport['sportID'] ?>">
                            <?= htmlspecialchars($sport['sport_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <a href="login.php"
                    class="flex items-center gap-2 bg-white text-blue-600 text-[10px] md:text-xs font-bold uppercase px-3 py-2 md:px-4 rounded-lg hover:bg-blue-50 transition-all shadow">
                    Đăng nhập
                </a>
            </div>

            <div class="flex justify-end md:justify-center">
                <div id="realTimeClock"
                    class="text-sm md:text-2xl font-black font-mono tracking-widest text-white dark:text-blue-400 bg-blue-700/50 dark:bg-blue-900/30 px-3 py-1 rounded-xl border border-blue-400/30 dark:border-blue-500/20 shadow-sm">
                    00:00:00
                </div>
            </div>

            <div class="hidden md:flex justify-end"></div>
        </div>

        <div class="flex-grow table-wrapper custom-scrollbar">
            <table id="scheduleTable" class="w-full border-collapse text-sm">
            </table>
        </div>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const html = document.documentElement;
        const sportSelect = document.getElementById("sportSelect");

        function updateThemeIcon() {
            if (html.classList.contains('dark')) {
                themeIcon.className = 'bi bi-sun-fill text-lg text-white';
            } else {
                themeIcon.className = 'bi bi-moon-stars-fill text-lg text-white';
            }
        }

        if (localStorage.getItem('theme') === 'light') {
            html.classList.remove('dark');
        }
        updateThemeIcon();

        themeToggle.addEventListener('click', () => {
            html.classList.toggle('dark');
            localStorage.setItem('theme', html.classList.contains('dark') ? 'dark' : 'light');
            updateThemeIcon();
        });

        function fetchSchedule() {
            const sportID = sportSelect.value;
            if (!sportID) return;
            fetch("get_public_schedule.php?sportID=" + sportID)
                .then(res => res.json())
                .then(data => {
                    renderTable(data);
                });
        }

        sportSelect.addEventListener("change", fetchSchedule);
        window.addEventListener('DOMContentLoaded', fetchSchedule);

        function renderTable(data) {
            const table = document.getElementById("scheduleTable");
            table.innerHTML = "";

            if (!data.grounds || !data.grounds.length) {
                table.innerHTML = "<tr><td class='p-20 text-center text-gray-500'>Không tìm thấy dữ liệu sân.</td></tr>";
                return;
            }

            let header = `<thead class="bg-gray-100 dark:bg-[#1e293b] text-blue-600 dark:text-blue-400 uppercase text-[11px] tracking-widest sticky top-0 z-50"><tr>
                <th class="border-b border-r border-gray-200 dark:border-white/5 p-5 sticky-col bg-gray-100 dark:bg-[#1e293b] w-32 shadow-sm">Thời gian</th>`;

            data.grounds.forEach(g => {
                header += `<th class="border-b border-r border-gray-200 dark:border-white/5 p-5 min-w-[200px] font-extrabold text-gray-800 dark:text-white text-center">${g.name}</th>`;
            });
            header += "</tr></thead><tbody>";

            data.slots.forEach((slot, index) => {
                let rowBg = index % 2 === 0 ? 'bg-white dark:bg-[#0f172a]' : 'bg-gray-50/50 dark:bg-[#131c2f]';
                let timeCellBg = index % 2 === 0 ? 'bg-white dark:bg-[#0f172a]' : 'bg-[#fcfcfd] dark:bg-[#0f172a]';

                if (index === 0) {
                    rowBg = 'bg-blue-50/60 dark:bg-blue-600/10 shadow-[inset_0_0_20px_rgba(59,130,246,0.1)]';
                    timeCellBg = 'bg-blue-100/50 dark:bg-blue-900/40';
                }

                let row = `<tr class="${rowBg} hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors duration-200">
                    <td class="whitespace-nowrap border-r border-b border-gray-200 dark:border-white/5 p-5 font-bold text-center text-blue-600 dark:text-blue-400 sticky-col ${timeCellBg} shadow-sm">
                        ${slot.label}
                        ${index === 0 ? '<span class="block text-[9px] uppercase mt-1 opacity-70">Hiện tại</span>' : ''}
                    </td>`;

                data.grounds.forEach(g => {
                    const booking = data.bookings.find(b => b.groundID == g.groundID && b.start_time === slot.start);
                    if (booking) {
                        row += `
                        <td class="border-r border-b border-gray-200 dark:border-white/5 p-2">
                            <div class="bg-blue-600 text-white border border-blue-400/20 py-3 px-3 rounded-xl flex flex-col items-center shadow-md transform scale-[1.02]">
                                <span class="font-bold text-center text-[11px] md:text-[13px] leading-tight mb-1 truncate w-full">${booking.full_name}</span>
                                <span class="text-[9px] opacity-90 font-mono truncate w-full text-center">${booking.email}</span>
                            </div>
                        </td>`;
                    } else {
                        row += `
                        <td class="border-r border-b border-gray-200 dark:border-white/5 p-2">
                            <div class="py-4 flex justify-center items-center">
                                <span class="text-[12px] font-black uppercase tracking-tighter ${index === 0 ? 'text-blue-400 dark:text-blue-500' : 'text-gray-300 dark:text-gray-700'}">Trống</span>
                            </div>
                        </td>`;
                    }
                });
                row += "</tr>";
                header += row;
            });
            table.innerHTML = header + "</tbody>";
        }

        function updateClock() {
            const clockElement = document.getElementById('realTimeClock');
            if (!clockElement) return;

            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');

            if (minutes === "00" && seconds === "00") {
                fetchSchedule();
            }

            const isVisible = now.getMilliseconds() < 500;
            const opacity = isVisible ? '1' : '0.2';
            const sep = `<span style="opacity: ${opacity}; transition: opacity 0.1s;">:</span>`;
            clockElement.innerHTML = `${hours}${sep}${minutes}${sep}${seconds}`;
        }

        setInterval(updateClock, 100);
        updateClock();
    </script>
</body>

</html>
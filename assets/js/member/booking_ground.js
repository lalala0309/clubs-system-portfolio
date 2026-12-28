// booking_ground.js — chế độ Bảng
// Priority: 3=STAFF, 2=STUDENT+club, 1=STUDENT ngoài club

let currentCourtName = 'Sân';
let selectedBooking = { groundID: null, booking_date: null, start_time: null, end_time: null };
let currentSportID = window.APP_CONFIG.CURRENT_SPORT_ID;
let myPriorityLevel = 1;
let countdownInterval = null;
let activeDayColIndex = -1;

window.addEventListener('DOMContentLoaded', () => {
    if (currentSportID) {
        const sportCard = document.querySelector(`.club-card[data-sport-id="${currentSportID}"]`);
        if (sportCard) {
            const attr = sportCard.getAttribute('onclick');
            const match = attr.match(/openTimetable\(\d+,\s*'([^']+)'\)/);
            const name = match ? match[1] : sportCard.querySelector('h3').innerText.trim();
            openTimetable(currentSportID, name);
        }
    }
    initLegendEvents();
});

// ═══════════════════════════════════════════════════════════
//  MỞ BẢNG LỊCH
// ═══════════════════════════════════════════════════════════
function openTimetable(sportID, sportName) {
    currentSportID = sportID;
    document.getElementById('current-club-title').innerText = sportName;
    document.getElementById('view-timetable-panel').classList.add('open');
    document.getElementById('view-clubs-panel').classList.add('hidden');

    // lấy sân
    fetch(`./get_grounds_by_sport.php?sportID=${sportID}&userID=${window.APP_CONFIG.CURRENT_USER_ID}`)
        .then(res => res.json())
        .then(data => {
            if (!data || data.length === 0) { showNoGrounds(); return; }
            window.groundsData = data;

            document.getElementById('weeklyUsageBadge').style.display = 'flex';
            renderCourts(data);
        });

    // lấy priority user 
    fetch(`./get_user_priority.php?sportID=${sportID}`)
        .then(res => res.json())
        .then(data => {
            myPriorityLevel = parseInt(data.priority) || 1;
        });
}

// ═══════════════════════════════════════════════════════════
//  RENDER TABS SÂN
// ═══════════════════════════════════════════════════════════
function renderCourts(grounds) {
    const container = document.getElementById('court-tabs-container');
    container.innerHTML = '';
    const savedID = sessionStorage.getItem('reopen_ground_id');

    grounds.forEach((g, i) => {
        const isActive = (savedID && g.groundID == savedID) || (!savedID && i === 0);
        container.innerHTML += `
            <button data-ground-id="${g.groundID}" onclick="changeCourt(this)"
                class="court-tab w-8 h-8 rounded-md border bg-white shadow-sm text-[9px] font-black transition-all ${isActive ? 'active' : 'text-slate-400'}">
                ${g.name}
            </button>`;
    });

    const target = savedID
        ? container.querySelector(`[data-ground-id="${savedID}"]`)
        : container.querySelector('.court-tab');

    if (target) changeCourt(target);
    sessionStorage.removeItem('reopen_ground_id');
}

// ═══════════════════════════════════════════════════════════
//  ĐỔI SÂN
// ═══════════════════════════════════════════════════════════
function changeCourt(btn) {
    const groundID = btn.dataset.groundId;
    selectedBooking.groundID = groundID;

    const ground = groundsData.find(g => g.groundID == groundID);
    if (!ground) return;

    currentCourtName = 'Sân ' + ground.name;
    document.getElementById('selected-court-label').innerText = currentCourtName;

    document.querySelectorAll('.court-tab').forEach(el => {
        el.classList.remove('active');
        el.classList.add('text-slate-400');
    });
    btn.classList.add('active');
    btn.classList.remove('text-slate-400');

    renderTimeTable(ground.open_time.slice(0, 5), ground.close_time.slice(0, 5));
    loadSlotsForGround(groundID);
    loadWeeklyUsage(groundID, window.APP_CONFIG.JSMONDAY);
}

// ═══════════════════════════════════════════════════════════
//  FETCH SLOTS + TÔ MÀU (dùng chung cho changeCourt & reload)
// ═══════════════════════════════════════════════════════════
function loadSlotsForGround(groundID) {
    Promise.all([
        fetch(`./get_locked_slots.php?groundID=${groundID}&week_offset=${window.APP_CONFIG.WEEK_OFFSET}`).then(r => r.json()),
        fetch(`./get_booked_slots.php?groundID=${groundID}&week_offset=${window.APP_CONFIG.WEEK_OFFSET}`).then(r => r.json())
    ]).then(([locks, rawBookings]) => {
        // ── Phân biệt format cũ (array = team) vs mới (object = individual) ──
        if (Array.isArray(rawBookings)) {
            markBookedSlots(rawBookings, 'team', null);
        } else {
            markBookedSlots(rawBookings.bookings, rawBookings.sport_type, rawBookings.sport_capacity);
        }
        markLockedSlots(locks);
        disablePastSlots();
        setTimeout(() => {
            bindDayHeaderClick();
            const table = document.querySelector('#view-timetable-panel .grid-table');
            if (table && table.classList.contains('view-1-day') && activeDayColIndex > 0) {
                applyDayColumn(activeDayColIndex);
            }
        }, 50);
    });
}

// ═══════════════════════════════════════════════════════════
//  RENDER BẢNG GIỜ
// ═══════════════════════════════════════════════════════════
function generateTimeRanges(open, close) {
    const ranges = [];
    let cur = new Date(`2000-01-01T${open}`);
    const end = new Date(`2000-01-01T${close}`);
    while (cur < end) {
        let nxt = new Date(cur);
        nxt.setHours(nxt.getHours() + 1);
        ranges.push(`${cur.toTimeString().slice(0, 5)}-${nxt.toTimeString().slice(0, 5)}`);
        cur = nxt;
    }
    return ranges;
}

function renderTimeTable(openTime, closeTime) {
    const DAYS = window.APP_CONFIG.DAYS;
    const ranges = generateTimeRanges(openTime, closeTime);
    const tbody = document.getElementById('timeTableBody');
    tbody.innerHTML = '';

    ranges.forEach(range => {
        let row = `<tr><td class="time-cell text-center bg-[#FDFDFF] px-1"><span class="time-text text-[9px] font-bold text-slate-500">${range}</span></td>`;
        DAYS.forEach(d => {
            row += `<td class="grid-cell cell-available" data-day="${d[1]}" data-time="${range}" onclick="openPanel('${range}','${d[0]} - ${d[1]}')"></td>`;
        });
        row += `</tr>`;
        tbody.innerHTML += row;
    });
}

// ═══════════════════════════════════════════════════════════
//  CLICK HEADER → TOGGLE 1 NGÀY
// ═══════════════════════════════════════════════════════════
function bindDayHeaderClick() {
    const headers = document.querySelectorAll('#view-timetable-panel .grid-table thead th');
    headers.forEach((th, index) => {
        if (index === 0) return;
        th.onclick = () => {
            const table = document.querySelector('#view-timetable-panel .grid-table');
            const selected = th.classList.contains('current-day-col') && table.classList.contains('view-1-day');
            if (selected) {
                table.classList.remove('view-1-day');
                document.querySelectorAll('#view-timetable-panel .current-day-col').forEach(el => el.classList.remove('current-day-col'));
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
    document.querySelectorAll('#view-timetable-panel .current-day-col').forEach(el => el.classList.remove('current-day-col'));
    const headers = document.querySelectorAll('#view-timetable-panel .grid-table thead th');
    if (headers[colIndex]) headers[colIndex].classList.add('current-day-col');
    document.querySelectorAll('#view-timetable-panel .grid-table tbody tr').forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells[colIndex]) cells[colIndex].classList.add('current-day-col');
    });
}

// ═══════════════════════════════════════════════════════════
//  TÔ MÀU Ô THEO ĐỘ ƯU TIÊN
//  Xanh lá    = ô của chính mình
//  Xanh dương = người khác, ưu tiên thấp hơn → có thể đè
//  Đỏ         = người khác, ưu tiên cao hơn hoặc ngang → không thể đè
// ═══════════════════════════════════════════════════════════
function markBookedSlots(bookings, sportType, capacity) {
    const thMap = { 0: 'CN', 1: 'Thứ 2', 2: 'Thứ 3', 3: 'Thứ 4', 4: 'Thứ 5', 5: 'Thứ 6', 6: 'Thứ 7' };

    // Reset tất cả ô
    document.querySelectorAll('#timeTableBody .grid-cell').forEach(cell => {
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
            openPanel(cell.dataset.time, `${thMap[dateObj.getDay()]} - ${cell.dataset.day}`);
        };
    });

    // ── TEAM: logic cũ giữ nguyên hoàn toàn ──────────────────────────
    if (!sportType || sportType === 'team') {
        bookings.forEach(b => {
            document.querySelectorAll('#timeTableBody .grid-cell').forEach(cell => {
                if (cell.dataset.day !== b.booking_date) return;
                if (cell.dataset.time !== `${b.start_time}-${b.end_time}`) return;

                cell.classList.remove('cell-available');
                const existingPriority = parseInt(b.priority) || 1;

                if (b.userID == window.APP_CONFIG.CURRENT_USER_ID) {
                    cell.dataset.bookingId = b.bookingID;
                    cell.classList.add('cell-my-booking');
                    cell.onclick = () => openCancelPanel(b);
                } else if (existingPriority < myPriorityLevel) {
                    cell.dataset.bookedBy = b.userID;
                    cell.dataset.existingPriority = existingPriority;
                    cell.classList.add('cell-can-override');
                    cell.onclick = () => {
                        const [d, m] = cell.dataset.day.split('/');
                        const dateObj = new Date(new Date().getFullYear(), m - 1, d);
                        openOverridePanel(b, `${thMap[dateObj.getDay()]} - ${cell.dataset.day}`);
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
        return; // ← dừng, không chạy logic individual
    }

    // ── INDIVIDUAL: gom booking theo slot, hiển thị số người ─────────
    const slotMap = {};
    bookings.forEach(b => {
        const key = `${b.booking_date}|${b.start_time}-${b.end_time}`;
        if (!slotMap[key]) slotMap[key] = [];
        slotMap[key].push(b);
    });

    document.querySelectorAll('#timeTableBody .grid-cell').forEach(cell => {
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

        // Click → mở panel chi tiết
        cell.onclick = (e) => {
            e.stopPropagation();
            openIndividualDetailPanel(list, cap, cell.dataset.day, cell.dataset.time);
        };
    });
}

// ═══════════════════════════════════════════════════════════
//  KHOÁ SLOT
// ═══════════════════════════════════════════════════════════
function markLockedSlots(locks) {
    locks.forEach(lock => {
        const lockDate = formatVNDate(lock.lock_date);
        const lockStart = lock.start_time.slice(0, 5);
        const lockEnd = lock.end_time.slice(0, 5);
        document.querySelectorAll('#timeTableBody .grid-cell').forEach(cell => {
            if (cell.dataset.day !== lockDate) return;
            const [s, e] = cell.dataset.time.split('-');
            if (toMin(s) < toMin(lockEnd) && toMin(e) > toMin(lockStart)) {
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

// ═══════════════════════════════════════════════════════════
//  DISABLE QUÁ KHỨ & NGOÀI 14 NGÀY
// ═══════════════════════════════════════════════════════════
function disablePastSlots() {
    const now = new Date();
    const maxDate = new Date(); maxDate.setDate(now.getDate() + 14);
    document.querySelectorAll('#timeTableBody .grid-cell').forEach(cell => {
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

// ═══════════════════════════════════════════════════════════
//  PANEL XÁC NHẬN — ĐẶT MỚI
// ═══════════════════════════════════════════════════════════
function openPanel(time, date) {
    delete selectedBooking.bookingID;
    delete selectedBooking.bookedBy;
    delete selectedBooking.existingPriority;

    selectedBooking.groundID =
        document.querySelector('.court-tab.active')?.dataset.groundId;


    const [start, end] = time.split('-');
    selectedBooking.start_time = start;
    selectedBooking.end_time = end;
    selectedBooking.booking_date = date.split(' - ')[1];

    const btn = document.getElementById('btn-confirm');
    btn.innerText = 'Xác nhận gửi yêu cầu';
    btn.className = 'w-full py-3 bg-indigo-600 text-white rounded-2xl font-black text-[11px] uppercase';

    document.getElementById('info-time').innerText = time;
    document.getElementById('info-date').innerText = date;
    document.getElementById('info-court').innerText = currentCourtName;
    document.getElementById('right-panel').classList.add('active');
}


window.onBookCallback = function (time, fullDateLabel) {
    openPanel(time, fullDateLabel);
};
// ═══════════════════════════════════════════════════════════
//  PANEL XÁC NHẬN — GHI ĐÈ
// ═══════════════════════════════════════════════════════════
function openOverridePanel(booking, dateLabel) {
    delete selectedBooking.bookingID;
    selectedBooking.bookedBy = booking.userID;
    selectedBooking.existingPriority = booking.priority;
    selectedBooking.start_time = booking.start_time;
    selectedBooking.end_time = booking.end_time;
    selectedBooking.booking_date = booking.booking_date;

    const btn = document.getElementById('btn-confirm');
    btn.innerText = 'Ghi đè & Đặt sân';
    btn.className = 'w-full py-3 bg-amber-500 text-white rounded-2xl font-black text-[11px] uppercase';

    document.getElementById('info-time').innerText = `${booking.start_time}-${booking.end_time}`;
    document.getElementById('info-date').innerText = dateLabel;
    document.getElementById('info-court').innerText = currentCourtName;
    document.getElementById('right-panel').classList.add('active');
}

// ═══════════════════════════════════════════════════════════
//  PANEL XÁC NHẬN — HUỶ
// ═══════════════════════════════════════════════════════════
function openCancelPanel(booking) {
    selectedBooking.bookingID = booking.bookingID;
    delete selectedBooking.bookedBy;
    document.getElementById('info-time').innerText = `${booking.start_time}-${booking.end_time}`;
    document.getElementById('info-date').innerText = booking.booking_date;
    document.getElementById('info-court').innerText = currentCourtName;
    const btn = document.getElementById('btn-confirm');
    btn.innerText = 'Huỷ đặt sân';
    btn.className = 'w-full py-3 bg-red-600 text-white rounded-2xl font-black text-[11px] uppercase';
    document.getElementById('right-panel').classList.add('active');
}

function closePanel() {
    document.getElementById('right-panel').classList.remove('active');
}

// ═══════════════════════════════════════════════════════════
//  NÚT XÁC NHẬN
// ═══════════════════════════════════════════════════════════
document.getElementById('btn-confirm')?.addEventListener('click', () => {
    if (selectedBooking.bookingID) {
        if (!confirm('Bạn chắc chắn muốn huỷ lịch này?')) return;
        fetch('./cancel_booking.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ bookingID: selectedBooking.bookingID })
        }).then(r => r.json()).then(data => {
            if (data.status === 'success') {
                alert('Huỷ thành công');
                closePanel();
                reloadCurrentCourt();
            } else alert(data.message);
        });
        return;
    }

    if (selectedBooking.bookedBy) {
        if (!confirm('Bạn có độ ưu tiên cao hơn. Xác nhận ghi đè lịch người này?')) return;
        const fd = new FormData();
        for (let k in selectedBooking) fd.append(k, selectedBooking[k]);
        fetch('./handle_booking.php', { method: 'POST', body: fd }).then(r => r.json()).then(data => {
            if (data.status === 'success') { alert('Ghi đè và đặt sân thành công'); closePanel(); reloadCurrentCourt(); }
            else alert(data.message);
        });
        return;
    }

    if (!selectedBooking.groundID) return alert('Lỗi: Chưa chọn sân');
    const fd = new FormData();
    for (let k in selectedBooking) fd.append(k, selectedBooking[k]);
    fetch('./handle_booking.php', { method: 'POST', body: fd }).then(r => r.json()).then(data => {
        if (data.status === 'success') { alert('Đặt sân thành công'); closePanel(); reloadCurrentCourt(); }
        else alert(data.message);
    });
});

// ═══════════════════════════════════════════════════════════
//  RELOAD — chỉ tô lại màu ô + cập nhật badge, không render lại bảng
// ═══════════════════════════════════════════════════════════
function reloadCurrentCourt() {
    const activeBtn = document.querySelector('.court-tab.active');
    if (!activeBtn) return;
    const groundID = activeBtn.dataset.groundId;
    loadSlotsForGround(groundID);
    loadWeeklyUsage(groundID, window.APP_CONFIG.JSMONDAY);
}

function changeWeek(offset) {
    const url = new URL(window.location.href);
    url.searchParams.set('week_offset', offset);
    url.searchParams.set('view_mode', 'table');
    if (currentSportID) {
        url.searchParams.set('sportID', currentSportID);
        const gid = document.querySelector('.court-tab.active')?.getAttribute('data-ground-id');
        if (gid) sessionStorage.setItem('reopen_ground_id', gid);
    }
    window.location.href = url.href;
}

function backToClubs() {
    document.getElementById('view-timetable-panel').classList.remove('open');
    document.getElementById('view-clubs-panel').classList.remove('hidden');
    const url = new URL(window.location.href);
    url.searchParams.delete('sportID');
    window.history.replaceState({}, '', url.href);
    currentSportID = null;
    sessionStorage.clear();
    closePanel();
    const table = document.querySelector('#view-timetable-panel .grid-table');
    if (table) table.classList.remove('view-1-day');
    activeDayColIndex = -1;
}

// ═══════════════════════════════════════════════════════════
//  BADGE SỐ LƯỢT
// ═══════════════════════════════════════════════════════════
function loadWeeklyUsage(groundID, date) {
    fetch(`./get_weekly_usage.php?groundID=${groundID}&date=${date}`)
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('weeklyUsageBadge');
            const typeLabel = { staff: 'Cán bộ', member: 'Thành viên', guest: 'Sinh viên' };
            const typeClass = { staff: 'staff', member: 'member', guest: 'guest' };
            const label = typeLabel[data.user_type] || 'Sinh viên';
            const cls = typeClass[data.user_type] || 'guest';

            let expireHtml = '';
            if (data.fee_expire && data.user_type === 'member') {
                const exp = new Date(data.fee_expire);
                const fmt = `${String(exp.getDate()).padStart(2, '0')}/${String(exp.getMonth() + 1).padStart(2, '0')}/${exp.getFullYear()}`;
                expireHtml = `<span id="countdown-text" class="text-indigo-500 font-bold">HSD: ${fmt}</span>`;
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

function showNoGrounds() {
    const body = document.querySelector('#view-timetable-panel .tt-body');
    if (body) body.innerHTML = `<div class="w-full h-full flex items-center justify-center">
        <div class="text-center p-8">
            <i class="bi bi-exclamation-circle text-4xl text-slate-400 mb-4 block"></i>
            <p class="text-slate-500 font-bold text-lg">Không tìm thấy sân nào</p>
        </div>
    </div>`;
    document.getElementById('weeklyUsageBadge').style.display = 'none';
}

function toggleSidebar() {
    document.getElementById('main-sidebar').classList.toggle('-translate-x-full');
    document.getElementById('sidebar-overlay').classList.toggle('active');
}

function toMin(t) { const [h, m] = t.split(':'); return (+h) * 60 + (+m); }

function formatVNDate(mysqlDate) {
    const d = new Date(mysqlDate);
    return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0');
}

function initLegendEvents() {
    const btn = document.getElementById('legendToggle');
    const box = document.getElementById('colorLegend');
    if (!btn || !box) return;
    btn.addEventListener('click', e => {
        e.stopPropagation();
        if (window.innerWidth <= 768) {
            box.classList.remove('hidden');
            box.classList.toggle('active');
        } else {
            box.classList.toggle('hidden');
        }
    });
    document.addEventListener('click', e => {
        if (!box.contains(e.target) && e.target !== btn) {
            if (window.innerWidth <= 768) box.classList.remove('active');
            else box.classList.add('hidden');
        }
    });
}

function closeLegend() {
    const box = document.getElementById('colorLegend');
    if (window.innerWidth <= 768) {
        box.classList.remove('active');
        setTimeout(() => box.classList.add('hidden'), 400);
    } else {
        box.classList.add('hidden');
    }
}

// ═══════════════════════════════════════════════════════════
//  INDIVIDUAL DETAIL PANEL (chế độ Bảng)
// ═══════════════════════════════════════════════════════════
function openIndividualDetailPanel(bookings, capacity, day, time) {
    document.getElementById('idp-title').innerText = 'Danh sách đặt sân';
    document.getElementById('idp-subtitle').innerText =
        `${day} · ${time} · ${bookings.length}/${capacity} chỗ`;

    const list = document.getElementById('idp-list');
    const myID = window.APP_CONFIG.CURRENT_USER_ID;

    if (bookings.length === 0) {
        list.innerHTML = `<p class="text-xs text-slate-400 text-center py-4">Chưa có ai đặt</p>`;
    } else {
        list.innerHTML = bookings.map((b, i) => {
            const isMe = b.userID == myID;
            return `
            <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border ${isMe ? 'border-green-200 bg-green-50' : 'border-slate-100'}">
                <div class="w-7 h-7 rounded-full ${isMe ? 'bg-green-100 text-green-600' : 'bg-indigo-100 text-indigo-600'} flex items-center justify-center font-bold text-xs flex-shrink-0">
                    ${i + 1}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-xs font-bold text-slate-700 truncate">
                        ${b.full_name}${isMe ? ' <span class="text-green-500 font-normal">(Bạn)</span>' : ''}
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">${b.email}</div>
                </div>
                ${isMe ? `
                <button onclick="cancelBookingIndividual(${b.id}, '${day}', '${time}')"
                    class="w-6 h-6 rounded-full bg-red-50 flex items-center justify-center text-red-400 hover:bg-red-100 transition flex-shrink-0">
                    <i class="bi bi-x text-xs"></i>
                </button>` : ''}
            </div>`;
        }).join('');
    }

    // Nếu chưa kín và chưa đặt → hiện nút đặt
    const alreadyBooked = bookings.some(b => b.userID == myID);
    const isFull = bookings.length >= capacity;
    const bookBtn = document.getElementById('idp-book-btn');

    if (!isFull && !alreadyBooked) {
        bookBtn.classList.remove('hidden');

        bookBtn.onclick = () => {
            if (!day || !time) {
                console.error('Thiếu day/time', day, time);
                return;
            }

            closeIndividualDetailPanel();

            const parts = day.split('/');
            if (parts.length < 2) {
                console.error('Sai format ngày:', day);
                return;
            }

            const [d, m] = parts;

            const dateObj = new Date(
                new Date().getFullYear(),
                parseInt(m) - 1,
                parseInt(d)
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

            openPanel(
                time,
                `${thMap[dateObj.getDay()]} - ${day}`
            );
        };
    } else {
        bookBtn.classList.add('hidden');
    }

    document.getElementById('individual-detail-panel').classList.remove('hidden');
}

function closeIndividualDetailPanel() {
    document.getElementById('individual-detail-panel').classList.add('hidden');
}

function cancelBookingIndividual(bookingID, day, time) {
    if (!confirm('Bạn chắc chắn muốn huỷ lịch này?')) return;
    fetch('./cancel_booking.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ bookingID })
    }).then(r => r.json()).then(data => {
        if (data.status === 'success') {
            alert('Huỷ thành công');
            closeIndividualDetailPanel();
            reloadCurrentCourt();
        } else alert(data.message);
    });
}


/* ######## MỞ ĐÓNG SIDEBAR ######## */
/*
 * Toggle hiển thị sidebar và overlay nền
 * - Sidebar: trượt vào/ra bằng class Tailwind (-translate-x-full)
 * - Overlay: bật/tắt lớp phủ để click ra ngoài đóng sidebar
 */
function toggleSidebar() {
    const sidebar = document.getElementById('main-sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('active');
}


/* ######## PANEL CHI TIẾT CLB ######## */
/*
 * Lấy DOM của panel hiển thị thông tin chi tiết CLB (bên phải)
 * Panel sẽ được bật khi user chọn một CLB
 */
const panel = document.getElementById('right-panel');


/* ######## LOAD CHI TIẾT CÂU LẠC BỘ ######## */
/*
 * Gọi API để lấy thông tin CLB và render lên giao diện
 * @param clubID - ID của câu lạc bộ cần xem chi tiết
 */
function loadClubDetail(clubID) {

    /* --- Gọi API backend --- */
    fetch(`get_club_detail.php?clubID=${clubID}`)
        .then(res => res.json())
        .then(data => {
            /* --- Kiểm tra lỗi từ backend --- */
            if (data.error) return;

            /* ===== Thông tin cơ bảng câu lạc bộ ===== */
            document.getElementById('club-name').innerText = data.club_name;
            document.getElementById('founded-date').innerText = formatDate(data.founded_date);
            document.getElementById('member-count').innerText = data.member_count;
            document.getElementById('ground-count').innerText = data.ground_count;

            /* ===== Thông tin thành viên ===== */
            document.getElementById('join-date').innerText = formatDate(data.join_date);
            document.getElementById('fee-paid').innerText = formatDate(data.fee_paid_date);
            document.getElementById('monthly-fee').innerText = formatCurrency(data.monthly_fee);
            /* Gán clubID cho nút rời câu lạc bộ để xử lý sau */
            document.getElementById('btn-leave').setAttribute('data-id', clubID);

            /* ===== Xử lý trạng thái hạn phí ===== */
            const expireEl = document.getElementById('fee-expire');

            /* Convert ngày hết hạn (nếu có) */
            const expireDate = data.fee_expire_date ? new Date(data.fee_expire_date) : null;

            /* Lấy ngày hiện tại (reset giờ về 00:00 để tránh lệch ngày) */
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            /* --- Trường hợp chưa đóng phí --- */
            if (!expireDate) {
                expireEl.innerText = 'Chưa đóng phí';
                expireEl.className = 'font-bold text-red-500';
            } else {
                /* Tính số ngày còn lại trước khi hết hạn */
                const diffDays = Math.ceil(
                    (expireDate - today) / (1000 * 60 * 60 * 24)
                );
                /* Hiển thị ngày hết hạn */
                expireEl.innerText = formatDate(data.fee_expire_date);
                /* --- Đổi màu theo trạng thái --- */
                if (diffDays < 0) {
                    /* Đã hết hạn */
                    expireEl.className = 'font-bold text-red-500';
                } else if (diffDays <= 7) {
                    /* Sắp hết hạn (<= 7 ngày) */
                    expireEl.className = 'font-bold text-orange-400';
                } else {
                    /* Còn hạn */
                    expireEl.className = 'font-bold text-slate-800';
                }
            }

            /* ===== Render lịch hoạt động ===== */
            renderSchedule(data.schedule);
            /* Hiển thị panel chi tiết */
            panel.classList.add('active');
        })
        .catch(err => {
            console.error('Lỗi load chi tiết CLB:', err);
        });
}


/* ######## FORMAT DỮ LIỆU ######## */
/*
 * Format số tiền sang dạng tiền tệ VND
 * - Nếu không có giá trị => hiển thị "Miễn phí"
 * - Có giá trị           => format theo locale vi-VN
 */
function formatCurrency(amount) {
    if (!amount) return 'Miễn phí';
    return Number(amount).toLocaleString('vi-VN') + ' đồng';
}

/*
 * Format ngày sang định dạng dd/mm/yyyy (vi-VN)
 * - Nếu null/undefined => hiển thị "-"
 */
function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('vi-VN');
}


/* ######## RENDER LỊCH TẬP ######## */
/*
 * Hiển thị lịch tập trong tuần của CLB
 * @param schedule - danh sách lịch (array)
 */
function renderSchedule(schedule) {
    const ul = document.getElementById('weekly-schedule');

    /* Reset danh sách */
    ul.innerHTML = '';

    /* Nếu không có lịch */
    if (!schedule || schedule.length === 0) {
        ul.innerHTML = `<li class="text-slate-400 italic">Chưa có lịch tập tuần này</li>`;
        return;
    }

    /* Render từng lịch */
    schedule.forEach(item => {
        const date = new Date(item.booking_date);

        /* Lấy thứ và ngày */
        const weekday = date.toLocaleDateString('vi-VN', { weekday: 'long' });
        const day = date.toLocaleDateString('vi-VN');

        ul.innerHTML += `
            <li class="flex justify-between">
                <span>${weekday} (${day})</span>
                <span class="font-bold">
                    ${item.start_time.slice(0, 5)} – ${item.end_time.slice(0, 5)} / ${item.ground_name}
                </span>
            </li>`;
    });
}


/* ######## ĐÓNG PANEL ######## */
/*
 * Ẩn panel chi tiết CLB
 * - Remove class active
 * - Reset các input chọn sân (checkbox/radio)
 */
function closePanel() {
    panel.classList.remove('active');

    document.querySelectorAll('.court-input')
        .forEach(i => i.checked = false);
}


/* ######## KHỞI TẠO SAU KHI LOAD TRANG ######## */
document.addEventListener('DOMContentLoaded', function () {

    /* ===== Xử lý rời câu lạc bộ ===== */
    const btnLeave = document.getElementById('btn-leave');

    if (btnLeave) {
        btnLeave.onclick = function () {
            const clubID = this.getAttribute('data-id');

            /* Kiểm tra đã chọn CLB chưa */
            if (!clubID || clubID === '') {
                alert('Vui lòng chọn một câu lạc bộ trước!');
                return;
            }

            /* Xác nhận hành động */
            if (!confirm('Bạn có chắc chắn muốn rời khỏi câu lạc bộ này?')) return;

            /* Gọi API rời CLB */
            fetch('../clubs/leave_club.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID: parseInt(clubID) })
            })
                .then(res => res.json())
                .then(data => {

                    /* Thành công */
                    if (data.success) {
                        alert('Đã rời câu lạc bộ thành công!');
                        location.reload();
                    } else {
                        alert('Lỗi server !');
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    alert('Có lỗi xảy ra khi kết nối máy chủ.');
                });
        };
    }


    /* ===== SORT DANH SÁCH CLB THEO TRẠNG THÁI ===== */
    const grid = document.querySelector('.grid');
    if (grid) {
        const cards = Array.from(grid.children);

        /* Lấy ngày hiện tại (reset giờ) */
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        /*
         * Xác định trạng thái thẻ CLB theo hạn phí
         * return:
         * 0 - còn hạn
         * 1 - sắp hết hạn (<= 7 ngày)
         * 2 - hết hạn / chưa đóng
         */
        const getStatus = (el) => {
            const expire = el.getAttribute('data-expire');

            /* Không có dữ liệu => xem như hết hạn */
            if (!expire || expire.trim() === '') return 2;

            const diff = Math.ceil(
                (new Date(expire) - today) / (1000 * 60 * 60 * 24)
            );

            if (diff < 0) return 2;     // hết hạn
            if (diff <= 7) return 1;    // sắp hết hạn
            return 0;                   // còn hạn
        };

        /* Sort theo trạng thái: còn hạn -> sắp hết -> hết hạn */
        cards.sort((a, b) => getStatus(a) - getStatus(b));

        /* Render lại DOM sau khi sort */
        cards.forEach(card => grid.appendChild(card));
    }
});
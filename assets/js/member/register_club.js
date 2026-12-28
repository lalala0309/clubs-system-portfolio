/* ######## MỞ SIDEBAR ######## */
function toggleSidebar() {
    const sidebar = document.getElementById('main-sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('active');
}



/* ######## LOAD CHI TIẾT CÂU LẠC BỘ ######## */
/* selectedClubID: Lưu câu lạc bộ đang chọn, dùng lại khi bấm nút Gửi yêu cầu */
/* selectedClubName: Lưu tên câu lạc bộ */
/* penal: Điều khiển UI, đóng mở panel */
let selectedClubID = null;
let selectedClubName = '';
const panel = document.getElementById('right-panel');

/* Lấy thông tin CLB hiển thị dữ liệu lên UI */
function loadClubDetail(clubID) {
    /* Gọi API lấy dữ liệu */
    fetch(`./get_club_detail.php?clubID=${clubID}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) return alert(data.error);

            selectedClubID = clubID;
            selectedClubName = data.name;

            document.getElementById('display-name').innerText = data.name;
            document.getElementById('monthly_fee').innerText = data.monthly_fee;
            document.getElementById('display-role').innerText = 'Câu lạc bộ thể thao';
            document.getElementById('founded').innerText = data.founded;
            document.getElementById('members').innerText = data.members;
            document.getElementById('sports').innerText = data.sports;
            document.getElementById('grounds').innerText = data.grounds;

            // xử lý đăng nhập
            const btn = document.getElementById('btn-register');

            // reset mặc định
            btn.disabled = false;
            btn.innerText = 'Gửi yêu cầu';
            btn.classList.remove('bg-gray-400');
            btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
            btn.style.cursor = 'pointer';

            if (data.join_status === 0) {
                btn.innerText = 'Đã gửi yêu cầu';
                btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                btn.classList.add('bg-gray-400');
                btn.disabled = true;
                btn.style.cursor = 'not-allowed';
            }

            if (data.join_status === 1) {
                btn.innerText = 'Đã là thành viên';
                btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                btn.classList.add('bg-gray-400');
                btn.disabled = true;
                btn.style.cursor = 'not-allowed';
            }

            panel.classList.add('active');
        })
        .catch(err => {
            console.error(err);
            alert('JS ERROR:\n' + err.message);
        });
}


/* ######## ĐÓNG PANEL CHI TIẾT CLB ######## */
function closePanel() {
    panel.classList.remove('active');
    selectedClubID = null;
    document.querySelectorAll('.court-input').forEach(i => i.checked = false);
}


/* ######## XỬ LÝ GỬI YÊU CẦU THAM GIA ######## */
document.getElementById('btn-register').addEventListener('click', () => {
    if (!selectedClubID) return alert('Vui lòng chọn câu lạc bộ');
    if (!confirm('Gửi yêu cầu tham gia câu lạc bộ này để quản lý xét duyệt?')) return;

    fetch('./request_join_club.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ clubID: selectedClubID })
    })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
            } else {
                alert('Yêu cầu tham gia đã được gửi.\nVui lòng chờ quản lý duyệt.');
                const btn = document.getElementById('btn-register');
                btn.innerText = 'Đã gửi yêu cầu';
                btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                btn.classList.add('bg-gray-400');
                btn.disabled = true;
                btn.style.cursor = 'not-allowed';
                closePanel();
            }
        })

        .catch(err => {
            console.error(err);
            alert('JS ERROR:\n' + err.message);
        });
});


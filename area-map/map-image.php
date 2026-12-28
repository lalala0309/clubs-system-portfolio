<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sơ đồ Câu lạc bộ</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Be Vietnam Pro', 'sans-serif'],
                    },
                    colors: {
                        surface: '#ffffff',
                        surface2: '#f7f8fa',
                        border: '#e4e7ec',
                        border2: '#d0d5dd',
                        text1: '#101828',
                        text2: '#475467',
                        text3: '#98a2b3',
                        accent: '#2563eb',
                        'accent-light': '#eff6ff',
                        'accent-text': '#1d4ed8',
                    }
                }
            }
        }
    </script>
    <style>
        /* Minimal custom styles that can't be done with Tailwind utilities */
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            overflow: hidden;
        }

        /* Custom scrollbar */
        .sb-body::-webkit-scrollbar {
            width: 3px;
        }

        .sb-body::-webkit-scrollbar-thumb {
            background: #d0d5dd;
            border-radius: 99px;
        }

        /* Select arrow */
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%2398a2b3'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 9px center;
            padding-right: 24px;
            cursor: pointer;
        }

        /* Dot grid background */
        #canvas-wrapper {
            background-image: radial-gradient(#d1d5db 1px, transparent 1px);
            background-size: 22px 22px;
        }

        #canvas-wrapper.edit-mode {
            background-image:
                linear-gradient(#e4e7ec 1px, transparent 1px),
                linear-gradient(90deg, #e4e7ec 1px, transparent 1px);
            background-size: 40px 40px;
        }

        /* Fabric.js canvas controls */
        .canvas-container {
            position: absolute !important;
        }
    </style>
</head>

<body class="bg-[#f0f2f5] text-text1 text-[13px] h-screen flex flex-col">

    <!-- HEADER -->
    <div class="h-[52px] bg-surface border-b border-border flex items-center px-3.5 gap-2.5 flex-shrink-0 z-50">
        <span class="text-[15px] font-bold text-text1 tracking-tight mr-1.5">Sơ đồ CLB</span>

        <!-- Mode Switch -->
        <div class="flex bg-surface2 border border-border rounded-md p-0.5 gap-0.5">
            <button id="viewModeBtn"
                class="mode-btn px-3.5 py-1 rounded text-xs font-medium cursor-pointer border-none bg-surface text-accent-text shadow-sm transition-all duration-150"
                onclick="setMode('view')">Chế độ Xem</button>
            <button id="editModeBtn"
                class="mode-btn px-3.5 py-1 rounded text-xs font-medium cursor-pointer border-none bg-transparent text-text2 transition-all duration-150"
                onclick="setMode('edit')">Chỉnh sửa</button>
        </div>

        <div class="w-px h-6 bg-border mx-1"></div>

        <!-- Edit Toolbar -->
        <div id="editToolbar" class="hidden items-center gap-1.5">
            <button onclick="openAddCourt()"
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-[#bbf7d0] bg-[#f0fdf4] text-[#16a34a] hover:bg-[#dcfce7] transition-all whitespace-nowrap">
                ＋ Thêm sân
            </button>
            <button onclick="openSportManager()"
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-border bg-surface text-text1 hover:border-border2 hover:bg-surface2 transition-all whitespace-nowrap">
                ⚙ Môn thể thao
            </button>
            <div class="w-px h-6 bg-border mx-1"></div>
            <button id="deleteBtn" onclick="deleteSelected()" disabled
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-[#fecaca] bg-[#fef2f2] text-[#dc2626] hover:bg-[#fee2e2] transition-all disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                ✕ Xóa
            </button>
            <button onclick="bringToFront()"
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium border border-border bg-surface hover:bg-surface2">
                ⬆ Lên trên
            </button>

            <button onclick="sendToBack()"
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium border border-border bg-surface hover:bg-surface2">
                ⬇ Xuống dưới
            </button>
            <button onclick="saveLayout()"
                class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-accent bg-accent text-white hover:bg-[#1d4ed8] transition-all whitespace-nowrap">
                Lưu sơ đồ
            </button>
            <span class="text-[11px] text-text3 ml-1">Ctrl+Z hoàn tác</span>
        </div>

        <div class="flex-1"></div>

        <!-- Zoom Controls -->
        <div class="flex items-center gap-0.5 bg-surface2 border border-border rounded-md p-0.5">
            <button onclick="zoomOut()"
                class="w-[26px] h-[26px] border-none bg-transparent rounded text-sm flex items-center justify-center text-text2 hover:bg-surface cursor-pointer">−</button>
            <span id="zoomLabel" class="text-[11px] font-semibold text-text2 min-w-[36px] text-center">100%</span>
            <button onclick="zoomIn()"
                class="w-[26px] h-[26px] border-none bg-transparent rounded text-sm flex items-center justify-center text-text2 hover:bg-surface cursor-pointer">+</button>
            <button onclick="resetZoom()"
                class="w-[26px] h-[26px] border-none bg-transparent rounded text-[10px] font-bold flex items-center justify-center text-text2 hover:bg-surface cursor-pointer">↺</button>
        </div>
    </div>

    <!-- MAIN -->
    <div class="flex flex-1 overflow-hidden">
        <div id="canvas-wrapper" class="flex-1 relative overflow-hidden transition-all duration-200">
            <canvas id="clubCanvas"></canvas>
        </div>

        <!-- SIDEBAR -->
        <div id="sidebar" class="hidden w-64 flex-shrink-0 bg-surface border-l border-border flex-col">
            <div class="px-3 pt-3 pb-2.5 border-b border-border">
                <h3 class="text-[13px] font-semibold mb-2 text-text1">Danh sách sân</h3>
                <select id="filterSel" onchange="renderSidebar()"
                    class="w-full font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md bg-surface text-text1 outline-none focus:border-accent transition-colors">
                    <option value="ALL">Tất cả môn</option>
                </select>
            </div>
            <div class="sb-body flex-1 overflow-y-auto p-2" id="courtList"></div>
        </div>
    </div>

    <!-- TOOLTIP -->
    <div id="tooltip"
        class="fixed pointer-events-none bg-[rgba(16,24,40,0.85)] text-white px-2.5 py-[5px] rounded-[5px] text-[11px] hidden z-[999]">
    </div>

    <!-- NOTIF -->
    <div id="notif"
        class="fixed bottom-[18px] left-1/2 -translate-x-1/2 bg-text1 text-white px-5 py-2 rounded-full text-xs font-medium z-[999] hidden shadow-lg">
    </div>

    <!-- ══ MODAL: Thêm sân ══ -->
    <div id="addCourtOverlay" class="hidden fixed inset-0 bg-[rgba(16,24,40,0.4)] z-[200] items-center justify-center">
        <div
            class="bg-surface rounded-xl border border-border p-[22px] w-[380px] max-h-[90vh] overflow-y-auto shadow-xl">
            <h2 class="text-[15px] font-bold mb-4 text-text1">Thêm sân mới</h2>
            <div class="mb-3">
                <label class="block text-[11px] font-semibold text-text2 mb-1">Tên sân</label>
                <input type="text" id="newCourtName"
                    class="w-full font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md"
                    placeholder="VD: BC-01">
            </div>
            <div class="mb-3">
                <label class="block text-[11px] font-semibold text-text2 mb-1">Loại môn thể thao</label>
                <select id="newCourtType" onchange="onNewCourtTypeChange()"
                    class="w-full font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md bg-surface text-text1 outline-none focus:border-accent transition-colors"></select>
            </div>
            <div class="mb-3" id="qtyRow">
                <label class="block text-[11px] font-semibold text-text2 mb-1" id="qtyLabel">Số người tối đa</label>
                <input type="number" id="newCourtQty" value="2" min="1" max="100"
                    class="w-[90px] font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md bg-surface text-text1 outline-none focus:border-accent transition-colors">
            </div>
            <div class="flex gap-2 mt-4">
                <button onclick="confirmAddCourt()"
                    class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-accent bg-accent text-white hover:bg-[#1d4ed8] transition-all">
                    Thêm sân
                </button>
                <button onclick="closeOverlay('addCourtOverlay')"
                    class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-border bg-surface text-text1 hover:border-border2 hover:bg-surface2 transition-all">
                    Hủy
                </button>
            </div>
        </div>
    </div>

    <!-- ══ MODAL: Quản lý môn ══ -->
    <div id="sportManagerOverlay"
        class="hidden fixed inset-0 bg-[rgba(16,24,40,0.4)] z-[200] items-center justify-center">
        <div
            class="bg-surface rounded-xl border border-border p-[22px] w-[460px] max-h-[90vh] overflow-y-auto shadow-xl">
            <h2 class="text-[15px] font-bold mb-4 text-text1">Quản lý môn thể thao</h2>
            <div id="sportListEl"></div>
            <div class="h-px bg-border my-3.5"></div>
            <div class="text-xs font-bold text-text2 mb-3">Thêm môn mới</div>
            <div class="grid grid-cols-2 gap-2.5">
                <div class="mb-3">
                    <label class="block text-[11px] font-semibold text-text2 mb-1">Tên môn</label>
                    <input type="text" id="ns_name"
                        class="w-full font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md bg-surface text-text1 outline-none focus:border-accent transition-colors"
                        placeholder="Vd: Cầu lông">
                </div>
                <div class="mb-3">
                    <label class="block text-[11px] font-semibold text-text2 mb-1">Mã môn (viết tắt)</label>
                    <input type="text" id="ns_code" maxlength="6"
                        class="w-[100px] font-sans text-xs px-2.5 py-1.5 border border-border2 rounded-md bg-surface text-text1 outline-none focus:border-accent transition-colors"
                        placeholder="VD: CL">
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-[11px] font-semibold text-text2 mb-1">Loại môn</label>
                <div class="flex gap-2.5">
                    <label class="flex items-center gap-1 text-xs text-text1 cursor-pointer">
                        <input type="radio" name="ns_type" value="individual" checked> Cá nhân
                    </label>
                    <label class="flex items-center gap-1 text-xs text-text1 cursor-pointer">
                        <input type="radio" name="ns_type" value="team"> Tập thể
                    </label>
                </div>
            </div>


            <input type="file" id="ns_icon" accept="image/*">
            <div class="flex gap-2 mt-1">
                <button onclick="addSport()"
                    class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-[#bbf7d0] bg-[#f0fdf4] text-[#16a34a] hover:bg-[#dcfce7] transition-all">
                    Thêm môn
                </button>
                <button onclick="closeOverlay('sportManagerOverlay')"
                    class="inline-flex items-center gap-1 px-2.5 py-[5px] rounded-md text-xs font-medium cursor-pointer border border-border bg-surface text-text1 hover:border-border2 hover:bg-surface2 transition-all">
                    Đóng
                </button>
            </div>
        </div>
    </div>

    <script>
        // ═══════════════════════════════════════════════
        //  STATE
        // ═══════════════════════════════════════════════
        let canvas, isEditMode = false, isSpacePressed = false, isDragging = false;
        let history = [], historyStep = -1, isModifying = false;
        let selectedShape = 'rect';

        // ═══════════════════════════════════════════════
        //  INIT CANVAS
        // ═══════════════════════════════════════════════
        window.onload = function () {
            initCanvas();

            loadSportsFromDB().then(() => {
                loadGroundsFromDB();
                renderFilterOptions();
            });
            saveHist();

        };

        function initCanvas() {
            const w = document.getElementById('canvas-wrapper');
            canvas = new fabric.Canvas('clubCanvas', {
                width: w.clientWidth, height: w.clientHeight,
                backgroundColor: 'transparent', preserveObjectStacking: true,
                selectionColor: 'rgba(37,99,235,0.07)', selectionBorderColor: '#2563eb', selectionLineWidth: 1
            });
            fabric.Object.prototype.transparentCorners = false;
            fabric.Object.prototype.cornerColor = '#2563eb';
            fabric.Object.prototype.cornerStyle = 'circle';
            fabric.Object.prototype.cornerSize = 9;

            canvas.on('mouse:wheel', opt => {
                let z = canvas.getZoom() * (0.999 ** opt.e.deltaY);
                z = Math.max(.12, Math.min(6, z));
                canvas.zoomToPoint({ x: opt.e.offsetX, y: opt.e.offsetY }, z);
                opt.e.preventDefault(); opt.e.stopPropagation();
                updateZoomLabel();
            });

            canvas.on('mouse:down', opt => {
                if (!isEditMode || isSpacePressed || !opt.target) {
                    isDragging = true; canvas.selection = false;
                    canvas._lx = opt.e.clientX; canvas._ly = opt.e.clientY;
                    canvas.defaultCursor = 'grabbing';
                }
            });
            canvas.on('mouse:move', opt => {
                if (isDragging) {
                    const vpt = canvas.viewportTransform;
                    vpt[4] += opt.e.clientX - canvas._lx; vpt[5] += opt.e.clientY - canvas._ly;
                    canvas._lx = opt.e.clientX; canvas._ly = opt.e.clientY;
                    canvas.requestRenderAll();
                }
                const tip = document.getElementById('tooltip');
                if (!isEditMode && !isDragging && opt.target && opt.target.courtData) {
                    const d = opt.target.courtData, s = sports[d.type];
                    tip.style.display = 'block';
                    tip.style.left = (opt.e.clientX + 14) + 'px';
                    tip.style.top = (opt.e.clientY + 14) + 'px';
                    tip.innerText = d.id + ' — ' + (s ? s.name : d.type);
                    canvas.defaultCursor = 'pointer';
                } else {
                    tip.style.display = 'none';
                    if (!isDragging) canvas.defaultCursor = 'default';
                }
            });
            canvas.on('mouse:up', () => {
                canvas.setViewportTransform(canvas.viewportTransform);
                isDragging = false; canvas.selection = isEditMode; canvas.defaultCursor = 'default';
            });
            // MỚI:
            canvas.on('mouse:down:before', opt => {
                if (!isEditMode && opt.target && opt.target.courtData && !isDragging) {
                    const d = opt.target.courtData;
                    showNotif('Sân ' + d.id + ' — click để đặt lịch');

                    // Gửi lên parent (manage_booking) nếu đang trong iframe
                    if (window.parent !== window) {
                        window.parent.postMessage({
                            type: 'groundClick',
                            groundID: d.groundID,
                            sportID: d.sportID,   // cần thêm sportID vào courtData
                            sportName: d.sportName, // cần thêm sportName vào courtData
                            groundName: d.id
                        }, window.location.origin);
                    }
                }
            });
            canvas.on('object:modified', (e) => {
                const obj = e.target;
                if (!obj || !obj.courtData) return;

                saveHist();
                renderSidebar();

                // Gửi lên server
                fetch('update_location_ground.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        groundID: obj.courtData.groundID, // hoặc groundID nếu có
                        x: obj.left,
                        y: obj.top,
                        angle: obj.angle || 0,
                        scale_x: obj.scaleX || 1,
                        scale_y: obj.scaleY || 1
                    })
                });
            });


            canvas.on('selection:created', updateDelBtn);
            canvas.on('selection:updated', updateDelBtn);
            canvas.on('selection:cleared', updateDelBtn);
        }

        // ═══════════════════════════════════════════════
        //  CREATE COURT ELEMENTS
        // ═══════════════════════════════════════════════
        function createRunningTrack(code, id, x, y, angle = 0) {
            const sp = sports[code];
            const trackColor = sp.stroke;
            const laneCount = 6;
            const laneW = 10;
            const rx0 = sp.w / 2, ry0 = sp.h / 2;
            const objs = [];

            for (let i = laneCount - 1; i >= 0; i--) {
                const gap = i * laneW;
                const laneBg = new fabric.Ellipse({
                    left: x, top: y,
                    rx: rx0 + gap, ry: ry0 + gap,
                    fill: i % 2 === 0 ? 'rgba(255,255,255,0.18)' : 'rgba(0,0,0,0.05)',
                    stroke: trackColor, strokeWidth: 1.5,
                    originX: 'center', originY: 'center', angle: angle
                });
                objs.push(laneBg);
            }

            const inner = new fabric.Ellipse({
                left: x, top: y,
                rx: rx0, ry: ry0,
                fill: 'rgba(134,239,172,0.35)',
                stroke: trackColor, strokeWidth: 2,
                originX: 'center', originY: 'center', angle: angle
            });
            objs.push(inner);

            for (let i = 1; i < laneCount; i++) {
                const gap = i * laneW;
                const dashLine = new fabric.Line(
                    [x - rx0 * 0.08, y - ry0 - gap, x + rx0 * 0.08, y - ry0 - gap],
                    { stroke: trackColor, strokeWidth: 1, strokeDashArray: [4, 4], opacity: 0.5, originX: 'center', originY: 'center', selectable: false }
                );
                objs.push(dashLine);
                const dashLine2 = new fabric.Line(
                    [x - rx0 * 0.08, y + ry0 + gap, x + rx0 * 0.08, y + ry0 + gap],
                    { stroke: trackColor, strokeWidth: 1, strokeDashArray: [4, 4], opacity: 0.5, originX: 'center', originY: 'center', selectable: false }
                );
                objs.push(dashLine2);
            }

            const outerRing = new fabric.Ellipse({
                left: x, top: y,
                rx: rx0 + (laneCount - 1) * laneW, ry: ry0 + (laneCount - 1) * laneW,
                fill: 'transparent', stroke: trackColor, strokeWidth: 3,
                originX: 'center', originY: 'center', angle: angle
            });
            objs.push(outerRing);

            const lbl = new fabric.Text(id, {
                left: x, top: y, originX: 'center', originY: 'center',
                fontSize: 14, fontFamily: 'Be Vietnam Pro, sans-serif', fontWeight: '700',
                fill: trackColor, angle: angle
            });
            objs.push(lbl);

            const s = sports[code];
            const grp = new fabric.Group(objs, {
                left: x, top: y, angle: angle,
                originX: 'center', originY: 'center',

                courtData: {
                    type: code,
                    id: id,
                    capacity: capacity || 2,
                    mode: s ? s.type : 'individual'
                },
                selectable: isEditMode, hasControls: isEditMode, lockScalingFlip: true
            });
            canvas.add(grp);
            return grp;
        }

        function createCourt(code, id, x, y, capacity, angle = 0, scaleX = 1, scaleY = 1, groundID = null, zIndex = 0) {
            const sp = sports[code];
            if (!sp) return;

            fabric.Image.fromURL(sp.img, function (img) {
                const MAX_SIZE = 60;
                const scale = Math.min(MAX_SIZE / img.width, MAX_SIZE / img.height);

                img.set({
                    left: 0,
                    top: 0,
                    originX: 'center',
                    originY: 'center',
                    scaleX: scale,
                    scaleY: scale,
                    angle: 0
                });

                const lbl = new fabric.Text(id, {
                    left: 0,
                    top: 0,
                    originX: 'center',
                    originY: 'center',
                    fontSize: 12,
                    fontWeight: '600'
                });

                const group = new fabric.Group([img, lbl], {
                    left: x,
                    top: y,
                    angle: angle,
                    scaleX: scaleX,
                    scaleY: scaleY,
                    originX: 'center',
                    originY: 'center',

                    flipX: false,
                    flipY: false,


                    courtData: {
                        groundID: groundID,
                        type: code,
                        id: id,
                        capacity: capacity,
                        mode: sp.type,
                        zIndex: zIndex,
                        sportID: sp.sportID,     // cần lưu khi load sports
                        sportName: sp.name
                    },
                    selectable: isEditMode,
                    hasControls: isEditMode
                });

                canvas.add(group);
                canvas.moveTo(group, zIndex);
                canvas.renderAll();
            });
        }



        // ═══════════════════════════════════════════════
        //  MODE SWITCH
        // ═══════════════════════════════════════════════
        function setMode(m) {
            isEditMode = (m === 'edit');

            const viewBtn = document.getElementById('viewModeBtn');
            const editBtn = document.getElementById('editModeBtn');
            const toolbar = document.getElementById('editToolbar');
            const sidebar = document.getElementById('sidebar');
            const wrapper = document.getElementById('canvas-wrapper');

            // View button active state
            if (!isEditMode) {
                viewBtn.classList.add('bg-surface', 'text-accent-text', 'shadow-sm');
                viewBtn.classList.remove('bg-transparent', 'text-text2');
                editBtn.classList.add('bg-transparent', 'text-text2');
                editBtn.classList.remove('bg-surface', 'text-accent-text', 'shadow-sm');
            } else {
                editBtn.classList.add('bg-surface', 'text-accent-text', 'shadow-sm');
                editBtn.classList.remove('bg-transparent', 'text-text2');
                viewBtn.classList.add('bg-transparent', 'text-text2');
                viewBtn.classList.remove('bg-surface', 'text-accent-text', 'shadow-sm');
            }

            toolbar.classList.toggle('hidden', !isEditMode);
            toolbar.classList.toggle('flex', isEditMode);
            sidebar.classList.toggle('hidden', !isEditMode);
            sidebar.classList.toggle('flex', isEditMode);
            wrapper.classList.toggle('edit-mode', isEditMode);

            canvas.getObjects().forEach(o => { o.selectable = isEditMode; o.hasControls = isEditMode; });
            if (!isEditMode) canvas.discardActiveObject();
            canvas.renderAll();
            if (isEditMode) {

                renderSidebar();
                renderFilterOptions();
            }
        }

        // ═══════════════════════════════════════════════
        //  SIDEBAR
        // ═══════════════════════════════════════════════
        function renderFilterOptions() {
            const sel = document.getElementById('filterSel');
            const cur = sel.value;
            sel.innerHTML = '<option value="ALL">Tất cả môn</option>';
            Object.values(sports).forEach(s => {
                const o = document.createElement('option');
                o.value = s.code; o.textContent = s.name;
                sel.appendChild(o);
            });
            sel.value = cur;
        }

        function renderSidebar() {
            const filter = document.getElementById('filterSel').value;
            const list = document.getElementById('courtList');
            list.innerHTML = '';
            const objs = canvas.getObjects().filter(o => o.courtData && (filter === 'ALL' || o.courtData.type === filter));
            if (!objs.length) {
                list.innerHTML = '<div class="text-center py-7 text-xs text-text3">Không có sân nào</div>';
                return;
            }
            objs.forEach(obj => {
                const d = obj.courtData, s = sports[d.type];
                const el = document.createElement('div');
                el.className = 'flex items-center gap-2 px-2.5 py-2 rounded-md cursor-pointer border border-transparent mb-[3px] transition-all hover:bg-surface2 hover:border-border';
                const isCircle = s && s.shape === 'circle';
                const dotShape = isCircle ? 'rounded-full' : 'rounded-[2px]';
                const dotColor = s ? s.stroke : '#888';
                const typeLabel = s && s.type === 'individual' ? 'Cá nhân' : 'Tập thể';

                const extra =
                    d.mode === 'individual'
                        ? `Tối đa: ${d.capacity}`
                        : `Tối thiểu: ${d.capacity}`;
                const tagClass = s && s.type === 'individual'
                    ? 'bg-[#fef3c7] text-[#92400e]'
                    : 'bg-[#dbeafe] text-[#1e40af]';
                el.innerHTML = `
                    <div class="w-2.5 h-2.5 flex-shrink-0 ${dotShape}" style="background:${dotColor}"></div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-semibold text-text1">${d.id}</div>
                        <div class="text-[10px] text-text3 mt-px">
                            ${s ? s.name : d.type} · 
                            <span class="inline-block px-1.5 py-px rounded-full text-[10px] font-semibold ${tagClass}">
                                ${typeLabel}
                            </span>
                            · ${extra}
                        </div>                   
                    </div>`;
                el.onclick = () => {
                    canvas.setActiveObject(obj);
                    canvas.zoomToPoint({ x: obj.left, y: obj.top }, 1.8);
                    canvas.renderAll();
                };
                list.appendChild(el);
            });
        }

        // ═══════════════════════════════════════════════
        //  ADD COURT MODAL
        // ═══════════════════════════════════════════════
        function openAddCourt() {
            const sel = document.getElementById('newCourtType');
            sel.innerHTML = '';
            Object.values(sports).forEach(s => {
                const o = document.createElement('option'); o.value = s.code;
                o.textContent = s.name + ' (' + s.code + ')'; sel.appendChild(o);
            });
            onNewCourtTypeChange();
            const overlay = document.getElementById('addCourtOverlay');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        }

        function onNewCourtTypeChange() {
            const code = document.getElementById('newCourtType').value;
            const s = sports[code];
            if (!s) return;

            document.getElementById('qtyLabel').textContent =
                s.type === 'individual'
                    ? 'Sức chứa tối đa'
                    : 'Số người tối thiểu';
        }
        function confirmAddCourt() {
            const code = document.getElementById('newCourtType').value;
            const name = document.getElementById('newCourtName').value.trim();
            const capacity = parseInt(document.getElementById('newCourtQty').value);

            if (!name) return alert('Vui lòng nhập tên sân');
            if (!capacity || capacity <= 0) return alert('Số lượng không hợp lệ');

            const exists = canvas.getObjects().some(o => o.courtData && o.courtData.id === name);
            if (exists) return alert('Tên sân đã tồn tại');

            const center = canvas.getVpCenter();

            fetch('add_ground.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: name,
                    type: code,
                    capacity: capacity,
                    x: center.x,
                    y: center.y
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        createCourt(
                            code,
                            name,
                            center.x,
                            center.y,
                            capacity,
                            0,
                            1,
                            1,
                            data.groundID,
                            data.z_index
                        );

                        saveHist();
                        renderSidebar();
                        closeOverlay('addCourtOverlay');

                        showNotif('Đã thêm sân ' + name);
                    } else {
                        alert('Lỗi lưu DB');
                    }
                });
        }

        function loadGroundsFromDB() {
            fetch('get_ground.php')
                .then(res => res.json())
                .then(data => {
                    canvas.clear();

                    data.forEach(g => {
                        createCourt(
                            g.sport_code,
                            g.name,
                            parseFloat(g.pos_x),
                            parseFloat(g.pos_y),
                            g.capacity || 2,
                            parseFloat(g.angle || 0),
                            parseFloat(g.scale_x || 1),
                            parseFloat(g.scale_y || 1),
                            g.groundID,
                            g.z_index
                        );
                    });

                    canvas.renderAll();
                });
        }
        // ═══════════════════════════════════════════════
        //  SPORT MANAGER
        // ═══════════════════════════════════════════════
        function openSportManager() {
            renderSportList();
            const overlay = document.getElementById('sportManagerOverlay');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        }

        function renderSportList() {
            const el = document.getElementById('sportListEl');
            el.innerHTML = '';
            Object.values(sports).forEach(s => {
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2 py-2 border-b border-border';
                const borderR = s.shape === 'circle' ? '50%' : '3px';
                row.innerHTML = `
                    <div class="w-9 h-[22px] flex-shrink-0 rounded-[3px]" style="background:${s.fill};border:2px solid ${s.stroke};border-radius:${borderR}"></div>
                    <div class="flex-1">
                        <div class="text-xs font-semibold">${s.name} <span class="text-text3 font-normal text-[10px]">${s.code}</span></div>
                        <div class="text-[10px] text-text3">${s.type === 'individual' ? 'Cá nhân' : 'Tập thể'} &middot; ${s.w}×${s.h}px &middot; ${s.shape === 'circle' ? 'Tròn' : 'Vuông'}</div>
                    </div>
                    <button onclick="deleteSport('${s.code}')" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium cursor-pointer border border-[#fecaca] bg-[#fef2f2] text-[#dc2626] hover:bg-[#fee2e2] transition-all">Xóa</button>`;
                el.appendChild(row);
            });
        }

        function selectShape(sh) {
            selectedShape = sh;
            const rectBtn = document.getElementById('shapeRect');
            const circleBtn = document.getElementById('shapeCircle');
            if (sh === 'rect') {
                rectBtn.classList.add('border-accent', 'bg-[#eff6ff]');
                rectBtn.classList.remove('border-border2', 'bg-surface2');
                circleBtn.classList.add('border-border2', 'bg-surface2');
                circleBtn.classList.remove('border-accent', 'bg-[#eff6ff]');
            } else {
                circleBtn.classList.add('border-accent', 'bg-[#eff6ff]');
                circleBtn.classList.remove('border-border2', 'bg-surface2');
                rectBtn.classList.add('border-border2', 'bg-surface2');
                rectBtn.classList.remove('border-accent', 'bg-[#eff6ff]');
            }
        }

        function addSport() {
            const formData = new FormData();
            formData.append('name', document.getElementById('ns_name').value);
            formData.append('code', document.getElementById('ns_code').value);
            formData.append('type', document.querySelector('input[name="ns_type"]:checked').value);
            formData.append('icon', document.getElementById('ns_icon').files[0]);

            fetch('add_sport.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Thêm thành công');

                        loadSportsFromDB().then(() => {
                            renderSportList();        // update danh sách trong modal
                            renderFilterOptions();    // update dropdown filter
                        });

                    } else alert(data.message);
                });
        }

        function loadSportsFromDB() {
            return fetch('get_sports.php')
                .then(res => res.json())
                .then(data => {
                    sports = {};
                    data.forEach(s => {
                        sports[s.code] = {
                            name: s.sport_name,
                            code: s.code,
                            img: '../' + s.image_url,
                            type: s.type,
                            sportID: s.sportID
                        };
                    });
                });
        }

        function deleteSport(code) {
            if (canvas.getObjects().some(o => o.courtData && o.courtData.type === code)) {
                alert('Môn này đang có sân trên sơ đồ, hãy xóa sân trước'); return;
            }
            const sportID = sports[code] ? sports[code].sportID : null;
            if (!sportID) {
                alert('Không tìm thấy ID môn thể thao này.');
                return;
            }
            if (!confirm(`Bạn có chắc chắn muốn xóa môn này?`)) return;

            const formData = new FormData();
            formData.append('sportID', sportID);

            fetch('../manager_sport/delete_sport.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    delete sports[code]; 
                    renderSportList(); 
                    renderFilterOptions();
                } else {
                    alert("Lỗi: " + data.message);
                }
            })
            .catch(err => {
                console.error("Lỗi Fetch:", err);
                alert('Lỗi kết nối máy chủ');
            });
        }

        // ═══════════════════════════════════════════════
        //  DELETE / HISTORY / SAVE
        // ═══════════════════════════════════════════════
        function updateDelBtn() {
            const btn = document.getElementById('deleteBtn');
            btn.disabled = canvas.getActiveObjects().length === 0;
        }

        function deleteSelected() {
            const activeObjects = canvas.getActiveObjects(); 
            if (!activeObjects || activeObjects.length === 0) return;

            const groundIDs = activeObjects.map(obj => obj.courtData.groundID);

            if (!confirm(`Bạn có chắc chắn muốn xóa ${groundIDs.length} sân đã chọn không?`)) return;

            fetch('handle_delete_ground.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ groundIDs: groundIDs }) 
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    activeObjects.forEach(obj => canvas.remove(obj));
                    canvas.discardActiveObject();
                    canvas.renderAll();
                    if (typeof renderSidebar === "function") renderSidebar();
                    showNotif('Đã xóa sân thành công!');
                } else {
                    alert("Lỗi từ server: " + data.message);
                }
            })
            .catch(err => {
                console.error("Lỗi Fetch:", err);
                alert('Lỗi kết nối máy chủ hoặc lỗi cú pháp trong file PHP');
            });
        }

        function saveHist() {
            if (isModifying) return;
            const j = JSON.stringify(canvas.toJSON(['courtData']));
            if (historyStep >= 0 && j === history[historyStep]) return;
            if (historyStep < history.length - 1) history = history.slice(0, historyStep + 1);
            history.push(j); historyStep++;
            if (history.length > 50) { history.shift(); historyStep--; }
        }

        function undoCanvas() {
            if (historyStep <= 0) return; isModifying = true; historyStep--;
            canvas.loadFromJSON(history[historyStep], () => { canvas.renderAll(); renderSidebar(); isModifying = false; });
        }
        function redoCanvas() {
            if (historyStep >= history.length - 1) return; isModifying = true; historyStep++;
            canvas.loadFromJSON(history[historyStep], () => { canvas.renderAll(); renderSidebar(); isModifying = false; });
        }

        function saveLayout() {
            showNotif('Đã lưu sơ đồ thành công!');

        }

        // ═══════════════════════════════════════════════
        //  UTILS
        // ═══════════════════════════════════════════════
        function closeOverlay(id) {
            const el = document.getElementById(id);
            el.classList.add('hidden');
            el.classList.remove('flex');
        }

        function showNotif(msg) {
            const n = document.getElementById('notif');
            n.textContent = msg; n.classList.remove('hidden');
            clearTimeout(n._t);
            n._t = setTimeout(() => n.classList.add('hidden'), 2600);
        }

        function zoomIn() { canvas.setZoom(Math.min(6, canvas.getZoom() * 1.2)); updateZoomLabel(); }
        function zoomOut() { canvas.setZoom(Math.max(.12, canvas.getZoom() / 1.2)); updateZoomLabel(); }
        function resetZoom() {
            canvas.setZoom(1); canvas.viewportTransform = [1, 0, 0, 1, 0, 0];
            canvas.renderAll(); updateZoomLabel();
        }
        function updateZoomLabel() { document.getElementById('zoomLabel').textContent = Math.round(canvas.getZoom() * 100) + '%'; }

        window.addEventListener('keydown', e => {
            if (e.code === 'Space') { isSpacePressed = true; if (isEditMode) canvas.defaultCursor = 'grab'; }
            if (e.ctrlKey && e.key === 'z') { e.preventDefault(); undoCanvas(); }
            if (e.ctrlKey && e.key === 'y') { e.preventDefault(); redoCanvas(); }
            if (isEditMode && (e.key === 'Delete' || e.key === 'Backspace')) {
                const a = canvas.getActiveObject();
                if (a && !a.isEditing) deleteSelected();
            }
        });
        window.addEventListener('keyup', e => {
            if (e.code === 'Space') { isSpacePressed = false; canvas.defaultCursor = 'default'; }
        });
        window.onresize = () => {
            const w = document.getElementById('canvas-wrapper');
            if (canvas) {
                canvas.setDimensions({ width: w.clientWidth, height: w.clientHeight });

                if (isEditMode) {
                }
            }
        };

        function saveZIndex() {
            const objs = canvas.getObjects();

            objs.forEach((obj, index) => {
                if (!obj.courtData) return;

                fetch('update_zindex.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        groundID: obj.courtData.groundID,
                        z_index: index
                    })
                });
            });
        }

        function bringToFront() {
            const obj = canvas.getActiveObject();
            if (!obj) return;
            canvas.bringToFront(obj);
            saveZIndex();
        }

        function sendToBack() {
            const obj = canvas.getActiveObject();
            if (!obj) return;
            canvas.sendToBack(obj);
            saveZIndex();
        }
    </script>
</body>

</html>
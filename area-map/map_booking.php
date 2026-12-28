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
    <link rel="stylesheet" href="../assets/css/member/booking_ground.css">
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
        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            overflow: hidden;
        }

        .sb-body::-webkit-scrollbar {
            width: 3px;
        }

        .sb-body::-webkit-scrollbar-thumb {
            background: #d0d5dd;
            border-radius: 99px;
        }

        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%2398a2b3'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 9px center;
            padding-right: 24px;
            cursor: pointer;
        }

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

        .canvas-container {
            position: absolute !important;
        }

        /* Tooltip Style Cải tiến */
        #tooltip {
            position: fixed;
            pointer-events: none;
            background: rgba(16, 24, 40, 0.95);
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            z-index: 9999;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            line-height: 1.4;
            backdrop-filter: blur(4px);
        }
    </style>
</head>

<body class="bg-[#f0f2f5] text-text1 text-[13px] h-screen flex flex-col">

    <div class="flex flex-1 overflow-hidden">
        <div id="canvas-wrapper" class="flex-1 relative overflow-hidden transition-all duration-200">
            <canvas id="clubCanvas"></canvas>
        </div>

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

    <div id="tooltip" class="hidden"></div>

    <div id="notif"
        class="fixed bottom-[18px] left-1/2 -translate-x-1/2 bg-text1 text-white px-5 py-2 rounded-full text-xs font-medium z-[999] hidden shadow-lg">
    </div>

    <script>
        let canvas, isEditMode = false, isSpacePressed = false, isDragging = false;
        let history = [], historyStep = -1, isModifying = false;
        let sports = {};

        window.onload = function () {
            initCanvas();
            loadSportsFromDB().then(() => {
                loadGroundsFromDB();
            });
            saveHist();
        };

        function initCanvas() {
            const w = document.getElementById('canvas-wrapper');
            canvas = new fabric.Canvas('clubCanvas', {
                width: w.clientWidth,
                height: w.clientHeight,
                backgroundColor: 'transparent',
                preserveObjectStacking: true,
                selectionColor: 'rgba(37,99,235,0.07)',
                selectionBorderColor: '#2563eb',
                selectionLineWidth: 1
            });

            fabric.Object.prototype.transparentCorners = false;
            fabric.Object.prototype.cornerColor = '#2563eb';
            fabric.Object.prototype.cornerStyle = 'circle';
            fabric.Object.prototype.cornerSize = 9;

            // 1. Giới hạn Zoom
            canvas.on('mouse:wheel', opt => {
                let z = canvas.getZoom() * (0.999 ** opt.e.deltaY);
                z = Math.max(.5, Math.min(3, z)); // Giới hạn zoom từ 50% đến 300%
                canvas.zoomToPoint({ x: opt.e.offsetX, y: opt.e.offsetY }, z);
                opt.e.preventDefault();
                opt.e.stopPropagation();
            });

            canvas.on('mouse:down', opt => {
                if (!isEditMode || isSpacePressed || !opt.target) {
                    isDragging = true;
                    canvas.selection = false;
                    canvas._lx = opt.e.clientX;
                    canvas._ly = opt.e.clientY;
                    canvas.defaultCursor = 'grabbing';
                }
            });

            // 2. Hiệu ứng Hover: Sáng lên và đổi con trỏ bàn tay
            canvas.on('mouse:over', function (e) {
                if (e.target && e.target.courtData) {
                    canvas.defaultCursor = 'pointer';
                    // Hiệu ứng làm sáng (glow)
                    e.target.set({
                        shadow: new fabric.Shadow({
                            color: 'rgba(37, 99, 235, 0.6)',
                            blur: 15,
                            offsetX: 0,
                            offsetY: 0
                        })
                    });
                    canvas.requestRenderAll();
                }
            });

            canvas.on('mouse:out', function (e) {
                if (e.target && e.target.courtData) {
                    canvas.defaultCursor = 'default';
                    e.target.set({ shadow: null });
                    canvas.requestRenderAll();
                }
            });

            canvas.on('mouse:move', opt => {
                // Giới hạn kéo màn hình (panning limit)
                if (isDragging) {
                    const vpt = canvas.viewportTransform;
                    vpt[4] += opt.e.clientX - canvas._lx;
                    vpt[5] += opt.e.clientY - canvas._ly;

                    // Giới hạn không cho kéo quá xa (ví dụ vùng 2000px)
                    const limit = 2000;
                    if (vpt[4] > limit) vpt[4] = limit;
                    if (vpt[4] < -limit) vpt[4] = -limit;
                    if (vpt[5] > limit) vpt[5] = limit;
                    if (vpt[5] < -limit) vpt[5] = -limit;

                    canvas._lx = opt.e.clientX;
                    canvas._ly = opt.e.clientY;
                    canvas.requestRenderAll();
                }

                // 3. Hiển thị thông tin Tooltip
                const tip = document.getElementById('tooltip');
                if (!isEditMode && !isDragging && opt.target && opt.target.courtData) {
                    const d = opt.target.courtData;
                    const s = sports[d.type];

                    tip.style.display = 'block';
                    tip.style.left = (opt.e.clientX + 18) + 'px';
                    tip.style.top = (opt.e.clientY + 18) + 'px';

                    tip.innerHTML = `
                        <div class="font-bold text-blue-400">Sân: ${d.id}</div>
                        <div class="text-gray-300">Môn: ${s ? s.name : d.type}</div>
                    `;
                } else {
                    tip.style.display = 'none';
                }
            });

            canvas.on('mouse:up', () => {
                canvas.setViewportTransform(canvas.viewportTransform);
                isDragging = false;
                canvas.selection = isEditMode;
                canvas.defaultCursor = 'default';
            });

            canvas.on('mouse:down:before', opt => {
                if (!isEditMode && opt.target && opt.target.courtData && !isDragging) {
                    const d = opt.target.courtData;
                    showNotif('Sân ' + d.id + ' — click để đặt lịch');
                    if (window.parent !== window) {
                        window.parent.postMessage({
                            type: 'groundClick',
                            groundID: d.groundID,
                            sportID: d.sportID,
                            sportName: d.sportName,
                            groundName: d.id
                        }, window.location.origin);
                    }
                }
            });

            canvas.on('object:modified', (e) => {
                const obj = e.target;
                if (!obj || !obj.courtData) return;
                saveHist();
                fetch('update_location_ground.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        groundID: obj.courtData.groundID,
                        x: obj.left,
                        y: obj.top,
                        angle: obj.angle || 0,
                        scale_x: obj.scaleX || 1,
                        scale_y: obj.scaleY || 1
                    })
                });
            });
        }

        function createCourt(code, id, x, y, capacity, angle = 0, scaleX = 1, scaleY = 1, groundID = null, zIndex = 0) {
            const sp = sports[code];
            if (!sp) return;

            fabric.Image.fromURL(sp.img, function (img) {
                const MAX_SIZE = 60;
                const scale = Math.min(MAX_SIZE / img.width, MAX_SIZE / img.height);

                img.set({
                    originX: 'center', originY: 'center',
                    scaleX: scale, scaleY: scale
                });

                const lbl = new fabric.Text(id, {
                    originX: 'center', originY: 'center',
                    fontSize: 12, fontWeight: '600', top: 0
                });

                const group = new fabric.Group([img, lbl], {
                    left: x, top: y,
                    angle: angle, scaleX: scaleX, scaleY: scaleY,
                    originX: 'center', originY: 'center',
                    courtData: {
                        groundID: groundID,
                        type: code, id: id,
                        capacity: capacity,
                        sportID: sp.sportID,
                        sportName: sp.name
                    },
                    selectable: isEditMode,
                    hasControls: isEditMode,
                    hoverCursor: 'pointer'
                });

                canvas.add(group);
                canvas.moveTo(group, zIndex);
                canvas.renderAll();
            });
        }

        function loadGroundsFromDB() {
            fetch('get_ground.php')
                .then(res => res.json())
                .then(data => {
                    canvas.clear();
                    data.forEach(g => {
                        createCourt(
                            g.sport_code, g.name,
                            parseFloat(g.pos_x), parseFloat(g.pos_y),
                            g.capacity || 2, parseFloat(g.angle || 0),
                            parseFloat(g.scale_x || 1), parseFloat(g.scale_y || 1),
                            g.groundID, g.z_index
                        );
                    });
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
                            sportID: s.sportID
                        };
                    });
                });
        }

        function saveHist() {
            if (isModifying) return;
            const j = JSON.stringify(canvas.toJSON(['courtData']));
            if (historyStep >= 0 && j === history[historyStep]) return;
            if (historyStep < history.length - 1) history = history.slice(0, historyStep + 1);
            history.push(j); historyStep++;
        }

        function showNotif(msg) {
            const n = document.getElementById('notif');
            n.textContent = msg; n.classList.remove('hidden');
            clearTimeout(n._t);
            n._t = setTimeout(() => n.classList.add('hidden'), 2600);
        }

        window.addEventListener('keydown', e => {
            if (e.code === 'Space') { isSpacePressed = true; if (isEditMode) canvas.defaultCursor = 'grab'; }
        });
        window.addEventListener('keyup', e => {
            if (e.code === 'Space') { isSpacePressed = false; canvas.defaultCursor = 'default'; }
        });

        window.onresize = () => {
            const w = document.getElementById('canvas-wrapper');
            if (canvas) {
                canvas.setDimensions({ width: w.clientWidth, height: w.clientHeight });
            }
        };


    </script>
</body>

</html>
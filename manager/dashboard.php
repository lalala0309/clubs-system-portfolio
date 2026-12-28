<?php

// Giao diện quản lý câu lạc bộ, môn thể thao và thành viên.

session_start();

require_once '../manager/get_all_clubs.php';
require_once '../manager_sport/get_pending_request.php';
require_once '../includes/auth_manager.php';

$clubs = require '../manager_sport/get_all_clubs_manager.php';
$sports = require '../manager_sport/get_all_sports.php';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý câu lạc bộ</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/sidebar_member.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.css">

    <style>
        body:not(.panel-open) .main-flex {
            gap: 0 !important;
        }

        body {
            font-family: 'Inter', sans-serif;
        }

        .sidebar-item-active {
            background-color: #3f51b5;
            color: white;
            border-radius: 12px;
        }

        .club-card.hidden-club {
            display: none;
        }

        .active-menu {
            background: linear-gradient(135deg, #4F46E5 0%, #2A53A2 100%);
            color: white !important;
            border-radius: 24px;
        }

        .push-panel {
            flex-shrink: 0;
            width: 0;
            overflow: hidden;
            transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
        }

        .push-panel.open {
            width: 380px;
            border-left: 1px solid #e2e8f0;
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.06);
            margin-left: 8px;
        }

        .push-panel-inner {
            width: 380px;
            height: 100%;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        @media (max-width: 1024px) {
            .push-panel.open {
                position: fixed;
                right: 0;
                top: 0;
                width: 100% !important;
                height: 100vh;
                z-index: 60;
                border-radius: 20px 0 0 20px;
            }

            .push-panel-inner {
                width: 100%;
            }
        }

        body.panel-open .col-action {
            display: none;
        }

        body.panel-open .col-join,
        body.panel-open .col-status,
        body.panel-open .col-renew-action {
            display: none;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }

        @media (max-width: 768px) {

            #add-club-btn,
            #add-sport-btn {
                padding: 6px 10px !important;
                font-size: 11px !important;
                gap: 4px !important;
                white-space: nowrap;
                box-shadow: none !important;
            }

            #back-btn {
                padding: 6px 10px !important;
                font-size: 11px !important;
                white-space: nowrap;
            }

            .desktop-member-table {
                display: none !important;
            }

            .mobile-member-list {
                display: block !important;
            }

            .desktop-search {
                display: none !important;
            }

            .mobile-search {
                display: block !important;
            }

            .club-card:not(.hidden-club) .club-header.is-open {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .club-card:not(.hidden-club) .club-header.is-open>div:last-child {
                width: 100%;
                justify-content: flex-end;
                border-top: 1px solid #f1f5f9;
                padding-top: 8px;
            }
        }

        .mobile-member-list {
            display: none;
        }

        .mobile-search {
            display: none;
        }

        .m-member-card {
            background: white;
            border-radius: 14px;
            border: 1px solid #e8ecf0;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            transition: box-shadow 0.15s;
        }

        .m-member-card:active {
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        .m-member-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #EEF2FF;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6366f1;
            font-size: 17px;
            flex-shrink: 0;
        }

        .m-member-info {
            flex: 1;
            min-width: 0;
        }

        .m-member-name {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .m-member-sub {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .m-member-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .m-member-badge.active {
            background: #EFF6FF;
            color: #2563EB;
        }

        .m-member-badge.expired {
            background: #FEF2F2;
            color: #DC2626;
        }

        #member-detail-modal .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }

        #member-detail-modal .detail-row:last-child {
            border-bottom: none;
        }

        #member-detail-modal .detail-label {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .04em;
            flex-shrink: 0;
        }

        #member-detail-modal .detail-value {
            color: #1e293b;
            font-weight: 500;
            text-align: right;
            max-width: 62%;
            word-break: break-word;
        }

        .renew-check-col {
            display: none;
        }

        .renew-mode-active .renew-check-col {
            display: table-cell;
        }

        .renew-mode-active .col-action {
            display: none !important;
        }

        .col-renew-action {
            display: none;
        }

        .renew-mode-active .col-renew-action {
            display: table-cell;
        }

        .renew-mode-active .m-member-card .renew-card-check {
            display: flex !important;
        }

        .renew-mode-active .m-member-card .m-chevron {
            display: none !important;
        }

        .renew-mode-active .m-member-card {
            cursor: default;
        }

        .renew-card-check {
            display: none;
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 2px solid #3b82f6;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            cursor: pointer;
            transition: background .15s;
        }

        .renew-card-check.checked {
            background: #3b82f6;
            border-color: #3b82f6;
        }

        .renew-card-check.checked::after {
            content: '';
            width: 10px;
            height: 6px;
            border-left: 2px solid white;
            border-bottom: 2px solid white;
            transform: rotate(-45deg) translateY(-1px);
        }

        .member-list-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .renew-toolbar-desktop {
            display: none;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap;
            margin-left: auto;
        }

        .renew-mode-active .renew-toolbar-desktop {
            display: flex;
        }

        .renew-entry-btn {
            margin-left: auto;
        }

        .renew-mode-active .renew-entry-btn {
            display: none !important;
        }

        .renew-mode-active .renew-entry-btn-mobile {
            display: none !important;
        }

        .renew-menu-toggle-btn {
            display: none !important;
        }

        .renew-mode-active .renew-menu-toggle-btn {
            display: flex !important;
        }

        @media (max-width: 768px) {
            .member-list-header {
                display: none;
            }

            .renew-mode-active .renew-toolbar-desktop {
                display: none !important;
            }
        }

        @media (min-width: 769px) {
            .renew-toolbar-mobile {
                display: none !important;
            }

            .renew-mode-active .renew-toolbar-mobile {
                display: none !important;
            }

            .mobile-renew-header {
                display: none;
            }
        }

        #history-overlay {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #F8FAFF;
            border-radius: inherit;
            z-index: 20;
            flex-direction: column;
            overflow: hidden;
        }

        #history-overlay.active {
            display: flex;
        }

        .history-log-pay {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #bfdbfe;
        }

        .history-log-renew {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .history-log-pay .log-action-badge {
            background: #2563eb;
            color: white;
        }

        .history-log-renew .log-action-badge {
            background: #f1f5f9;
            color: #475569;
        }

        .log-time-chip {
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: .05em;
            text-transform: uppercase;
            padding: 2px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            white-space: nowrap;
        }

        #history-load-more {
            transition: opacity .2s;
        }

        @media (max-width: 768px) {
            .log-desktop-view {
                display: none !important;
            }

            .log-mobile-view {
                display: flex !important;
            }

            .history-log-item-mobile {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 12px;
                border-radius: 14px;
                border: 1px solid #e8ecf0;
                background: white;
                cursor: pointer;
                transition: box-shadow .15s, background .15s;
                -webkit-tap-highlight-color: transparent;
                margin-bottom: 6px;
            }

            .history-log-item-mobile.is-pay {
                background: linear-gradient(135deg, #f0f7ff 0%, #e8f2fe 100%);
                border-color: #c7dffe;
            }

            .history-log-item-mobile:active {
                box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
            }

            .log-icon-sm {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .log-icon-sm.pay {
                background: #2563eb;
            }

            .log-icon-sm.renew {
                background: #f1f5f9;
            }

            .log-mobile-body {
                flex: 1;
                min-width: 0;
                overflow: hidden;
            }

            .log-mobile-top {
                display: flex;
                align-items: center;
                gap: 5px;
                margin-bottom: 2px;
                overflow: hidden;
            }

            .log-mobile-badge {
                font-size: 9px;
                font-weight: 800;
                padding: 1px 6px;
                border-radius: 20px;
                white-space: nowrap;
                flex-shrink: 0;
                letter-spacing: .02em;
            }

            .log-mobile-badge.pay {
                background: #dbeafe;
                color: #1d4ed8;
            }

            .log-mobile-badge.renew {
                background: #f1f5f9;
                color: #475569;
            }

            .log-mobile-member {
                font-size: 12px;
                font-weight: 700;
                color: #1e293b;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                flex: 1;
                min-width: 0;
            }

            .log-mobile-sub {
                font-size: 11px;
                color: #94a3b8;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .log-mobile-right {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 2px;
                flex-shrink: 0;
                white-space: nowrap;
                padding-left: 6px;
            }

            .log-mobile-amount {
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
            }

            .log-mobile-amount.pay {
                color: #2563eb;
            }

            .log-mobile-amount.renew {
                color: #475569;
            }

            .log-mobile-time {
                font-size: 10px;
                color: #94a3b8;
                white-space: nowrap;
            }

            .history-log-desktop-wrapper {
                display: none !important;
            }
        }

        @media (min-width: 769px) {
            .log-desktop-view {
                display: block !important;
            }

            .log-mobile-view {
                display: none !important;
            }

            .history-log-item-mobile {
                display: none !important;
            }

            .history-log-desktop-wrapper {
                display: block !important;
            }
        }

        #log-detail-sheet {
            transform: translateY(100%);
            transition: transform .32s cubic-bezier(.32, .72, 0, 1);
        }

        #log-detail-sheet.open {
            transform: translateY(0);
        }

        #log-detail-backdrop {
            opacity: 0;
            transition: opacity .25s ease;
            pointer-events: none;
        }

        #log-detail-backdrop.visible {
            opacity: 1;
            pointer-events: auto;
        }

        @media (max-width: 768px) {
            .lds-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
                padding: 11px 0;
                border-bottom: 1px solid #f1f5f9;
            }

            .lds-row:last-child {
                border-bottom: none;
            }

            .lds-label {
                font-size: 11px;
                font-weight: 600;
                color: #94a3b8;
                letter-spacing: .04em;
                flex-shrink: 0;
                white-space: nowrap;
            }

            .lds-value {
                font-size: 12px;
                font-weight: 600;
                color: #1e293b;
                text-align: right;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 60%;
            }
        }

        /* ══════════════════════════════════════
           MEMBER HISTORY MODAL
        ══════════════════════════════════════ */
        #member-history-modal {
            display: none;
        }

        #member-history-modal.open {
            display: flex;
        }

        .mh-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            backdrop-filter: blur(3px);
            z-index: 75;
        }

        .mh-box {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 76;
            width: min(660px, calc(100vw - 32px));
            max-height: 82vh;
            background: white;
            border-radius: 28px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, .18);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .mh-header {
            padding: 18px 22px 14px;
            border-bottom: 1px solid #e8ecf4;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
            background: #f8faff;
        }

        .mh-avatar {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: #EEF2FF;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6366f1;
            font-size: 20px;
            flex-shrink: 0;
        }

        .mh-meta {
            flex: 1;
            min-width: 0;
        }

        .mh-name {
            font-size: 15px;
            font-weight: 800;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .mh-sub {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 2px;
        }

        .mh-close {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #f1f5f9;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: background .15s;
            flex-shrink: 0;
        }

        .mh-close:hover {
            background: #fee2e2;
            color: #ef4444;
        }

        .mh-summary {
            display: flex;
            gap: 8px;
            padding: 10px 22px;
            border-bottom: 1px solid #f1f5f9;
            flex-shrink: 0;
            flex-wrap: wrap;
        }

        .mh-stat {
            flex: 1;
            min-width: 80px;
            background: #f8faff;
            border-radius: 12px;
            padding: 8px 12px;
            text-align: center;
        }

        .mh-stat-val {
            font-size: 17px;
            font-weight: 800;
            color: #3b82f6;
        }

        .mh-stat-lbl {
            font-size: 10px;
            color: #94a3b8;
            font-weight: 600;
            letter-spacing: .03em;
            margin-top: 1px;
        }

        .mh-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px 14px 14px;
        }

        .mh-list::-webkit-scrollbar {
            width: 5px;
        }

        .mh-list::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 8px;
        }

        .mh-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 14px;
            border: 1px solid #e8ecf4;
            margin-bottom: 6px;
            background: white;
            transition: box-shadow .12s;
        }

        .mh-item.is-pay {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-color: #bfdbfe;
        }

        .mh-item:hover {
            box-shadow: 0 2px 10px rgba(0, 0, 0, .07);
        }

        .mh-icon {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mh-icon.pay {
            background: #2563eb;
        }

        .mh-icon.renew {
            background: #f1f5f9;
        }

        .mh-body {
            flex: 1;
            min-width: 0;
        }

        .mh-top {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
            flex-wrap: wrap;
        }

        .mh-badge {
            font-size: 9px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .mh-badge.pay {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .mh-badge.renew {
            background: #f1f5f9;
            color: #475569;
        }

        .mh-amount {
            font-size: 13px;
            font-weight: 700;
        }

        .mh-amount.pay {
            color: #1d4ed8;
        }

        .mh-amount.renew {
            color: #475569;
        }

        .mh-rows {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .mh-row {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            color: #64748b;
        }

        .mh-row i {
            font-size: 10px;
            color: #94a3b8;
        }

        .mh-empty {
            text-align: center;
            padding: 48px 0;
            color: #94a3b8;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .mh-box {
                position: fixed;
                top: auto;
                left: 0;
                right: 0;
                bottom: 0;
                transform: none;
                width: 100%;
                max-height: 88vh;
                border-radius: 28px 28px 0 0;
                max-width: 100%;
                transition: transform .32s cubic-bezier(.32, .72, 0, 1);
            }

            .mh-box.slide-down {
                transform: translateY(100%);
            }

            .mh-handle {
                display: flex;
                justify-content: center;
                padding: 10px 0 4px;
                flex-shrink: 0;
            }

            .mh-handle-bar {
                width: 38px;
                height: 5px;
                background: #e2e8f0;
                border-radius: 10px;
            }
        }

        @media (min-width: 769px) {
            .mh-box.slide-down {
                transform: translate(-50%, -50%);
                opacity: 0;
            }

            .mh-handle {
                display: none;
            }
        }

        /* Nút lịch sử trong desktop table */
        .btn-member-history {
            background: #f1f5f9;
            color: #475569;
            padding: 3px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: background .15s, color .15s;
            white-space: nowrap;
        }

        .btn-member-history:hover {
            background: #6366f1;
            color: white;
            border-color: #6366f1;
        }

        /* Nút lịch sử trong mobile member-detail modal */
        #md-history-btn {
            flex: 1;
            background: #f0f4ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            padding: 12px;
            border-radius: 16px;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: background .15s;
        }

        #md-history-btn:hover {
            background: #4f46e5;
            color: white;
            border-color: #4f46e5;
        }
    </style>
</head>

<body class="bg-[#F8FAFF] min-h-screen p-1 md:p-2">
    <div class="flex h-[calc(100vh-1rem)] md:h-[calc(100vh-2rem)] overflow-x-hidden overflow-y-hidden">
        <?php include '../includes/sidebar_manager.php'; ?>

        <!-- MAIN -->
        <main class="flex-1 flex flex-col overflow-hidden min-w-0 ml-3">
            <div class="flex items-center gap-3 mb-2">
                <button onclick="toggleSidebar()"
                    class="lg:hidden p-2 bg-white rounded-xl shadow-sm border border-slate-100 text-indigo-600">
                    <i class="bi bi-list text-2xl"></i>
                </button>
                <div class="flex-1"><?php include '../includes/header.php'; ?></div>
            </div>

            <div class="flex-1 overflow-y-auto bg-white/40 backdrop-blur-sm rounded-[30px] md:rounded-[45px] p-2 md:p-6 border border-white relative"
                id="main-content-wrapper">

                <!-- HISTORY OVERLAY (lịch sử toàn CLB) -->
                <div id="history-overlay">
                    <div
                        class="flex items-center gap-3 px-4 md:px-6 py-4 border-b border-slate-200 bg-white/80 backdrop-blur-sm flex-shrink-0">
                        <button onclick="closeHistoryOverlay()"
                            class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition flex-shrink-0">
                            <i class="bi bi-arrow-left text-base"></i>
                        </button>
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-800 text-sm md:text-base leading-tight">Lịch sử đóng phí
                                    thành viên</h3>
                                <p id="history-club-label" class="text-xs text-slate-400 truncate"></p>
                            </div>
                        </div>
                        <div class="flex flex-col items-start gap-1 flex-shrink-0 text-xs text-slate-500">
                            <span class="flex flex-row items-center gap-1.5 whitespace-nowrap">
                                <span
                                    class="w-3 h-3 rounded-sm bg-blue-200 border border-blue-300 inline-block flex-shrink-0"></span>
                                <span class="text-[10px] md:text-xs">Đóng phí</span>
                            </span>
                            <span class="flex flex-row items-center gap-1.5 whitespace-nowrap">
                                <span
                                    class="w-3 h-3 rounded-sm bg-white border border-slate-300 inline-block flex-shrink-0"></span>
                                <span class="text-[10px] md:text-xs">Gia hạn</span>
                            </span>
                        </div>
                    </div>

                    <div id="history-log-container"
                        class="flex-1 overflow-y-auto p-3 md:px-3 md:py-1 space-y-0 custom-scrollbar"
                        onscroll="onHistoryScroll(this)">
                        <div id="history-empty" class="hidden text-center text-slate-400 text-sm py-16">
                            <i class="bi bi-inbox text-3xl block mb-3 text-slate-300"></i>
                            Chưa có lịch sử nào
                        </div>
                        <div id="history-loading-initial" class="text-center text-slate-400 text-sm py-16">
                            <i class="bi bi-arrow-repeat animate-spin text-2xl block mb-2 text-indigo-400"></i>
                            Đang tải...
                        </div>
                    </div>

                    <div id="history-load-more" class="hidden flex-shrink-0 py-4 text-center">
                        <button onclick="loadMoreHistory()" id="history-load-btn"
                            class="px-5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50 transition shadow-sm">
                            <i class="bi bi-arrow-down-circle mr-1"></i> Tải thêm lịch sử
                        </button>
                        <div id="history-load-spinner" class="hidden text-xs text-slate-400 py-2">
                            <i class="bi bi-arrow-repeat animate-spin mr-1"></i> Đang tải...
                        </div>
                        <p id="history-end-msg" class="hidden text-xs text-slate-300 py-2">Đã hiển thị tất cả</p>
                    </div>
                </div>
                <!-- END HISTORY OVERLAY -->

                <div id="main-content">
                    <div class="mb-2 md:mb-3">
                        <div class="flex items-center justify-between">
                            <h2 id="page-title" class="text-xs md:text-2xl font-black text-slate-800 uppercase">
                                <span class="md:hidden">Danh sách CLB</span>
                                <span class="hidden md:inline">Danh sách câu lạc bộ</span>
                            </h2>
                            <div class="flex items-center gap-2 md:gap-3">
                                <button id="back-btn" onclick="showAllClubs()"
                                    class="hidden items-center gap-2 text-indigo-600 font-bold hover:bg-indigo-50 px-4 py-2 rounded-xl transition whitespace-nowrap">
                                    <i class="bi bi-arrow-left"></i> Quay lại
                                </button>
                                <button id="add-club-btn" onclick="toggleAddClubForm()"
                                    class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-indigo-700 transition flex items-center gap-2 shadow-lg shadow-indigo-100 whitespace-nowrap">
                                    <i class="fa fa-plus"></i> Thêm câu lạc bộ
                                </button>
                                <button id="add-sport-btn" onclick="toggleSportPanel()"
                                    class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-indigo-700 flex items-center gap-2 whitespace-nowrap">
                                    <i class="fa fa-plus"></i> Môn thể thao
                                </button>
                            </div>
                        </div>
                        <div class="h-[2px] w-full bg-slate-200 mt-3 md:mt-4 relative">
                            <div class="absolute left-0 top-0 h-full w-12 md:w-20 bg-indigo-500"></div>
                        </div>
                    </div>

                    <div id="club-container" class="space-y-3">
                        <?php
                        $clubs = getClubs($conn);
                        foreach ($clubs as $club):
                            $clubID = $club['clubID'];
                            $members = getClubMembers($conn, $clubID);
                            $memberCount = count($members);
                            $pendingRequests = getPendingRequests($conn, $clubID);
                            $pendingCount = count($pendingRequests);
                            ?>
                            <div class="club-card bg-white rounded-2xl overflow-hidden shadow-sm" id="club-<?= $clubID ?>">

                                <!-- HEADER -->
                                <div class="club-header p-3 flex items-center justify-between cursor-pointer hover:bg-slate-50 transition"
                                    onclick="openClub('club-<?= $clubID ?>')">
                                    <div class="flex items-center gap-2 md:gap-3">
                                        <div
                                            class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center flex-shrink-0">
                                            <i class="bi bi-people-fill text-2xl text-slate-700"></i>
                                        </div>
                                        <div>
                                            <h3
                                                class="text-sm md:text-lg font-bold text-slate-800 flex items-center gap-2 flex-wrap">
                                                <span
                                                    class="club-name-text"><?= htmlspecialchars($club['club_name']) ?></span>
                                            </h3>
                                            <p class="hidden md:block text-xs text-slate-500">
                                                <span class="member-count"><?= $memberCount ?></span> thành viên
                                                • <span class="header-pending-count"><?= $pendingCount ?></span> yêu cầu mới
                                                <span class="text-slate-300">|</span>
                                                <span class="club-fee-text text-indigo-500 font-semibold text-xs">
                                                    <?php if (($club['monthly_fee'] ?? 0) > 0): ?>
                                                        <?= number_format($club['monthly_fee'], 0, ',', '.') ?> đ/tháng
                                                    <?php else: ?>
                                                        <span class="text-green-500 text-xs font-semibold">Miễn phí</span>
                                                    <?php endif; ?>
                                                </span>
                                            </p>
                                            <p class="md:hidden text-xs text-slate-500 whitespace-nowrap overflow-hidden"
                                                style="text-overflow:ellipsis;max-width:160px">
                                                <span class="member-count"><?= $memberCount ?></span> TV
                                                • <span class="header-pending-count"><?= $pendingCount ?></span> yc
                                                <span class="club-fee-text text-indigo-500 font-semibold">
                                                    <?php if (($club['monthly_fee'] ?? 0) > 0): ?>
                                                        | <?= number_format($club['monthly_fee'], 0, ',', '.') ?>đ
                                                    <?php else: ?>
                                                        | <span class="text-green-500 font-semibold">Miễn phí</span>
                                                    <?php endif; ?>
                                                </span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        <button
                                            onclick="event.stopPropagation(); toggleApprovals('approvals-<?= $clubID ?>');"
                                            class="approval-btn hidden items-center gap-1.5 bg-orange-50 text-orange-600 px-3 py-1.5 rounded-full border border-orange-100 hover:bg-orange-600 hover:text-white transition group text-xs font-semibold whitespace-nowrap">
                                            <i class="fa fa-user-clock"></i>
                                            <span class="hidden md:inline">Phê duyệt</span>
                                            <span
                                                class="pending-badge bg-orange-600 text-white text-[10px] w-5 h-5 inline-flex items-center justify-center rounded-full border-2 border-white group-hover:bg-white group-hover:text-orange-600">
                                                <?= $pendingCount ?>
                                            </span>
                                        </button>
                                        <button
                                            onclick="event.stopPropagation(); openEditModal(<?= $clubID ?>, '<?= htmlspecialchars(addslashes($club['club_name'])) ?>', <?= intval($club['monthly_fee'] ?? 0) ?>)"
                                            class="edit-club-btn w-9 h-9 flex items-center justify-center rounded-full text-indigo-400 hover:text-white hover:bg-indigo-500 transition"
                                            title="Chỉnh sửa">
                                            <i class="fa fa-pen text-sm"></i>
                                        </button>
                                        <button onclick="event.stopPropagation(); deleteClub(<?= $clubID ?>)"
                                            class="w-9 h-9 flex items-center justify-center rounded-full text-red-400 hover:text-white hover:bg-red-500 transition"
                                            title="Xoá">
                                            <i class="fa fa-trash text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- DETAILS -->
                                <div class="club-details hidden border-t">

                                    <!-- Phê duyệt -->
                                    <div id="approvals-<?= $clubID ?>" class="hidden p-3 md:p-6 pb-0 md:pb-0 space-y-3">
                                        <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                                            <h4 class="text-orange-700 font-bold text-xs">
                                                Yêu cầu chờ (<span class="pending-count"><?= $pendingCount ?></span>)
                                            </h4>
                                            <div class="flex gap-2 flex-wrap">
                                                <button onclick="selectAll(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-gray-400 text-white rounded-xl text-xs whitespace-nowrap hover:bg-gray-500 transition">Chọn
                                                    tất cả</button>
                                                <button onclick="approveSelected(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-blue-600 text-white rounded-xl text-xs whitespace-nowrap hover:bg-blue-700 transition">Duyệt
                                                    đã chọn</button>
                                                <button onclick="deleteSelected(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-red-600 text-white rounded-xl text-xs whitespace-nowrap hover:bg-red-700 transition">Xoá
                                                    đã chọn</button>
                                            </div>
                                        </div>
                                        <?php if (empty($pendingRequests)): ?>
                                            <div class="text-slate-400 text-xs">Không có yêu cầu nào</div>
                                        <?php else: ?>
                                            <?php foreach ($pendingRequests as $req): ?>
                                                <div
                                                    class="pending-item bg-white py-3 px-3 md:px-4 rounded-2xl border border-slate-100 flex flex-wrap md:flex-nowrap justify-between items-center hover:shadow-md transition-all gap-2">
                                                    <div class="flex items-center gap-3">
                                                        <input type="checkbox"
                                                            class="approve-check w-4 h-4 rounded border-blue-300 text-blue-600"
                                                            value="<?= $req['userID'] ?>" data-club="<?= $clubID ?>">
                                                        <div class="flex items-center gap-2">
                                                            <div
                                                                class="w-9 h-9 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 flex-shrink-0">
                                                                <i class="bi bi-person-plus-fill text-sm"></i>
                                                            </div>
                                                            <div>
                                                                <p class="font-bold text-slate-800 leading-tight text-sm">
                                                                    <?= htmlspecialchars($req['full_name']) ?>
                                                                </p>
                                                                <div class="flex flex-wrap items-center gap-1 text-xs">
                                                                    <span class="text-blue-500 truncate max-w-[160px]"><i
                                                                            class="bi bi-envelope"></i>
                                                                        <?= htmlspecialchars($req['email']) ?></span>
                                                                    <span class="text-slate-400">·
                                                                        <?= $req['request_date'] ? date('d/m/Y', strtotime($req['request_date'])) : '—' ?></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 w-full md:w-auto mt-1 md:mt-0">
                                                        <button onclick="approveMember(<?= $clubID ?>, <?= $req['userID'] ?>, this)"
                                                            class="flex-1 md:flex-none px-4 py-1.5 bg-blue-500 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">
                                                            <i class="bi bi-check-lg mr-1"></i>Duyệt
                                                        </button>
                                                        <button
                                                            onclick="deleteMemberRequest(<?= $clubID ?>, <?= $req['userID'] ?>, this)"
                                                            class="flex-1 md:flex-none px-4 py-1.5 bg-red-500 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition">
                                                            <i class="bi bi-x-lg mr-1"></i>Từ chối
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Danh sách thành viên -->
                                    <div class="p-3 md:p-6 bg-slate-50/50">

                                        <!-- DESKTOP header -->
                                        <div class="member-list-header hidden md:flex mb-3">
                                            <h4 class="text-slate-700 font-bold text-xs uppercase whitespace-nowrap">Danh
                                                sách thành viên</h4>
                                            <div class="renew-entry-btn flex items-center gap-2">
                                                <button id="renew-mode-btn-<?= $clubID ?>"
                                                    onclick="toggleRenewMode(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-blue-500 text-white rounded-xl text-xs font-bold hover:bg-blue-600 transition flex items-center gap-1.5 whitespace-nowrap">
                                                    <i class="bi bi-arrow-repeat"></i> Gia hạn phí
                                                </button>
                                                <button onclick="openHistoryOverlay(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-200 transition flex items-center gap-1.5 whitespace-nowrap">
                                                    <i class="bi bi-clock-history"></i> Lịch sử
                                                </button>
                                            </div>
                                            <div class="renew-toolbar-desktop">
                                                <button onclick="selectAllRenew(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-slate-400 text-white rounded-xl text-xs font-bold hover:bg-slate-500 transition whitespace-nowrap">Chọn
                                                    tất cả</button>
                                                <button onclick="renewSelected(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-blue-500 text-white rounded-xl text-xs font-bold hover:bg-blue-600 transition whitespace-nowrap">Gia
                                                    hạn đã chọn</button>
                                                <button onclick="removeSelectedRenew(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-red-500 text-white rounded-xl text-xs font-bold hover:bg-red-600 transition whitespace-nowrap">Xoá
                                                    đã chọn</button>
                                                <button onclick="toggleRenewMode(<?= $clubID ?>)"
                                                    class="px-3 py-1.5 bg-slate-200 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-300 transition whitespace-nowrap">
                                                    <i class="bi bi-x-lg"></i> Huỷ
                                                </button>
                                            </div>
                                        </div>

                                        <!-- MOBILE header -->
                                        <div class="mobile-renew-header flex md:hidden items-center justify-between mb-3">
                                            <h4 class="text-slate-700 font-bold text-xs uppercase">Danh sách thành viên</h4>
                                            <div class="flex items-center gap-2">
                                                <button id="renew-mode-btn-mobile-<?= $clubID ?>"
                                                    onclick="toggleRenewMode(<?= $clubID ?>)"
                                                    class="renew-entry-btn-mobile px-3 py-1.5 bg-blue-500 text-white rounded-xl text-xs font-bold hover:bg-blue-600 transition flex items-center gap-1.5 whitespace-nowrap">
                                                    <i class="bi bi-arrow-repeat"></i> Gia hạn phí
                                                </button>
                                                <button onclick="openHistoryOverlay(<?= $clubID ?>)"
                                                    class="renew-entry-btn-mobile w-8 h-8 bg-slate-100 text-slate-600 rounded-xl text-sm font-bold hover:bg-slate-200 transition flex items-center justify-center flex-shrink-0">
                                                    <i class="bi bi-clock-history"></i>
                                                </button>
                                                <button onclick="toggleRenewMenuMobile(<?= $clubID ?>)"
                                                    class="renew-menu-toggle-btn hidden w-8 h-8 bg-blue-500 text-white rounded-xl text-sm font-bold hover:bg-blue-600 transition items-center justify-center flex-shrink-0">
                                                    <i class="bi bi-list"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Search desktop -->
                                        <div class="mb-4 desktop-search">
                                            <input type="text" placeholder="Tìm theo tên, email, mã sinh viên..."
                                                class="member-search w-full border rounded-xl px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                                        </div>
                                        <!-- Search mobile -->
                                        <div class="mb-3 mobile-search">
                                            <div class="relative">
                                                <i
                                                    class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                                <input type="text" placeholder="Tìm tên, mã SV..."
                                                    class="member-search w-full border rounded-xl pl-8 pr-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none text-xs bg-white">
                                            </div>
                                        </div>

                                        <!-- DESKTOP table -->
                                        <div class="desktop-member-table bg-white rounded-xl border overflow-x-auto">
                                            <table class="w-full text-[12px]">
                                                <thead>
                                                    <tr class="bg-slate-50 border-b text-slate-600">
                                                        <th class="p-3 text-center renew-check-col" style="width:36px;">
                                                        </th>
                                                        <th class="p-3 text-left">Họ tên</th>
                                                        <th class="p-3 text-left">Email</th>
                                                        <th class="p-3 text-left">Mã SV</th>
                                                        <th class="p-3 text-center col-join">Ngày tham gia</th>
                                                        <th class="p-3 text-center">Ngày đóng phí</th>
                                                        <th class="p-3 text-center">Ngày hết hạn</th>
                                                        <th class="p-3 text-center col-status">Trạng thái</th>
                                                        <th class="p-3 text-center col-action">Thao tác</th>
                                                        <th class="p-3 text-center col-renew-action">Gia hạn</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($members)): ?>
                                                        <tr>
                                                            <td colspan="10" class="p-4 text-center text-slate-400">Chưa có
                                                                thành viên</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($members as $m): ?>
                                                            <tr class="border-b hover:bg-slate-50 transition whitespace-nowrap cursor-pointer"
                                                                onclick="openMemberHistoryFromRow(<?= $clubID ?>, <?= $m['userID'] ?>, this)"
                                                                data-name="<?= htmlspecialchars($m['full_name']) ?>"
                                                                data-email="<?= htmlspecialchars($m['email']) ?>"
                                                                data-code="<?= htmlspecialchars($m['student_code'] ?? '') ?>"
                                                                data-join="<?= $m['join_date'] ? date('d/m/Y', strtotime($m['join_date'])) : '—' ?>"
                                                                data-fee-paid="<?= $m['fee_paid_date'] ? date('d/m/Y', strtotime($m['fee_paid_date'])) : 'Chưa đóng' ?>"
                                                                data-expire="<?= $m['fee_expire_date'] ? date('d/m/Y', strtotime($m['fee_expire_date'])) : '—' ?>"
                                                                data-status="<?= ($m['fee_expire_date'] && strtotime($m['fee_expire_date']) >= time()) ? 'Hoạt động' : 'Hết hạn' ?>"
                                                                data-userid="<?= $m['userID'] ?>" data-clubid="<?= $clubID ?>">
                                                                <td class="p-3 text-center renew-check-col">
                                                                    <input type="checkbox"
                                                                        class="renew-check w-4 h-4 accent-blue-500 cursor-pointer"
                                                                        value="<?= $m['userID'] ?>"
                                                                        data-name="<?= htmlspecialchars($m['full_name']) ?>"
                                                                        data-club="<?= $clubID ?>">
                                                                </td>
                                                                <td class="p-3 font-medium"><?= htmlspecialchars($m['full_name']) ?>
                                                                </td>
                                                                <td class="p-3 text-slate-600"><?= htmlspecialchars($m['email']) ?>
                                                                </td>
                                                                <td class="p-3 text-slate-600">
                                                                    <?= htmlspecialchars($m['student_code'] ?? '—') ?>
                                                                </td>
                                                                <td class="p-3 text-center col-join">
                                                                    <?= date('d/m/Y', strtotime($m['join_date'])) ?>
                                                                </td>
                                                                <td class="p-3 text-center">
                                                                    <?= $m['fee_paid_date'] ? date('d/m/Y', strtotime($m['fee_paid_date'])) : '<span class="text-slate-400">Chưa đóng</span>' ?>
                                                                </td>
                                                                <td
                                                                    class="p-3 text-center font-semibold <?= ($m['fee_expire_date'] && strtotime($m['fee_expire_date']) >= time()) ? 'text-blue-600' : 'text-red-500' ?>">
                                                                    <?= $m['fee_expire_date'] ? date('d/m/Y', strtotime($m['fee_expire_date'])) : '—' ?>
                                                                </td>
                                                                <td class="p-3 text-center col-status">
                                                                    <?php if ($m['fee_expire_date'] && strtotime($m['fee_expire_date']) >= time()): ?>
                                                                        <span
                                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600"><span
                                                                                class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Hoạt
                                                                            động</span>
                                                                    <?php else: ?>
                                                                        <span
                                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-red-500"><span
                                                                                class="w-1.5 h-1.5 rounded-full bg-red-400 inline-block"></span>Hết
                                                                            hạn</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="p-3 text-center col-action">
                                                                    <div class="flex justify-center gap-2">
                                                                        <button
                                                                            onclick="event.stopPropagation(); payFee(<?= $clubID ?>, <?= $m['userID'] ?>, this)"
                                                                            class="bg-indigo-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-indigo-700 transition whitespace-nowrap">Đóng
                                                                            phí</button>
                                                                        <button
                                                                            onclick="event.stopPropagation(); removeMember(<?= $clubID ?>, <?= $m['userID'] ?>, this)"
                                                                            class="bg-red-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-red-700 transition">Xoá</button>
                                                                    </div>
                                                                </td>
                                                                <td class="p-3 text-center col-renew-action">
                                                                    <button
                                                                        onclick="event.stopPropagation(); quickRenewMember(<?= $clubID ?>, <?= $m['userID'] ?>, '<?= htmlspecialchars(addslashes($m['full_name'])) ?>')"
                                                                        class="bg-blue-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-blue-700 transition whitespace-nowrap">Gia
                                                                        hạn</button>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- MOBILE card list -->
                                        <div class="mobile-member-list space-y-2">
                                            <?php if (empty($members)): ?>
                                                <div class="text-center text-slate-400 text-sm py-6">Chưa có thành viên</div>
                                            <?php else: ?>
                                                <?php foreach ($members as $m):
                                                    $isActive = $m['fee_expire_date'] && strtotime($m['fee_expire_date']) >= time();
                                                    ?>
                                                    <div class="m-member-card" data-name="<?= htmlspecialchars($m['full_name']) ?>"
                                                        data-email="<?= htmlspecialchars($m['email']) ?>"
                                                        data-code="<?= htmlspecialchars($m['student_code'] ?? '') ?>"
                                                        data-join="<?= $m['join_date'] ? date('d/m/Y', strtotime($m['join_date'])) : '—' ?>"
                                                        data-fee-paid="<?= $m['fee_paid_date'] ? date('d/m/Y', strtotime($m['fee_paid_date'])) : 'Chưa đóng' ?>"
                                                        data-expire="<?= $m['fee_expire_date'] ? date('d/m/Y', strtotime($m['fee_expire_date'])) : '—' ?>"
                                                        data-status="<?= $isActive ? 'Hoạt động' : 'Hết hạn' ?>"
                                                        data-userid="<?= $m['userID'] ?>" data-clubid="<?= $clubID ?>"
                                                        onclick="handleMemberCardClick(this)">
                                                        <div class="renew-card-check"
                                                            onclick="event.stopPropagation(); toggleRenewCardCheck(this)"></div>
                                                        <div class="m-member-avatar"><i class="bi bi-person-fill"></i></div>
                                                        <div class="m-member-info">
                                                            <div class="m-member-name"><?= htmlspecialchars($m['full_name']) ?>
                                                            </div>
                                                            <div class="m-member-sub">
                                                                <?= $m['student_code'] ? htmlspecialchars($m['student_code']) : htmlspecialchars($m['email']) ?>
                                                            </div>
                                                        </div>
                                                        <span
                                                            class="m-member-badge <?= $isActive ? 'active' : 'expired' ?>"><?= $isActive ? 'Hoạt động' : 'Hết hạn' ?></span>
                                                        <i
                                                            class="fa fa-chevron-right text-slate-300 text-xs flex-shrink-0 m-chevron"></i>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>

        <!-- PANEL THÊM CLB -->
        <div id="add-club-panel" class="push-panel rounded-l-[30px]">
            <div class="push-panel-inner">
                <div class="p-5 border-b flex justify-between items-center bg-indigo-50 flex-shrink-0">
                    <h3 class="font-bold text-indigo-900 uppercase tracking-wider text-sm">Thêm câu lạc bộ mới</h3>
                    <button onclick="toggleAddClubForm()" class="text-slate-400 hover:text-red-500 transition"><i
                            class="fa fa-times text-lg"></i></button>
                </div>
                <form id="add-club-form" class="p-6 space-y-5 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Tên câu lạc bộ</label>
                        <input type="text" name="club_name" required
                            class="w-full border rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Môn thể thao</label>
                        <select name="sport_id" required
                            class="w-full border rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                            <option value="">-- Chọn môn thể thao --</option>
                            <?php foreach ($sports as $sport): ?>
                                <option value="<?= $sport['sportID'] ?>"><?= htmlspecialchars($sport['sport_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Phí thành viên
                            (đồng/tháng)</label>
                        <div class="relative">
                            <input type="number" name="monthly_fee" min="0" step="1000" placeholder="Ví dụ: 50000"
                                class="w-full border rounded-xl px-4 py-3 pr-16 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                            <span
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-semibold">đồng</span>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">Để trống hoặc nhập 0 nếu miễn phí</p>
                    </div>
                    <button type="submit"
                        class="w-full bg-indigo-600 text-white font-bold py-3 rounded-xl hover:bg-indigo-700 transition">Lưu
                        câu lạc bộ</button>
                    <button type="button" onclick="toggleAddClubForm()"
                        class="text-xs text-slate-400 w-full text-center hover:text-slate-600 transition">Huỷ</button>
                </form>
            </div>
        </div>

        <!-- PANEL QUẢN LÝ MÔN THỂ THAO -->
        <div id="sport-panel" class="push-panel rounded-l-[30px]">
            <div class="push-panel-inner">
                <div class="p-5 border-b flex justify-between items-center bg-indigo-50 flex-shrink-0">
                    <h3 class="font-bold text-indigo-900 uppercase text-sm">Quản lý môn thể thao</h3>
                    <button onclick="toggleSportPanel()" class="text-slate-400 hover:text-red-500 transition"><i
                            class="fa fa-times text-lg"></i></button>
                </div>
                <div class="p-5 flex gap-2 flex-shrink-0">
                    <input id="sport-name"
                        class="flex-1 border rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500"
                        placeholder="Tên môn thể thao">
                    <button onclick="addSport()"
                        class="bg-indigo-600 text-white px-4 rounded-xl text-sm font-bold hover:bg-indigo-700 transition">Thêm</button>
                </div>
                <div id="sport-list" class="px-5 space-y-2 overflow-y-auto flex-1 pb-4">
                    <?php foreach ($sports as $sport): ?>
                        <div id="sport-item-<?= $sport['sportID'] ?>"
                            class="flex justify-between items-center bg-slate-50 p-3 rounded-xl border">
                            <span id="sport-name-<?= $sport['sportID'] ?>"
                                class="text-sm"><?= htmlspecialchars($sport['sport_name']) ?></span>
                            <div class="flex gap-3">
                                <button
                                    onclick="editSport(<?= $sport['sportID'] ?>, '<?= htmlspecialchars(addslashes($sport['sport_name'])) ?>')"
                                    class="text-indigo-500 hover:text-indigo-700 transition"><i
                                        class="fa fa-pen"></i></button>
                                <button onclick="deleteSport(<?= $sport['sportID'] ?>)"
                                    class="text-red-500 hover:text-red-700 transition"><i class="fa fa-trash"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- PANEL ĐÓNG PHÍ -->
        <div id="pay-fee-panel" class="push-panel rounded-l-[30px]">
            <div class="push-panel-inner p-6 space-y-4">
                <h3 class="font-bold text-slate-700 uppercase text-xs flex-shrink-0">Đóng phí thành viên</h3>
                <div class="bg-slate-50 rounded-xl p-3 flex items-center gap-3 flex-shrink-0">
                    <div
                        class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center text-indigo-500 shrink-0">
                        <i class="bi bi-person-fill text-lg"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p id="pay-club-name" class="text-[10px] text-indigo-400 font-semibold truncate"></p>
                        <p id="pay-member-name" class="font-bold text-slate-800 text-sm truncate"></p>
                        <p id="pay-member-email" class="text-[11px] text-slate-400 truncate"></p>
                    </div>
                </div>
                <div id="pay-step-1" class="space-y-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 block mb-1">Số tháng đóng</label>
                        <div class="flex items-center gap-2">
                            <button onclick="changeMonths(-1)"
                                class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-slate-600 transition flex items-center justify-center select-none text-lg">−</button>
                            <input type="number" id="pay-months" value="1" min="1" max="12"
                                class="flex-1 p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500 text-center font-bold text-slate-800 text-sm outline-none"
                                oninput="calcPreview()">
                            <button onclick="changeMonths(1)"
                                class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-slate-600 transition flex items-center justify-center select-none text-lg">+</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">

                        <!-- Chiết khấu -->
                        <div>
                            <label class="text-xs font-semibold text-slate-500 block mb-1">Chiết khấu</label>
                            <div class="relative">
                                <input type="number" id="pay-discount" value="0" min="0" max="100" placeholder="0"
                                    class="w-full p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500 pr-8 text-sm outline-none"
                                    oninput="calcPreview()">
                                <span
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">%</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1">Nhập 0 nếu không có chiết khấu</p>
                        </div>

                        <!-- Tặng thêm -->
                        <div>
                            <label class="text-xs font-semibold text-slate-500 block mb-1">Tặng thêm</label>
                            <input type="number" id="pay-bonus-months" value="0" min="0" max="12"
                                class="w-full p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500 text-sm outline-none"
                                oninput="calcPreview()">
                            <p class="text-[10px] text-slate-400 mt-1">Nhập 0 nếu không có</p>
                        </div>

                    </div>
                    <div id="pay-preview" class="hidden bg-slate-50 rounded-xl p-3 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-500">
                            <span>Tổng phí (<span id="preview-months-label"></span> tháng)</span>
                            <span id="preview-base" class="font-bold text-slate-700"></span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Giảm giá</span>
                            <span id="preview-discount" class="font-bold text-green-600"></span>
                        </div>
                        <div class="border-t border-slate-200 pt-2 flex justify-between font-bold">
                            <span class="text-slate-700">Tổng</span>
                            <span id="preview-total" class="text-blue-600"></span>
                        </div>
                    </div>
                    <button onclick="goToConfirm()"
                        class="w-full py-2 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-700 transition">Xem
                        xác nhận</button>
                    <button onclick="closePayPanel()"
                        class="text-xs text-slate-400 w-full text-center hover:text-slate-600 transition">Huỷ</button>
                </div>

                <!-- ═══ STEP 2: XÁC NHẬN ═══ -->
                <div id="pay-step-2" class="space-y-4" style="display:none">
                    <div class="bg-blue-600 rounded-xl p-4 text-center">
                        <p class="text-blue-200 text-[10px] font-bold uppercase mb-1">Tổng thanh toán</p>
                        <p id="confirm-total" class="text-white text-2xl font-black"></p>

                    </div>
                    <div class="bg-slate-50 rounded-xl divide-y divide-slate-200 text-xs overflow-hidden">
                        <div class="flex justify-between px-4 py-2.5">
                            <span class="text-slate-400">Số tháng đóng</span>
                            <span id="confirm-months" class="font-bold text-slate-700"></span>
                        </div>
                        <div class="flex justify-between px-4 py-2.5">
                            <span class="text-slate-400">Phí gốc / tháng</span>
                            <span id="confirm-base" class="font-bold text-slate-700"></span>
                        </div>
                        <div class="flex justify-between px-4 py-2.5">
                            <span class="text-slate-400">Voucher</span>
                            <span id="confirm-discount" class="font-bold text-green-600"></span>
                        </div>
                        <!-- ▼ DÒNG MỚI: tháng tặng thêm -->
                        <div class="flex justify-between px-4 py-2.5">
                            <span class="text-slate-400">Tháng tặng thêm</span>
                            <span id="confirm-bonus" class="font-bold text-green-600"></span>
                        </div>
                        <div class="flex justify-between px-4 py-2.5">
                            <span class="text-slate-400">Tiết kiệm</span>
                            <span id="confirm-saved" class="font-bold text-green-600"></span>
                        </div>
                    </div>
                    <button onclick="submitPayFee()"
                        class="w-full py-2 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-700 transition">Xác
                        nhận đóng phí</button>
                    <button onclick="backToStep1()"
                        class="text-xs text-slate-400 w-full text-center hover:text-slate-600 transition">← Sửa
                        lại</button>
                </div>
            </div>
        </div>

        <!-- PANEL GIA HẠN NHIỀU THÀNH VIÊN -->
        <div id="renew-panel" class="push-panel rounded-l-[30px]">
            <div class="push-panel-inner">
                <div class="p-5 border-b flex justify-between items-center bg-blue-50 flex-shrink-0">
                    <h3 class="font-bold text-blue-900 uppercase tracking-wider text-sm">Gia hạn thành viên</h3>
                    <button onclick="closeRenewPanel()" class="text-slate-400 hover:text-red-500 transition"><i
                            class="fa fa-times text-lg"></i></button>
                </div>
                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 block mb-1">Số ngày gia hạn</label>
                        <div class="flex items-center gap-2">
                            <button onclick="changeRenewDays(-1)"
                                class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-slate-600 transition flex items-center justify-center text-lg select-none">−</button>
                            <input type="number" id="renew-days" value="1" min="1"
                                class="flex-1 p-2 bg-slate-50 rounded-xl border-none focus:ring-2 focus:ring-blue-500 text-center font-bold text-slate-800 text-sm outline-none">
                            <button onclick="changeRenewDays(1)"
                                class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-slate-600 transition flex items-center justify-center text-lg select-none">+</button>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">Tính từ ngày hết hạn hiện tại (hoặc từ hôm nay nếu đã hết
                            hạn)</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500 mb-2">Thành viên được chọn (<span
                                id="renew-count">0</span>)</p>
                        <div id="renew-member-list" class="space-y-2 max-h-64 overflow-y-auto custom-scrollbar"></div>
                    </div>
                    <button onclick="submitRenew()"
                        class="w-full py-2.5 bg-blue-500 text-white rounded-xl font-bold text-sm hover:bg-blue-600 transition">
                        <i class="bi bi-arrow-repeat mr-1"></i> Xác nhận gia hạn
                    </button>
                    <button onclick="closeRenewPanel()"
                        class="text-xs text-slate-400 w-full text-center hover:text-slate-600 transition">Huỷ</button>
                </div>
            </div>
        </div>

    </div><!-- end flex layout -->

    <!-- BOTTOM SHEET GIA HẠN MOBILE -->
    <div id="renew-bottom-sheet" class="fixed inset-0 z-[80] hidden items-end justify-center md:hidden">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeRenewMenuMobile()"></div>
        <div class="relative bg-white rounded-t-3xl w-full max-w-lg z-10 pb-safe overflow-hidden">
            <div class="flex justify-center pt-3 pb-2">
                <div class="w-10 h-1 bg-slate-200 rounded-full"></div>
            </div>
            <div class="px-5 pb-3 border-b border-slate-100">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Chế độ gia hạn</p>
            </div>
            <div class="py-2">
                <button onclick="selectAllRenewSheet()"
                    class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-slate-50 transition active:bg-slate-100">
                    <span
                        class="w-9 h-9 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-600 flex-shrink-0"><i
                            class="bi bi-check2-all text-base"></i></span>
                    <span class="text-sm font-semibold text-slate-700">Chọn tất cả</span>
                </button>
                <button onclick="renewSelectedSheet()"
                    class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-blue-50 transition active:bg-blue-100">
                    <span
                        class="w-9 h-9 bg-blue-100 rounded-2xl flex items-center justify-center text-blue-600 flex-shrink-0"><i
                            class="bi bi-arrow-repeat text-base"></i></span>
                    <span class="text-sm font-semibold text-blue-600">Gia hạn đã chọn</span>
                </button>
                <button onclick="removeSelectedRenewSheet()"
                    class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-slate-50 transition active:bg-slate-100">
                    <span
                        class="w-9 h-9 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-400 flex-shrink-0"><i
                            class="bi bi-x-circle text-base"></i></span>
                    <span class="text-sm font-semibold text-slate-500">Bỏ chọn tất cả</span>
                </button>
                <button onclick="cancelRenewModeSheet()"
                    class="w-full text-left px-5 py-3.5 flex items-center gap-3 hover:bg-red-50 transition active:bg-red-100">
                    <span
                        class="w-9 h-9 bg-red-50 rounded-2xl flex items-center justify-center text-red-400 flex-shrink-0"><i
                            class="bi bi-x-lg text-base"></i></span>
                    <span class="text-sm font-semibold text-red-500">Huỷ chế độ gia hạn</span>
                </button>
            </div>
            <div class="h-4"></div>
        </div>
    </div>

    <!-- MODAL SỬA CLB -->
    <div id="edit-club-modal" class="fixed inset-0 z-[60] hidden items-center justify-center">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeEditModal()"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 p-6 z-10">
            <div class="flex justify-between items-center mb-5">
                <h3 class="font-bold text-slate-800">Chỉnh sửa câu lạc bộ</h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-red-500 transition"><i
                        class="fa fa-times text-xl"></i></button>
            </div>
            <form id="edit-club-form" class="space-y-4">
                <input type="hidden" id="edit-club-id">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-2">Tên câu lạc bộ</label>
                    <input type="text" id="edit-club-name" required
                        class="w-full border rounded-xl px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Phí tham gia (đồng/tháng)</label>
                    <div class="relative">
                        <input type="number" id="edit-club-fee" min="0" step="1000"
                            class="w-full border rounded-xl px-4 py-3 pr-16 focus:ring-2 focus:ring-indigo-500 outline-none text-sm">
                        <span
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-medium">đồng</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Nhập 0 nếu miễn phí</p>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeEditModal()"
                        class="flex-1 border border-slate-200 text-slate-600 font-bold py-3 rounded-xl hover:bg-slate-50 transition">Huỷ</button>
                    <button type="submit"
                        class="flex-1 bg-indigo-600 text-white font-bold py-3 rounded-xl hover:bg-indigo-700 transition">Lưu
                        thay đổi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CHI TIẾT THÀNH VIÊN (mobile) -->
    <div id="member-detail-modal" class="fixed inset-0 z-[70] hidden items-end justify-center">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeMemberDetail()"></div>
        <div class="relative bg-white rounded-t-3xl shadow-2xl w-full max-w-lg z-10 pb-safe">
            <div class="flex justify-center pt-3 pb-1">
                <div class="w-10 h-1 bg-slate-200 rounded-full"></div>
            </div>
            <div class="px-5 pt-2 pb-4 border-b border-slate-100">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-12 h-12 bg-indigo-100 rounded-2xl flex items-center justify-center text-indigo-500 shrink-0">
                            <i class="bi bi-person-fill text-xl"></i>
                        </div>
                        <div>
                            <p id="md-name" class="font-bold text-slate-800 text-base leading-tight"></p>
                            <p id="md-code" class="text-xs text-slate-400 mt-0.5"></p>
                        </div>
                    </div>
                    <button onclick="closeMemberDetail()"
                        class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-slate-200 transition">
                        <i class="fa fa-times text-sm"></i>
                    </button>
                </div>
            </div>
            <div class="px-5 py-1">
                <div class="detail-row"><span class="detail-label">Email</span><span id="md-email"
                        class="detail-value"></span></div>
                <div class="detail-row"><span class="detail-label">Ngày tham gia</span><span id="md-join"
                        class="detail-value"></span></div>
                <div class="detail-row"><span class="detail-label">Ngày đóng phí</span><span id="md-fee-paid"
                        class="detail-value"></span></div>
                <div class="detail-row"><span class="detail-label">Ngày hết hạn</span><span id="md-expire"
                        class="detail-value"></span></div>
                <div class="detail-row"><span class="detail-label">Trạng thái</span><span id="md-status"
                        class="detail-value"></span></div>
            </div>
            <div class="px-5 pt-3 pb-6 flex gap-2">
                <button id="md-pay-btn"
                    class="flex-1 bg-indigo-600 text-white py-3 rounded-2xl font-bold text-sm hover:bg-indigo-700 transition flex items-center justify-center gap-2">
                    Đóng phí
                </button>
                <button id="md-history-btn">
                    <i class="bi bi-clock-history"></i> Lịch sử
                </button>
                <button id="md-remove-btn"
                    class="flex-1 bg-red-50 text-red-600 border border-red-200 py-3 rounded-2xl font-bold text-sm hover:bg-red-500 hover:text-white transition flex items-center justify-center gap-2">
                    Xoá
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL LỊCH SỬ ĐÓNG PHÍ THÀNH VIÊN -->
    <div id="member-history-modal" aria-modal="true" role="dialog">
        <div class="mh-backdrop" onclick="closeMemberHistory()"></div>
        <div class="mh-box slide-down" id="mh-box">
            <div class="mh-handle">
                <div class="mh-handle-bar"></div>
            </div>
            <div class="mh-header">
                <div class="mh-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="mh-meta">
                    <div class="mh-name" id="mh-name">—</div>
                    <div class="mh-sub" id="mh-sub">—</div>
                </div>
                <button class="mh-close" onclick="closeMemberHistory()" title="Đóng">
                    <i class="fa fa-times"></i>
                </button>
            </div>
            <div class="mh-summary">
                <div class="mh-stat">
                    <div class="mh-stat-val" id="mh-stat-pay">—</div>
                    <div class="mh-stat-lbl">Lần đóng phí</div>
                </div>
                <div class="mh-stat">
                    <div class="mh-stat-val" id="mh-stat-months">—</div>
                    <div class="mh-stat-lbl">Tổng tháng đóng</div>
                </div>
                <div class="mh-stat">
                    <div class="mh-stat-val" id="mh-stat-renew">—</div>
                    <div class="mh-stat-lbl">Lần gia hạn</div>
                </div>
                <div class="mh-stat" style="min-width:110px;">
                    <div class="mh-stat-val" id="mh-stat-expire" style="font-size:13px;">—</div>
                    <div class="mh-stat-lbl">Hết hạn hiện tại</div>
                </div>
            </div>
            <div class="mh-list" id="mh-list">
                <div class="mh-empty" id="mh-loading">
                    <i class="bi bi-arrow-repeat animate-spin text-2xl block mb-2 text-indigo-400"></i>
                    Đang tải lịch sử...
                </div>
            </div>
        </div>
    </div>

    <!-- LOG DETAIL BOTTOM SHEET (mobile only) -->
    <div id="log-detail-backdrop" class="fixed inset-0 z-[88] bg-black/50 backdrop-blur-sm md:hidden"
        onclick="closeLogDetail()"></div>
    <div id="log-detail-sheet" class="fixed bottom-0 left-0 right-0 z-[89] bg-white rounded-t-3xl shadow-2xl md:hidden"
        style="max-height: 85vh; overflow-y: auto;">
        <div class="sticky top-0 bg-white rounded-t-3xl z-10 pt-3 pb-1 px-5">
            <div class="flex justify-center mb-2">
                <div class="w-10 h-1.5 bg-slate-200 rounded-full"></div>
            </div>
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                <div id="lds-icon" class="w-10 h-10 rounded-2xl flex items-center justify-center flex-shrink-0">
                    <i id="lds-icon-i" class="text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-0.5">
                        <span id="lds-badge" class="text-[10px] font-bold px-2.5 py-0.5 rounded-full"></span>
                        <span class="text-xs text-slate-400 font-medium" id="lds-time"></span>
                    </div>
                    <p class="text-xs text-slate-500 truncate" id="lds-club-name"></p>
                </div>
                <button onclick="closeLogDetail()"
                    class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-slate-200 flex-shrink-0">
                    <i class="fa fa-times text-sm"></i>
                </button>
            </div>
        </div>
        <div class="px-5 pb-8 pt-1">
            <div class="lds-row">
                <span class="lds-label">Thành viên</span>
                <div class="text-right min-w-0 overflow-hidden">
                    <p id="lds-member" class="lds-value" style="max-width:100%"></p>
                    <p id="lds-email" class="text-[11px] text-slate-400 mt-0.5 truncate"></p>
                </div>
            </div>
            <div class="lds-row"><span class="lds-label">Thực hiện bởi</span><span id="lds-by" class="lds-value"></span>
            </div>
            <div class="lds-row" id="lds-months-row"><span class="lds-label">Số tháng đóng</span><span id="lds-months"
                    class="lds-value text-blue-600"></span></div>
            <div class="lds-row" id="lds-days-row"><span class="lds-label">Số ngày gia hạn</span><span id="lds-days"
                    class="lds-value text-slate-600"></span></div>
            <div class="lds-row"><span class="lds-label">Ngày hết hạn mới</span><span id="lds-expire"
                    class="lds-value"></span></div>
            <div class="lds-row"><span class="lds-label">Thời gian</span><span id="lds-datetime"
                    class="lds-value"></span></div>
        </div>
    </div>

    <script>
        /* ══════════════════════════════════════
           PANEL HELPERS
        ══════════════════════════════════════ */
        const PANEL_IDS = ['add-club-panel', 'sport-panel', 'pay-fee-panel', 'renew-panel'];

        function closeAllPanels() {
            PANEL_IDS.forEach(id => document.getElementById(id).classList.remove('open'));
            document.body.classList.remove('panel-open');
        }
        function openPanel(id) {
            closeAllPanels();
            document.getElementById(id).classList.add('open');
            document.body.classList.add('panel-open');
        }
        function toggleAddClubForm() {
            const isOpen = document.getElementById('add-club-panel').classList.contains('open');
            closeAllPanels();
            if (!isOpen) openPanel('add-club-panel');
        }
        function toggleSportPanel() {
            const isOpen = document.getElementById('sport-panel').classList.contains('open');
            closeAllPanels();
            if (!isOpen) openPanel('sport-panel');
        }
        function openPayPanel() { openPanel('pay-fee-panel'); }
        function closePayPanel() { closeAllPanels(); }

        /* ══════════════════════════════════════
           HISTORY OVERLAY (lịch sử toàn CLB)
        ══════════════════════════════════════ */
        let historyState = { clubID: null, clubName: '', allLogs: [], rendered: 0, pageSize: 50, loading: false };

        function openHistoryOverlay(clubID) {
            const card = document.getElementById('club-' + clubID);
            historyState.clubID = clubID;
            historyState.clubName = card?.querySelector('.club-name-text')?.innerText || '';
            historyState.allLogs = [];
            historyState.rendered = 0;
            historyState.loading = false;

            document.getElementById('history-club-label').innerText = historyState.clubName;

            const container = document.getElementById('history-log-container');
            container.innerHTML = `
                <div id="history-empty" class="hidden text-center text-slate-400 text-sm py-16">
                    <i class="bi bi-inbox text-3xl block mb-3 text-slate-300"></i>Chưa có lịch sử nào
                </div>
                <div id="history-loading-initial" class="text-center text-slate-400 text-sm py-16">
                    <i class="bi bi-arrow-repeat animate-spin text-2xl block mb-2 text-indigo-400"></i>Đang tải...
                </div>`;
            document.getElementById('history-load-more').classList.add('hidden');
            document.getElementById('history-load-btn').classList.remove('hidden');
            document.getElementById('history-load-spinner').classList.add('hidden');
            document.getElementById('history-end-msg').classList.add('hidden');
            document.getElementById('history-overlay').classList.add('active');

            fetch(`get_fee_history.php?clubID=${clubID}`)
                .then(r => r.json())
                .then(d => {
                    document.getElementById('history-loading-initial')?.remove();
                    if (!d.success || !d.history?.length) { document.getElementById('history-empty').classList.remove('hidden'); return; }
                    historyState.allLogs = d.history;
                    renderNextBatch();
                })
                .catch(() => {
                    document.getElementById('history-loading-initial').innerHTML =
                        '<i class="bi bi-exclamation-circle text-red-400 text-2xl block mb-2"></i><span class="text-red-400 text-xs">Lỗi tải dữ liệu</span>';
                });
        }

        function closeHistoryOverlay() {
            document.getElementById('history-overlay').classList.remove('active');
            document.getElementById('history-log-container').scrollTop = 0;
            closeLogDetail();
        }

        function renderNextBatch() {
            const logs = historyState.allLogs;
            const start = historyState.rendered;
            const end = Math.min(start + historyState.pageSize, logs.length);
            const container = document.getElementById('history-log-container');
            document.getElementById('history-empty')?.classList.add('hidden');
            for (let i = start; i < end; i++) container.appendChild(buildLogItem(logs[i]));
            historyState.rendered = end;
            const loadMore = document.getElementById('history-load-more');
            if (historyState.rendered < logs.length) {
                loadMore.classList.remove('hidden');
                document.getElementById('history-load-btn').classList.remove('hidden');
                document.getElementById('history-load-spinner').classList.add('hidden');
                document.getElementById('history-end-msg').classList.add('hidden');
            } else {
                if (start > 0) {
                    loadMore.classList.remove('hidden');
                    document.getElementById('history-load-btn').classList.add('hidden');
                    document.getElementById('history-load-spinner').classList.add('hidden');
                    document.getElementById('history-end-msg').classList.remove('hidden');
                } else { loadMore.classList.add('hidden'); }
            }
        }

        function loadMoreHistory() {
            if (historyState.loading) return;
            historyState.loading = true;
            document.getElementById('history-load-btn').classList.add('hidden');
            document.getElementById('history-load-spinner').classList.remove('hidden');
            setTimeout(() => { renderNextBatch(); historyState.loading = false; }, 300);
        }

        function onHistoryScroll(el) {
            const nearBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 120;
            if (nearBottom && historyState.rendered < historyState.allLogs.length && !historyState.loading) loadMoreHistory();
        }

        /* ══════════════════════════════════════
           BUILD LOG ITEM (toàn CLB)
        ══════════════════════════════════════ */
        function safeDateVN(raw) {
            if (!raw) return '—';
            let d;
            const isoMatch = String(raw).match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (isoMatch) { d = new Date(isoMatch[1], isoMatch[2] - 1, isoMatch[3]); }
            else {
                const dmyMatch = String(raw).match(/^(\d{2})\/(\d{2})\/(\d{4})/);
                if (dmyMatch) { d = new Date(dmyMatch[3], dmyMatch[2] - 1, dmyMatch[1]); }
                else { d = new Date(raw); }
            }
            if (!d || isNaN(d.getTime())) return '—';
            return d.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }

        function buildLogItem(h) {
            const isPay = h.action_type === 'pay';
            const dt = new Date(h.created_at);
            const timeStr = !isNaN(dt) ? dt.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) : '';
            const dateStr = !isNaN(dt) ? dt.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
            const expire = safeDateVN(h.fee_expire_date);
            const memberName = escapeHtml(h.member_name || '');
            const memberEmail = escapeHtml(h.member_email || '');
            const byName = escapeHtml(h.action_by_name || '');
            const actionLabel = isPay ? 'Đóng phí' : 'Gia hạn';
            const amountStr = isPay ? `${h.months} tháng` : `${h.days} ngày`;

            let desktopSentence = isPay
                ? `<span class="font-semibold text-blue-700">${byName}</span> đã đóng phí thành viên <span class="font-bold text-slate-800">${memberName}</span> <span class="font-semibold text-blue-600">${h.months} tháng</span>`
                : `<span class="font-semibold text-slate-700">${byName}</span> đã gia hạn phí thành viên <span class="font-bold text-slate-800">${memberName}</span> <span class="font-semibold text-slate-600">${h.days} ngày</span>`;

            const wrapper = document.createElement('div');

            const desktopEl = document.createElement('div');
            desktopEl.className = `history-log-desktop-wrapper rounded-2xl p-3 md:p-1 flex gap-3 items-start mb-1 ${isPay ? 'history-log-pay' : 'history-log-renew'}`;
            desktopEl.innerHTML = `
                <div class="flex items-start gap-3 py-1 px-3 w-full hover:bg-slate-50 rounded-lg transition-colors border-b border-slate-50 last:border-0">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 ${isPay ? 'bg-blue-600' : 'bg-slate-100'}">
                        <i class="bi ${isPay ? 'bi-cash-coin text-white' : 'bi-arrow-repeat text-slate-500'} text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1 flex-wrap md:flex-nowrap">
                            <span class="log-action-badge text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0 ${isPay ? 'bg-blue-50 text-blue-600' : 'bg-slate-200 text-slate-600'}">${actionLabel}</span>
                            <p class="text-xs text-slate-700 truncate min-w-0">${desktopSentence}
                                <span class="text-slate-400 font-normal text-[12px] ml-1 italic">(${memberEmail})</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400">
                            <span class="flex items-center gap-1"><i class="bi bi-clock text-[10px]"></i>${timeStr} · ${dateStr}</span>
                        </div>
                    </div>
                </div>`;

            const mobileEl = document.createElement('div');
            mobileEl.className = `history-log-item-mobile${isPay ? ' is-pay' : ''}`;
            mobileEl.dataset.isPay = isPay ? '1' : '0';
            mobileEl.dataset.member = h.member_name || '';
            mobileEl.dataset.email = h.member_email || '';
            mobileEl.dataset.by = h.action_by_name || '';
            mobileEl.dataset.months = h.months || '';
            mobileEl.dataset.days = h.days || '';
            mobileEl.dataset.expire = expire;
            mobileEl.dataset.timeStr = timeStr;
            mobileEl.dataset.dateStr = dateStr;
            mobileEl.dataset.action = actionLabel;
            mobileEl.dataset.clubName = historyState.clubName || '';
            mobileEl.innerHTML = `
                <div class="log-icon-sm ${isPay ? 'pay' : 'renew'}">
                    <i class="bi ${isPay ? 'bi-cash-coin text-white' : 'bi-arrow-repeat text-slate-400'} text-sm"></i>
                </div>
                <div class="log-mobile-body">
                    <div class="log-mobile-top">
                        <span class="log-mobile-badge ${isPay ? 'pay' : 'renew'}">${actionLabel}</span>
                        <span class="log-mobile-member">${memberName}</span>
                    </div>
                    <div class="log-mobile-sub">${byName} · ${dateStr}</div>
                </div>
                <div class="log-mobile-right">
                    <span class="log-mobile-amount ${isPay ? 'pay' : 'renew'}">${amountStr}</span>
                    <span class="log-mobile-time">${timeStr}</span>
                </div>
                <i class="bi bi-chevron-right text-slate-300 text-[11px] flex-shrink-0 ml-1"></i>`;
            mobileEl.addEventListener('click', () => openLogDetail(mobileEl));

            wrapper.appendChild(desktopEl);
            wrapper.appendChild(mobileEl);
            return wrapper;
        }

        /* ══════════════════════════════════════
           LOG DETAIL BOTTOM SHEET
        ══════════════════════════════════════ */
        function openLogDetail(el) {
            const d = el.dataset;
            const isPay = d.isPay === '1';
            const iconEl = document.getElementById('lds-icon');
            const iconI = document.getElementById('lds-icon-i');
            iconEl.className = `w-10 h-10 rounded-2xl flex items-center justify-center flex-shrink-0 ${isPay ? 'bg-blue-600' : 'bg-slate-100'}`;
            iconI.className = `bi ${isPay ? 'bi-cash-coin text-white' : 'bi-arrow-repeat text-slate-500'} text-base`;
            const badge = document.getElementById('lds-badge');
            badge.textContent = d.action;
            badge.className = `text-[10px] font-bold px-2.5 py-0.5 rounded-full ${isPay ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600'}`;
            document.getElementById('lds-time').textContent = d.timeStr;
            document.getElementById('lds-club-name').textContent = d.clubName || historyState.clubName || '';
            document.getElementById('lds-member').textContent = d.member;
            document.getElementById('lds-email').textContent = d.email;
            document.getElementById('lds-by').textContent = d.by;
            document.getElementById('lds-expire').textContent = d.expire;
            document.getElementById('lds-datetime').textContent = `${d.timeStr} · ${d.dateStr}`;
            const monthsRow = document.getElementById('lds-months-row');
            const daysRow = document.getElementById('lds-days-row');
            if (isPay) {
                monthsRow.style.display = '';
                daysRow.style.display = 'none';
                document.getElementById('lds-months').textContent = d.months + ' tháng';
            } else {
                monthsRow.style.display = 'none';
                daysRow.style.display = '';
                document.getElementById('lds-days').textContent = d.days + ' ngày';
            }
            document.getElementById('log-detail-backdrop').classList.add('visible');
            requestAnimationFrame(() => document.getElementById('log-detail-sheet').classList.add('open'));
        }

        function closeLogDetail() {
            document.getElementById('log-detail-sheet').classList.remove('open');
            document.getElementById('log-detail-backdrop').classList.remove('visible');
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        /* ══════════════════════════════════════
           MEMBER HISTORY MODAL
        ══════════════════════════════════════ */
        let _mhState = { clubID: null, userID: null };

        function openMemberHistory(clubID, userID, name, sub, expire) {
            _mhState = { clubID, userID };
            document.getElementById('mh-name').textContent = name || '—';
            document.getElementById('mh-sub').textContent = sub || '—';
            document.getElementById('mh-stat-expire').textContent = expire || '—';
            document.getElementById('mh-stat-pay').textContent = '—';
            document.getElementById('mh-stat-months').textContent = '—';
            document.getElementById('mh-stat-renew').textContent = '—';

            document.getElementById('mh-list').innerHTML = `
                <div class="mh-empty">
                    <i class="bi bi-arrow-repeat animate-spin text-2xl block mb-2 text-indigo-400"></i>
                    Đang tải lịch sử...
                </div>`;

            const modal = document.getElementById('member-history-modal');
            modal.classList.add('open');
            requestAnimationFrame(() => document.getElementById('mh-box').classList.remove('slide-down'));
            document.body.style.overflow = 'hidden';

            fetch(`get_member_fee_history.php?clubID=${clubID}&userID=${userID}`)
                .then(r => r.json())
                .then(d => {
                    if (!d.success) throw new Error(d.message || 'Lỗi');
                    _renderMemberHistory(d.history || []);
                })
                .catch((err) => {
                    document.getElementById('mh-list').innerHTML = `
            <div class="mh-empty">
                <i class="bi bi-exclamation-circle text-red-400 text-2xl block mb-2"></i>
                <span class="text-red-400 text-xs">
                    ${err.message || 'Lỗi tải dữ liệu'}
                </span>
            </div>`;
                });
        }

        function closeMemberHistory() {
            const box = document.getElementById('mh-box');
            const modal = document.getElementById('member-history-modal');
            box.classList.add('slide-down');
            setTimeout(() => { modal.classList.remove('open'); document.body.style.overflow = ''; }, 240);
        }

        function _renderMemberHistory(logs) {
            const list = document.getElementById('mh-list');
            if (!logs.length) {
                list.innerHTML = `<div class="mh-empty"><i class="bi bi-inbox text-3xl block mb-2 text-slate-300"></i>Chưa có lịch sử nào</div>`;
                document.getElementById('mh-stat-pay').textContent = '0';
                document.getElementById('mh-stat-months').textContent = '0';
                document.getElementById('mh-stat-renew').textContent = '0';
                return;
            }

            let payCount = 0, totalMonths = 0, renewCount = 0;
            logs.forEach(h => {
                if (h.action_type === 'pay') { payCount++; totalMonths += parseInt(h.months || 0); }
                else { renewCount++; }
            });
            document.getElementById('mh-stat-pay').textContent = payCount;
            document.getElementById('mh-stat-months').textContent = totalMonths;
            document.getElementById('mh-stat-renew').textContent = renewCount;

            let lastDate = '';
            const frags = [];
            logs.forEach(h => {
                const isPay = h.action_type === 'pay';
                const dt = new Date(h.created_at);
                const dateStr = !isNaN(dt) ? dt.toLocaleDateString('vi-VN', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
                const timeStr = !isNaN(dt) ? dt.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) : '';
                const expire = safeDateVN(h.fee_expire_date);
                const byLabel = escapeHtml(h.action_by_name || '');

                if (dateStr && dateStr !== lastDate) {
                    lastDate = dateStr;
                    frags.push(`
                        <div style="display:flex;align-items:center;gap:8px;margin:8px 2px 6px;">
                            <span style="font-size:10px;font-weight:700;color:#94a3b8;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap;">${dateStr}</span>
                            <div style="flex:1;height:1px;background:#f1f5f9;"></div>
                        </div>`);
                }

                const amountLabel = isPay ? `${h.months} tháng` : `+${h.days} ngày`;
                frags.push(`
                    <div class="mh-item ${isPay ? 'is-pay' : ''}">
                        <div class="mh-icon ${isPay ? 'pay' : 'renew'}">
                            <i class="bi ${isPay ? 'bi-cash-coin text-white' : 'bi-arrow-repeat text-slate-500'} text-sm"></i>
                        </div>
                        <div class="mh-body">
                            <div class="mh-top">
                                <span class="mh-badge ${isPay ? 'pay' : 'renew'}">${isPay ? 'Đóng phí' : 'Gia hạn'}</span>
                                <span class="mh-amount ${isPay ? 'pay' : 'renew'}">${amountLabel}</span>
                            </div>
                            <div class="mh-rows">
                                <div class="mh-row"><span>Hết hạn mới: <b style="color:#1e293b;">${expire}</b></span></div>
                                <div class="mh-row"><i class="bi bi-clock"></i><span>${timeStr}</span></div>
                                <div class="mh-row"><i class="bi bi-person-check"></i><span>Bởi: ${byLabel}</span></div>
                            </div>
                        </div>
                    </div>`);
            });
            list.innerHTML = frags.join('');
        }

        function openMemberHistoryFromRow(clubID, userID, btn) {
            const row = btn.closest('tr');
            const name = row?.dataset.name || '';
            const code = row?.dataset.code || '';
            const email = row?.dataset.email || '';
            const expire = row?.dataset.expire || '—';
            const sub = code ? `MSSV: ${code}` : email;
            openMemberHistory(clubID, userID, name, sub, expire);
        }

        /* ══════════════════════════════════════
           MODAL CHI TIẾT THÀNH VIÊN (mobile)
        ══════════════════════════════════════ */
        let memberDetailEl = null;

        function handleMemberCardClick(el) {
            const clubID = el.dataset.clubid;
            const club = document.getElementById('club-' + clubID);
            if (club && club.classList.contains('renew-mode-active')) {
                const checkEl = el.querySelector('.renew-card-check');
                if (checkEl) toggleRenewCardCheck(checkEl);
                return;
            }
            openMemberDetail(el);
        }

        function openMemberDetail(el) {
            memberDetailEl = el;
            const d = el.dataset;
            document.getElementById('md-name').innerText = d.name || '';
            document.getElementById('md-code').innerText = d.code && d.code !== '' ? 'MSSV: ' + d.code : 'Không có mã SV';
            document.getElementById('md-email').innerText = d.email || '';
            document.getElementById('md-join').innerText = d.join || '—';
            document.getElementById('md-fee-paid').innerText = d.feePaid || 'Chưa đóng';
            document.getElementById('md-expire').innerText = d.expire || '—';

            const statusEl = document.getElementById('md-status');
            if (d.status === 'Hoạt động') {
                statusEl.innerHTML = '<span class="inline-flex items-center gap-1 font-semibold text-blue-600"><span class="w-2 h-2 rounded-full bg-blue-500 inline-block"></span>Hoạt động</span>';
            } else {
                statusEl.innerHTML = '<span class="inline-flex items-center gap-1 font-semibold text-red-500"><span class="w-2 h-2 rounded-full bg-red-400 inline-block"></span>Hết hạn</span>';
            }

            const clubID = d.clubid;
            const userID = d.userid;

            document.getElementById('md-pay-btn').onclick = () => {
                closeMemberDetail();
                const tableRow = document.querySelector(`#club-${clubID} tbody tr[data-userid="${userID}"]`);
                const payBtn = tableRow?.querySelector('button[onclick*="payFee"]');
                if (payBtn) { payBtn.click(); }
                else { payFeeByData(clubID, userID, d.name, d.email, el); }
            };

            document.getElementById('md-history-btn').onclick = () => {
                closeMemberDetail();
                const sub = d.code ? `MSSV: ${d.code}` : (d.email || '');
                openMemberHistory(parseInt(clubID), parseInt(userID), d.name || '', sub, d.expire || '—');
            };

            document.getElementById('md-remove-btn').onclick = () => {
                closeMemberDetail();
                const tableRow = document.querySelector(`#club-${clubID} tbody tr[data-userid="${userID}"]`);
                const removeBtn = tableRow?.querySelector('button[onclick*="removeMember"]');
                if (removeBtn) { removeBtn.click(); }
                else { removeMemberByCard(clubID, userID, el); }
            };

            const modal = document.getElementById('member-detail-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeMemberDetail() {
            const modal = document.getElementById('member-detail-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            memberDetailEl = null;
        }

        function payFeeByData(clubID, userID, name, email, cardEl) {
            const card = document.getElementById('club-' + clubID);
            const feeText = card?.querySelector('.club-fee-text')?.innerText || '';
            const feeMatch = feeText.replace(/\./g, '').replace(/,/g, '').match(/\d+/);
            const fee = feeMatch ? parseInt(feeMatch[0]) : 0;
            const clubName = card?.querySelector('.club-name-text')?.innerText || '';
            payState = { clubID, userID, monthlyFee: fee, btn: null, cardEl };
            document.getElementById('pay-club-name').innerText = clubName;
            document.getElementById('pay-member-name').innerText = name;
            document.getElementById('pay-member-email').innerText = email;
            document.getElementById('pay-months').value = 1;
            document.getElementById('pay-discount').value = 0;
            document.getElementById('pay-bonus-months').value = 0;
            document.getElementById('pay-step-1').style.display = 'block';
            document.getElementById('pay-step-2').style.display = 'none';
            document.getElementById('pay-preview').classList.add('hidden');
            calcPreview();
            openPayPanel();
        }

        function removeMemberByCard(clubID, userID, cardEl) {
            if (!confirm("Bạn chắc chắn muốn xoá thành viên này khỏi CLB?")) return;
            fetch('../manager_sport/remove_member.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, userID })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.message || "Lỗi xoá"); return; }
                    alert("Đã xoá thành viên");
                    cardEl?.remove();
                })
                .catch(() => alert("Lỗi server"));
        }

        /* ══════════════════════════════════════
           PAY FEE
        ══════════════════════════════════════ */
        let payState = { clubID: null, userID: null, monthlyFee: 0, btn: null, cardEl: null };

        function payFee(clubID, userID, btn) {
            const row = btn.closest('tr');
            const name = row.dataset.name || row.cells[0].innerText.trim();
            const email = row.dataset.email || '';
            const card = document.getElementById('club-' + clubID);
            const feeText = card?.querySelector('.club-fee-text')?.innerText || '';
            const feeMatch = feeText.replace(/\./g, '').replace(/,/g, '').match(/\d+/);
            const fee = feeMatch ? parseInt(feeMatch[0]) : 0;
            const clubName = card?.querySelector('.club-name-text')?.innerText || '';
            payState = { clubID, userID, monthlyFee: fee, btn, cardEl: null };
            document.getElementById('pay-club-name').innerText = clubName;
            document.getElementById('pay-member-name').innerText = name;
            document.getElementById('pay-member-email').innerText = email;
            document.getElementById('pay-months').value = 1;
            document.getElementById('pay-discount').value = 0;
            document.getElementById('pay-bonus-months').value = 0;
            document.getElementById('pay-step-1').style.display = 'block';
            document.getElementById('pay-step-2').style.display = 'none';
            document.getElementById('pay-preview').classList.add('hidden');
            calcPreview();
            openPayPanel();
        }

        function changeMonths(delta) {
            const input = document.getElementById('pay-months');
            input.value = Math.min(12, Math.max(1, (parseInt(input.value) || 1) + delta));
            calcPreview();
        }

        function calcPreview() {
            const months = parseInt(document.getElementById('pay-months').value) || 1;
            const bonus = parseInt(document.getElementById('pay-bonus-months')?.value) || 0;
            const discount = parseFloat(document.getElementById('pay-discount').value) || 0;
            const base = payState.monthlyFee * months;
            const saved = Math.round(base * discount / 100);
            const total = base - saved;
            const preview = document.getElementById('pay-preview');
            if (payState.monthlyFee > 0) {
                preview.classList.remove('hidden');
                document.getElementById('preview-months-label').innerText =
                    bonus > 0 ? `${months} + ${bonus} tặng` : months;
                document.getElementById('preview-base').innerText = formatMoney(base);
                document.getElementById('preview-discount').innerText = discount > 0 ? '−' + formatMoney(saved) + ' (' + discount + '%)' : 'Không có';
                document.getElementById('preview-total').innerText = formatMoney(total);
            } else { preview.classList.add('hidden'); }
        }

        function goToConfirm() {
            const months = parseInt(document.getElementById('pay-months').value) || 1;
            const bonus = parseInt(document.getElementById('pay-bonus-months').value) || 0;
            const discount = parseFloat(document.getElementById('pay-discount').value) || 0;

            if (months < 1) { alert('Số tháng phải lớn hơn 0'); return; }
            if (bonus < 0) { alert('Tháng tặng phải lớn hơn 0'); return; }
            if (discount < 0 || discount > 100) { alert('Voucher phải từ 0% đến 100%'); return; }

            const base = payState.monthlyFee * months;
            const saved = Math.round(base * discount / 100);
            const total = base - saved;
            const totalMonths = months + bonus;

            const today = new Date();
            const expire = new Date(today);
            expire.setDate(expire.getDate() + totalMonths * 30);   // ← dùng setDate thay vì setMonth

            document.getElementById('confirm-months').innerText = months + ' tháng';
            document.getElementById('confirm-base').innerText = formatMoney(payState.monthlyFee) + ' / tháng';
            document.getElementById('confirm-discount').innerText = discount > 0 ? discount + '%' : 'Không có';
            document.getElementById('confirm-bonus').innerText = bonus > 0 ? '+' + bonus + ' tháng' : 'Không có';
            document.getElementById('confirm-saved').innerText = discount > 0 ? '−' + formatMoney(saved) : '0 đ';
            document.getElementById('confirm-total').innerText = formatMoney(total);


            document.getElementById('pay-step-1').style.display = 'none';
            document.getElementById('pay-step-2').style.display = 'block';
        }

        function backToStep1() {
            document.getElementById('pay-step-1').style.display = 'block';
            document.getElementById('pay-step-2').style.display = 'none';
        }

        function submitPayFee() {
            const months = parseInt(document.getElementById('pay-months').value) || 1;
            const bonus = parseInt(document.getElementById('pay-bonus-months').value) || 0;
            const totalMonths = months + bonus; // ← cộng ở JS

            fetch('./pay_fee.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    clubID: payState.clubID,
                    userID: payState.userID,
                    months: totalMonths,  // ← gửi tổng luôn, bỏ bonus_months
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.error || 'Lỗi cập nhật'); return; }
                    alert('Đóng phí thành công!');
                    closePayPanel();
                    const newFeePaid = formatDate(data.fee_paid_date);
                    const newExpire = formatDate(data.fee_expire_date);
                    if (payState.btn) {
                        const row = payState.btn.closest('tr');
                        row.dataset.feePaid = newFeePaid;
                        row.dataset.expire = newExpire;
                        row.dataset.status = 'Hoạt động';
                        row.cells[5].innerHTML = newFeePaid;
                        row.cells[6].innerHTML = `<span class="text-blue-600 font-semibold">${newExpire}</span>`;
                        row.cells[7].innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600"><span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Hoạt động</span>`;
                    }
                    const mCard = document.querySelector(`#club-${payState.clubID} .mobile-member-list .m-member-card[data-userid="${payState.userID}"]`);
                    if (mCard) {
                        mCard.dataset.feePaid = newFeePaid;
                        mCard.dataset.expire = newExpire;
                        mCard.dataset.status = 'Hoạt động';
                        const badge = mCard.querySelector('.m-member-badge');
                        if (badge) { badge.className = 'm-member-badge active'; badge.innerText = 'Hoạt động'; }
                    }
                })
                .catch(() => alert('Lỗi server'));
        }

        /* ══════════════════════════════════════
           RENEW MODE
        ══════════════════════════════════════ */
        let renewState = { clubID: null, members: [] };

        function toggleRenewMode(clubID) {
            const club = document.getElementById('club-' + clubID);
            const isActive = club.classList.contains('renew-mode-active');
            if (isActive) {
                club.classList.remove('renew-mode-active');
                club.querySelectorAll('.renew-check').forEach(c => c.checked = false);
                club.querySelectorAll('.renew-card-check').forEach(c => c.classList.remove('checked'));
                closeRenewMenuMobile();
                closeRenewPanel();
            } else {
                club.classList.add('renew-mode-active');
                renewState.clubID = clubID;
                closeAllPanels();
            }
        }

        function selectAllRenew(clubID) {
            const club = document.getElementById('club-' + clubID);
            const desktopChecks = club.querySelectorAll('.renew-check');
            const allDesktopChecked = [...desktopChecks].every(c => c.checked);
            desktopChecks.forEach(c => c.checked = !allDesktopChecked);
            const mobileChecks = club.querySelectorAll('.renew-card-check');
            mobileChecks.forEach(c => {
                if (!allDesktopChecked) c.classList.add('checked');
                else c.classList.remove('checked');
            });
        }

        function toggleRenewCardCheck(checkEl) { checkEl.classList.toggle('checked'); }

        function renewSelected(clubID) {
            const club = document.getElementById('club-' + clubID);
            const members = [];
            club.querySelectorAll('.renew-check:checked').forEach(c => members.push({ userID: c.value, name: c.dataset.name }));
            const desktopIds = new Set(members.map(m => m.userID));
            club.querySelectorAll('.renew-card-check.checked').forEach(c => {
                const card = c.closest('.m-member-card');
                if (card && !desktopIds.has(card.dataset.userid)) members.push({ userID: card.dataset.userid, name: card.dataset.name });
            });
            if (!members.length) { alert('Chọn ít nhất 1 thành viên'); return; }
            renewState.clubID = clubID;
            renewState.members = members;
            document.getElementById('renew-count').innerText = members.length;
            document.getElementById('renew-days').value = 1;
            document.getElementById('renew-member-list').innerHTML = members.map(m => `
                <div class="flex items-center gap-2 bg-slate-50 rounded-xl px-3 py-2 border">
                    <div class="w-7 h-7 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600 shrink-0"><i class="bi bi-person-fill text-sm"></i></div>
                    <span class="text-sm font-semibold text-slate-700 truncate">${m.name}</span>
                </div>`).join('');
            openPanel('renew-panel');
        }

        function removeSelectedRenew(clubID) {
            const club = document.getElementById('club-' + clubID);
            club.querySelectorAll('.renew-check:checked').forEach(c => c.checked = false);
            club.querySelectorAll('.renew-card-check.checked').forEach(c => c.classList.remove('checked'));
        }

        function changeRenewDays(delta) {
            const input = document.getElementById('renew-days');
            input.value = Math.max(1, (parseInt(input.value) || 1) + delta);
        }

        function submitRenew() {
            const days = parseInt(document.getElementById('renew-days').value) || 0;
            if (days < 1) { alert('Số ngày phải lớn hơn 0'); return; }
            if (!renewState.members?.length) return;
            fetch('renew_members.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID: renewState.clubID, users: renewState.members.map(m => m.userID), days })
            })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) { alert(d.message || 'Lỗi gia hạn'); return; }
                    alert(`Gia hạn thành công ${renewState.members.length} thành viên (+${days} ngày)`);
                    closeRenewPanel();
                    if (d.members) {
                        d.members.forEach(m => {
                            const newExpire = formatDate(m.fee_expire_date);
                            const row = document.querySelector(`#club-${renewState.clubID} tbody tr[data-userid="${m.userID}"]`);
                            if (row) {
                                row.dataset.expire = newExpire; row.dataset.status = 'Hoạt động';
                                row.cells[6].innerHTML = `<span class="text-blue-600 font-semibold">${newExpire}</span>`;
                                row.cells[7].innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600"><span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Hoạt động</span>`;
                            }
                            const mCard = document.querySelector(`#club-${renewState.clubID} .m-member-card[data-userid="${m.userID}"]`);
                            if (mCard) {
                                mCard.dataset.expire = newExpire; mCard.dataset.status = 'Hoạt động';
                                const badge = mCard.querySelector('.m-member-badge');
                                if (badge) { badge.className = 'm-member-badge active'; badge.innerText = 'Hoạt động'; }
                            }
                        });
                    }
                    toggleRenewMode(renewState.clubID);
                })
                .catch(() => alert('Lỗi server'));
        }

        function closeRenewPanel() { closeAllPanels(); }

        let _renewSheetClubID = null;
        function toggleRenewMenuMobile(clubID) {
            _renewSheetClubID = clubID;
            const sheet = document.getElementById('renew-bottom-sheet');
            sheet.classList.remove('hidden'); sheet.classList.add('flex');
        }
        function closeRenewMenuMobile() {
            const sheet = document.getElementById('renew-bottom-sheet');
            sheet.classList.add('hidden'); sheet.classList.remove('flex');
        }
        function selectAllRenewSheet() { if (_renewSheetClubID) selectAllRenew(_renewSheetClubID); closeRenewMenuMobile(); }
        function renewSelectedSheet() { if (_renewSheetClubID) renewSelected(_renewSheetClubID); closeRenewMenuMobile(); }
        function removeSelectedRenewSheet() { if (_renewSheetClubID) removeSelectedRenew(_renewSheetClubID); closeRenewMenuMobile(); }
        function cancelRenewModeSheet() { closeRenewMenuMobile(); if (_renewSheetClubID) toggleRenewMode(_renewSheetClubID); }

        function quickRenewMember(clubID, userID, name) {
            const days = parseInt(prompt(`Gia hạn cho: ${name}\nNhập số ngày gia hạn:`, '1'));
            if (!days || days < 1) return;
            fetch('renew_members.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, users: [String(userID)], days })
            })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) { alert(d.message || 'Lỗi'); return; }
                    alert(`Đã gia hạn ${days} ngày cho ${name}`);
                    if (d.members?.[0]) {
                        const newExpire = formatDate(d.members[0].fee_expire_date);
                        const row = document.querySelector(`#club-${clubID} tbody tr[data-userid="${userID}"]`);
                        if (row) {
                            row.dataset.expire = newExpire; row.dataset.status = 'Hoạt động';
                            row.cells[6].innerHTML = `<span class="text-blue-600 font-semibold">${newExpire}</span>`;
                            row.cells[7].innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600"><span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Hoạt động</span>`;
                        }
                        const mCard = document.querySelector(`#club-${clubID} .m-member-card[data-userid="${userID}"]`);
                        if (mCard) {
                            mCard.dataset.expire = newExpire; mCard.dataset.status = 'Hoạt động';
                            const badge = mCard.querySelector('.m-member-badge');
                            if (badge) { badge.className = 'm-member-badge active'; badge.innerText = 'Hoạt động'; }
                        }
                    }
                })
                .catch(() => alert('Lỗi server'));
        }

        /* ══════════════════════════════════════
           MODAL SỬA CLB
        ══════════════════════════════════════ */
        function openEditModal(clubID, clubName, monthlyFee) {
            document.getElementById('edit-club-id').value = clubID;
            document.getElementById('edit-club-name').value = clubName;
            document.getElementById('edit-club-fee').value = monthlyFee;
            const modal = document.getElementById('edit-club-modal');
            modal.classList.remove('hidden'); modal.classList.add('flex');
        }
        function closeEditModal() {
            const modal = document.getElementById('edit-club-modal');
            modal.classList.add('hidden'); modal.classList.remove('flex');
        }

        document.getElementById('edit-club-form').addEventListener('submit', function (e) {
            e.preventDefault();
            const clubID = document.getElementById('edit-club-id').value;
            const club_name = document.getElementById('edit-club-name').value.trim();
            const monthly_fee = parseInt(document.getElementById('edit-club-fee').value) || 0;
            if (!club_name) { alert('Tên câu lạc bộ không được rỗng'); return; }
            fetch('../manager_sport/update_club.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, club_name, monthly_fee })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.message || 'Lỗi cập nhật'); return; }
                    alert('Cập nhật thành công');
                    closeEditModal();
                    const card = document.getElementById('club-' + clubID);
                    if (!card) return;
                    card.querySelector('.club-name-text').textContent = club_name;
                    const feeEl = card.querySelector('.club-fee-text');
                    if (feeEl) feeEl.innerHTML = monthly_fee > 0
                        ? monthly_fee.toLocaleString('vi-VN') + ' đ/tháng'
                        : '<span class="text-green-500 text-xs font-semibold">Miễn phí</span>';
                    const editBtn = card.querySelector('.edit-club-btn');
                    if (editBtn) editBtn.setAttribute('onclick',
                        `event.stopPropagation(); openEditModal(${clubID}, '${club_name.replace(/'/g, "\\'")}', ${monthly_fee})`);
                })
                .catch(() => alert('Lỗi server'));
        });

        /* ══════════════════════════════════════
           XOÁ CLB
        ══════════════════════════════════════ */
        function deleteClub(clubID) {
            if (!confirm('Bạn chắc chắn muốn xóa câu lạc bộ này?')) return;
            fetch('../manager_sport/delete_club.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'clubID=' + clubID
            })
                .then(r => r.json())
                .then(d => { alert(d.message); if (d.success) document.getElementById('club-' + clubID)?.remove(); })
                .catch(() => alert('Lỗi kết nối server'));
        }

        /* ══════════════════════════════════════
           MỞ / ĐÓNG CHI TIẾT CLB
        ══════════════════════════════════════ */
        function openClub(clubId) {
            document.querySelectorAll('.club-card').forEach(card => {
                if (card.id === clubId) {
                    const ab = card.querySelector('.approval-btn');
                    if (ab) { ab.classList.remove('hidden'); ab.classList.add('flex'); }
                    card.querySelector('.club-details').classList.remove('hidden');
                    card.querySelector('.club-header').classList.add('is-open');
                    document.getElementById('page-title').innerHTML =
                        '<span class="md:hidden">Quản lý TV</span><span class="hidden md:inline">Quản lý thành viên</span>';
                    card.querySelector('.club-header').onclick = null;
                    card.querySelector('.club-header').style.cursor = 'default';
                } else {
                    card.classList.add('hidden-club');
                }
            });
            const backBtn = document.getElementById('back-btn');
            backBtn.classList.remove('hidden'); backBtn.classList.add('flex');
            document.getElementById('add-club-btn').classList.add('hidden');
        }

        function showAllClubs() {
            closeHistoryOverlay();
            closeMemberHistory();
            document.querySelectorAll('.club-card').forEach(card => {
                const ab = card.querySelector('.approval-btn');
                if (ab) { ab.classList.add('hidden'); ab.classList.remove('flex'); }
                card.classList.remove('hidden-club');
                card.querySelector('.club-details').classList.add('hidden');
                card.querySelector('.club-header').classList.remove('is-open');
                const id = card.id;
                const header = card.querySelector('.club-header');
                header.onclick = function () { openClub(id); };
                header.style.cursor = 'pointer';
                if (card.classList.contains('renew-mode-active')) {
                    const cID = id.replace('club-', '');
                    toggleRenewMode(cID);
                }
            });
            const backBtn = document.getElementById('back-btn');
            backBtn.classList.add('hidden'); backBtn.classList.remove('flex');
            document.getElementById('add-club-btn').classList.remove('hidden');
            document.getElementById('page-title').innerHTML =
                '<span class="md:hidden">Danh sách CLB</span><span class="hidden md:inline">Danh sách câu lạc bộ</span>';
        }

        function toggleApprovals(id) {
            closeAllPanels();
            document.getElementById(id)?.classList.toggle('hidden');
        }

        /* ══════════════════════════════════════
           THÊM CLB
        ══════════════════════════════════════ */
        document.getElementById('add-club-form').addEventListener('submit', function (e) {
            e.preventDefault();
            fetch('../manager_sport/add_club.php', { method: 'POST', body: new FormData(this) })
                .then(res => res.json())
                .then(data => { alert(data.message); if (data.success) location.reload(); })
                .catch(() => alert('Có lỗi xảy ra'));
        });

        /* ══════════════════════════════════════
           SPORT CRUD
        ══════════════════════════════════════ */
        function addSport() {
            const input = document.getElementById('sport-name');
            const name = input.value.trim();
            if (!name) { alert('Nhập tên môn'); input.focus(); return; }
            fetch('../manager_sport/add_sport.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'sport_name=' + encodeURIComponent(name)
            })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) { alert(d.message); input.value = ''; input.focus(); return; }
                    alert(d.message);
                    const div = document.createElement('div');
                    div.id = 'sport-item-' + d.sportID;
                    div.className = 'flex justify-between items-center bg-slate-50 p-3 rounded-xl border';
                    div.innerHTML = `
                        <span id="sport-name-${d.sportID}" class="text-sm">${name}</span>
                        <div class="flex gap-3">
                            <button onclick="editSport(${d.sportID}, '${name.replace(/'/g, "\\'")}') " class="text-indigo-500 hover:text-indigo-700 transition"><i class="fa fa-pen"></i></button>
                            <button onclick="deleteSport(${d.sportID})" class="text-red-500 hover:text-red-700 transition"><i class="fa fa-trash"></i></button>
                        </div>`;
                    document.getElementById('sport-list').prepend(div);
                    const select = document.querySelector('select[name="sport_id"]');
                    if (select) {
                        const opt = document.createElement('option');
                        opt.value = d.sportID; opt.textContent = name;
                        select.appendChild(opt);
                    }
                    input.value = ''; input.focus();
                })
                .catch(() => alert('Lỗi kết nối server'));
        }

        function deleteSport(id) {
            if (!confirm('Xóa môn thể thao này?')) return;
            fetch('../manager_sport/delete_sport.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'sportID=' + id
            })
                .then(r => r.json())
                .then(d => { alert(d.message); if (d.success) document.getElementById('sport-item-' + id)?.remove(); });
        }

        function editSport(id, oldName) {
            const newName = prompt('Nhập tên môn thể thao mới:', oldName);
            if (newName === null || !newName.trim()) return;
            fetch('../manager_sport/update_sport.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'sportID=' + id + '&sport_name=' + encodeURIComponent(newName)
            })
                .then(r => r.json())
                .then(d => { alert(d.message); if (d.success) document.getElementById('sport-name-' + id).innerText = newName; })
                .catch(() => alert('Lỗi kết nối server'));
        }

        /* ══════════════════════════════════════
           MEMBERS (desktop approve helpers)
        ══════════════════════════════════════ */
        function memberRowHTML(clubID, member) {
            return `
            <td class="p-3 text-center renew-check-col">
                <input type="checkbox" class="renew-check w-4 h-4 accent-blue-500 cursor-pointer"
                    value="${member.userID}" data-name="${member.full_name}" data-club="${clubID}">
            </td>
            <td class="p-3 font-medium">${member.full_name}</td>
            <td class="p-3 text-slate-600">${member.email}</td>
            <td class="p-3 text-slate-600">${member.student_code ?? '—'}</td>
            <td class="p-3 text-center col-join">${formatDate(member.join_date)}</td>
            <td class="p-3 text-center text-slate-400">Chưa đóng</td>
            <td class="p-3 text-center text-red-500 font-semibold">—</td>
            <td class="p-3 text-center col-status"><span class="inline-flex items-center gap-1 text-xs font-semibold text-red-500"><span class="w-1.5 h-1.5 rounded-full bg-red-400 inline-block"></span>Hết hạn</span></td>
            <td class="p-3 text-center col-action">
                <div class="flex justify-center gap-2">
                    <button onclick="payFee(${clubID}, ${member.userID}, this)" class="bg-indigo-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-indigo-700 transition whitespace-nowrap">Đóng phí</button>
                    <button onclick="removeMember(${clubID}, ${member.userID}, this)" class="bg-red-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-red-700 transition">Xoá</button>
                </div>
            </td>
            <td class="p-3 text-center col-renew-action">
                <button onclick="event.stopPropagation(); quickRenewMember(${clubID}, ${member.userID}, '${(member.full_name || '').replace(/'/g, "\\'")}') " class="bg-blue-500 text-white px-3 py-1 rounded-lg text-xs hover:bg-blue-700 transition whitespace-nowrap">Gia hạn</button>
            </td>`;
        }

        function memberCardHTML(clubID, member) {
            return `
            <div class="renew-card-check" onclick="event.stopPropagation(); toggleRenewCardCheck(this)"></div>
            <div class="m-member-avatar"><i class="bi bi-person-fill"></i></div>
            <div class="m-member-info">
                <div class="m-member-name">${member.full_name}</div>
                <div class="m-member-sub">${member.student_code || member.email}</div>
            </div>
            <span class="m-member-badge expired">Hết hạn</span>
            <i class="fa fa-chevron-right text-slate-300 text-xs flex-shrink-0 m-chevron"></i>`;
        }

        function _buildNewRow(clubID, member) {
            const row = document.createElement('tr');
            row.className = 'border-b hover:bg-slate-50 transition whitespace-nowrap';
            row.dataset.name = member.full_name;
            row.dataset.email = member.email;
            row.dataset.code = member.student_code ?? '';
            row.dataset.join = formatDate(member.join_date);
            row.dataset.feePaid = 'Chưa đóng';
            row.dataset.expire = '—';
            row.dataset.status = 'Hết hạn';
            row.dataset.userid = member.userID;
            row.dataset.clubid = clubID;
            row.innerHTML = memberRowHTML(clubID, member);
            return row;
        }

        function _buildNewCard(clubID, member) {
            const div = document.createElement('div');
            div.className = 'm-member-card';
            div.dataset.name = member.full_name;
            div.dataset.email = member.email;
            div.dataset.code = member.student_code ?? '';
            div.dataset.join = formatDate(member.join_date);
            div.dataset.feePaid = 'Chưa đóng';
            div.dataset.expire = '—';
            div.dataset.status = 'Hết hạn';
            div.dataset.userid = member.userID;
            div.dataset.clubid = clubID;
            div.setAttribute('onclick', 'handleMemberCardClick(this)');
            div.innerHTML = memberCardHTML(clubID, member);
            return div;
        }

        function approveMember(clubID, userID, btn) {
            if (!confirm('Duyệt yêu cầu này?')) return;
            fetch('../manager_sport/approve_member.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userID, clubID })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.error || 'Lỗi duyệt'); return; }
                    btn.closest('.pending-item')?.remove();
                    const tableBody = document.querySelector(`#club-${clubID} .desktop-member-table tbody`);
                    if (tableBody) {
                        const row = _buildNewRow(clubID, data.member);
                        tableBody.querySelector('td[colspan]')?.closest('tr').remove();
                        tableBody.appendChild(row);
                    }
                    const mobileList = document.querySelector(`#club-${clubID} .mobile-member-list`);
                    if (mobileList) {
                        mobileList.querySelector('.text-center')?.remove();
                        mobileList.appendChild(_buildNewCard(clubID, data.member));
                    }
                    updatePendingUI(clubID);
                })
                .catch(err => { console.error(err); alert('Có lỗi xảy ra'); });
        }

        function approveSelected(clubID) {
            const checks = document.querySelectorAll('.approve-check[data-club="' + clubID + '"]:checked');
            if (!checks.length) { alert("Chọn ít nhất 1 người"); return; }
            const users = [...checks].map(c => c.value);
            fetch('../manager_sport/approve_members.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, users })
            })
                .then(r => r.json())
                .then(d => {
                    alert(d.message);
                    if (!d.success) return;
                    const tableBody = document.querySelector(`#club-${clubID} .desktop-member-table tbody`);
                    const mobileList = document.querySelector(`#club-${clubID} .mobile-member-list`);
                    checks.forEach(c => c.closest('.pending-item')?.remove());
                    d.members.forEach(member => {
                        if (tableBody) {
                            tableBody.querySelector('td[colspan]')?.closest('tr').remove();
                            tableBody.appendChild(_buildNewRow(clubID, member));
                        }
                        if (mobileList) {
                            mobileList.querySelector('.text-center')?.remove();
                            mobileList.appendChild(_buildNewCard(clubID, member));
                        }
                    });
                    updatePendingUI(clubID);
                })
                .catch(err => { console.error(err); alert("Lỗi: " + err); });
        }

        function selectAll(clubID) {
            const checks = document.querySelectorAll('.approve-check[data-club="' + clubID + '"]');
            if (!checks.length) return;
            const allChecked = [...checks].every(c => c.checked);
            checks.forEach(c => c.checked = !allChecked);
        }

        function removeMember(clubID, userID, btn) {
            if (!confirm("Bạn chắc chắn muốn xoá thành viên này khỏi CLB?")) return;
            fetch('../manager_sport/remove_member.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, userID })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.message || "Lỗi xoá"); return; }
                    alert("Đã xoá thành viên");
                    btn.closest("tr")?.remove();
                    document.querySelector(`#club-${clubID} .m-member-card[data-userid="${userID}"]`)?.remove();
                })
                .catch(() => alert("Lỗi server"));
        }

        function deleteMemberRequest(clubID, userID, btn) {
            if (!confirm("Từ chối yêu cầu tham gia này?")) return;
            fetch('../manager_sport/reject_member.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, userID })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) { alert(data.message || "Lỗi"); return; }
                    alert("Đã từ chối yêu cầu");
                    btn.closest('.pending-item')?.remove();
                    updatePendingUI(clubID);
                })
                .catch(() => alert("Lỗi server"));
        }

        function deleteSelected(clubID) {
            const checks = document.querySelectorAll('.approve-check[data-club="' + clubID + '"]:checked');
            if (!checks.length) { alert("Chọn ít nhất 1 người"); return; }
            if (!confirm("Bạn chắc chắn muốn từ chối các yêu cầu đã chọn?")) return;
            const users = [...checks].map(c => c.value);
            fetch('../manager_sport/reject_members.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clubID, users })
            })
                .then(r => r.json())
                .then(d => {
                    alert(d.message);
                    if (!d.success) return;
                    checks.forEach(c => c.closest('.pending-item')?.remove());
                    updatePendingUI(clubID);
                })
                .catch(() => alert("Lỗi server"));
        }

        /* ══════════════════════════════════════
           UTILS
        ══════════════════════════════════════ */
        function formatDate(dateStr) {
            if (!dateStr) return '—';
            return new Date(dateStr).toLocaleDateString('vi-VN');
        }

        function formatMoney(n) {
            return Number(n).toLocaleString('vi-VN') + ' đ';
        }

        function updatePendingUI(clubID) {
            const club = document.getElementById('club-' + clubID);
            if (!club) return;
            const count = club.querySelectorAll('.pending-item').length;
            const pendingCountEl = club.querySelector('.pending-count');
            const badgeEl = club.querySelector('.pending-badge');
            const headerCountEl = club.querySelector('.header-pending-count');
            if (pendingCountEl) pendingCountEl.innerText = count;
            if (badgeEl) badgeEl.innerText = count;
            if (headerCountEl) headerCountEl.innerText = count;
            if (count === 0) club.querySelector('#approvals-' + clubID)?.classList.add('hidden');
        }

        /* ══════════════════════════════════════
           SEARCH
        ══════════════════════════════════════ */
        document.addEventListener('input', function (e) {
            if (!e.target.classList.contains('member-search')) return;
            const keyword = e.target.value.toLowerCase();
            const clubCard = e.target.closest('.club-card');
            clubCard.querySelectorAll('.desktop-member-table tbody tr').forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
            });
            clubCard.querySelectorAll('.m-member-card').forEach(card => {
                const text = (card.dataset.name + card.dataset.code + card.dataset.email).toLowerCase();
                card.style.display = text.includes(keyword) ? '' : 'none';
            });
        });

        /* ══════════════════════════════════════
           KEYBOARD ESC
        ══════════════════════════════════════ */
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            closeAllPanels();
            closeEditModal();
            closeMemberDetail();
            closeHistoryOverlay();
            closeLogDetail();
            closeMemberHistory();
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (overlay) {
                overlay.classList.toggle('opacity-0');
                overlay.classList.toggle('pointer-events-none');
            }
        }
    </script>
</body>

</html>
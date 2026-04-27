<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Admin EduSmart')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui']
                },
                colors: {
                    primary: {
                        50: '#eef4ff',
                        100: '#dfe9ff',
                        200: '#bfd3ff',
                        500: '#3b82f6',
                        600: '#2563eb',
                        700: '#1d4ed8',
                        800: '#1e40af',
                        900: '#1e3a8a'
                    }
                }
            }
        }
    };
</script>
<style>
    body {
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui;
        background: #f3f6fd;
    }
    @media (min-width: 768px) {
        html, body.admin-body {
            height: 100%;
        }
        body.admin-body {
            overflow: hidden;
        }
        .admin-layout {
            height: 100vh;
            overflow: hidden;
        }
        .admin-sidebar {
            height: 100vh;
            overflow-y: auto;
        }
        .admin-main {
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
        }
    }
    .sidebar-surface {
        background: linear-gradient(180deg, #11358f 0%, #0e2f80 44%, #0c286f 100%);
    }
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: .75rem;
        border-radius: .9rem;
        padding: .72rem .82rem;
        font-size: .95rem;
        font-weight: 600;
        color: #d9e8ff;
        transition: .18s ease;
    }
    .sidebar-link:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }
    .sidebar-link.active {
        background: #ffffff;
        color: #1746ad;
        box-shadow: 0 10px 24px -18px rgba(2, 20, 80, .8);
    }
    .panel {
        border-radius: 16px;
        border: 1px solid #e6edf8;
        background: #fff;
        box-shadow: 0 16px 36px -28px rgba(19, 46, 112, .35);
    }
    .panel-soft {
        border-radius: 14px;
        border: 1px solid #e7edf9;
        background: #fff;
        box-shadow: 0 12px 30px -25px rgba(19, 46, 112, .32);
    }
    .metric-card {
        border-radius: 14px;
        border: 1px solid #e8edf8;
        background: #fff;
        box-shadow: 0 14px 26px -24px rgba(15, 31, 73, .35);
    }
    .section-title {
        font-size: 1.02rem;
        font-weight: 800;
        color: #1e293b;
        letter-spacing: -.01em;
    }
    .es-table th {
        font-size: 11px;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 700;
    }
    .es-table tbody tr:hover {
        background: #f8fbff;
    }
    .es-input {
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: .55rem .75rem;
        width: 100%;
        font-size: .875rem;
        color: #1e293b;
        background: #fff;
    }
    .es-input:focus {
        outline: none;
        border-color: #60a5fa;
        box-shadow: 0 0 0 3px rgba(59,130,246,.15);
    }
    .btn-primary-modern {
        border-radius: 12px;
        padding: .55rem .95rem;
        font-size: .82rem;
        font-weight: 700;
        color: #fff;
        background: linear-gradient(135deg, #1d4ed8, #2563eb 50%, #0ea5e9);
        box-shadow: 0 14px 24px -14px rgba(37,99,235,.85);
        transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
    }
    .btn-primary-modern:hover {
        transform: translateY(-1px);
        filter: saturate(1.05);
        box-shadow: 0 18px 28px -14px rgba(37,99,235,.85);
    }
    .btn-ghost-modern {
        border-radius: 12px;
        border: 1px solid #dbeafe;
        background: #fff;
        color: #1e40af;
        padding: .5rem .85rem;
        font-size: .8rem;
        font-weight: 700;
    }
    .btn-ghost-modern:hover {
        background: #eff6ff;
    }
    .badge-modern {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        border-radius: 999px;
        padding: .25rem .65rem;
        font-size: 11px;
        font-weight: 700;
    }
</style>
</head>
@php
    $user = auth()->user();
    $name = $user?->name ?? 'Admin EduSmart';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $adminNotifications = collect();
    $adminUnreadCount = 0;

    if ($user && \Illuminate\Support\Facades\Schema::hasTable('notifications')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_type')) {
        try {
            $adminNotifications = $user->notifications()->latest()->take(8)->get();
            $adminUnreadCount = $user->unreadNotifications()->count();
        } catch (\Throwable $e) {
            $adminNotifications = collect();
            $adminUnreadCount = 0;
        }
    }
@endphp
<body class="admin-body text-slate-800">
<div class="admin-layout min-h-screen md:flex">
    <div id="mobile-overlay" class="fixed inset-0 z-30 hidden bg-slate-900/45 md:hidden"></div>

    <aside id="admin-sidebar" class="admin-sidebar sidebar-surface fixed inset-y-0 left-0 z-40 w-72 -translate-x-full border-r border-white/10 p-5 text-white shadow-2xl transition-transform duration-300 md:sticky md:top-0 md:translate-x-0 md:shadow-none md:flex-shrink-0">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/12">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v11.494m-5.247-8.247h10.494M4.5 6.75l7.5-3 7.5 3v10.5l-7.5 3-7.5-3V6.75z" />
                </svg>
            </span>
            <div>
                <p class="text-[1.4rem] font-extrabold tracking-tight">EduSmart</p>
                <p class="text-xs text-blue-200">Admin Workspace</p>
            </div>
        </div>

        <div class="mt-6 rounded-2xl border border-white/20 bg-gradient-to-r from-white/14 to-white/8 px-4 py-3">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-sm font-bold text-primary-700">{{ $initial ?: 'A' }}</span>
                <div>
                    <p class="text-sm font-bold leading-tight">{{ $name }}</p>
                    <p class="text-xs text-blue-200">Administrator</p>
                </div>
            </div>
            <p class="mt-2 text-xs text-emerald-200">Online</p>
        </div>

        <nav class="mt-6 space-y-1.5">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-9 9 9M4.5 10.5V21h15V10.5" /></svg>
                Dashboard
            </a>
            <a href="{{ route('admin.siswa') }}" class="sidebar-link {{ request()->routeIs('admin.siswa*') ? 'active' : '' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-1a4 4 0 00-5-3.87M9 20H2v-1a4 4 0 015-3.87m10-4.63a4 4 0 11-8 0 4 4 0 018 0zM7 10a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                Data Siswa
            </a>
            <a href="{{ route('admin.pengajar') }}" class="sidebar-link {{ request()->routeIs('admin.pengajar*') ? 'active' : '' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6m0-6L5.84 10.58M18.16 10.58L12 14" /></svg>
                Data Pengajar
            </a>
            <a href="{{ route('admin.mapel') }}" class="sidebar-link {{ request()->routeIs('admin.mapel*') ? 'active' : '' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v11.494m-5.247-8.247h10.494M4.5 6.75l7.5-3 7.5 3v10.5l-7.5 3-7.5-3V6.75z" /></svg>
                Mata Pelajaran
            </a>
            <a href="{{ route('admin.pembayaran') }}" class="sidebar-link {{ request()->routeIs('admin.pembayaran*') ? 'active' : '' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a5 5 0 00-10 0v2m-2 0h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2v-8a2 2 0 012-2z" /></svg>
                Pembayaran
            </a>
        </nav>

        <a href="{{ route('home') }}" class="mt-10 inline-flex items-center gap-2 rounded-xl border border-white/25 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1" /></svg>
            Logout
        </a>
    </aside>

    <div class="admin-main flex-1 min-w-0">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-[#f9fbff]/95 backdrop-blur">
            <div class="mx-auto flex max-w-[1400px] items-center justify-between px-4 py-3 md:px-6">
                <div class="flex items-center gap-3">
                    <button id="sidebar-toggle" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 md:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                    <h1 class="text-[1.7rem] font-extrabold tracking-tight text-slate-800">@yield('admin_title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3 text-slate-600">
                    <details class="relative">
                        <summary class="relative inline-flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full border border-slate-200 bg-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V4a2 2 0 10-4 0v1.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" /></svg>
                            @if ($adminUnreadCount > 0)
                                <span class="absolute -right-0.5 -top-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-blue-600 px-1 text-[10px] font-bold text-white">{{ $adminUnreadCount > 99 ? '99+' : $adminUnreadCount }}</span>
                            @endif
                        </summary>
                        <div class="absolute right-0 z-40 mt-2 w-[360px] rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                            <div class="flex items-center justify-between px-2 py-2">
                                <p class="text-sm font-bold text-slate-700">Notifikasi</p>
                                @if ($adminUnreadCount > 0)
                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">{{ $adminUnreadCount }} belum dibaca</span>
                                @endif
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                @forelse ($adminNotifications as $notification)
                                    @php
                                        $data = $notification->data ?? [];
                                        $title = $data['title'] ?? 'Notifikasi';
                                        $message = $data['message'] ?? '';
                                        $actionUrl = $data['action_url'] ?? null;
                                        $actionText = $data['action_text'] ?? null;
                                    @endphp
                                    <div class="rounded-lg px-2 py-2 {{ $notification->read_at ? '' : 'bg-blue-50/70' }}">
                                        <p class="text-sm font-semibold text-slate-800">{{ $title }}</p>
                                        <p class="mt-0.5 text-xs text-slate-600">{{ $message }}</p>
                                        <div class="mt-2 flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-400">{{ optional($notification->created_at)->diffForHumans() }}</span>
                                            <div class="flex items-center gap-2">
                                                @if ($actionUrl && $actionText)
                                                    <a href="{{ $actionUrl }}" class="rounded-md border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">{{ $actionText }}</a>
                                                @endif
                                                @if (!$notification->read_at)
                                                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-md border border-primary-200 bg-primary-50 px-2 py-1 text-[11px] font-semibold text-primary-700 hover:bg-primary-100">Tandai dibaca</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-2 py-3 text-sm text-slate-500">Belum ada notifikasi.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>
                    <div class="hidden items-center gap-2 md:flex">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">{{ $initial ?: 'A' }}</span>
                        <span class="text-sm font-semibold">{{ $name }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-[1400px] px-4 py-5 md:px-6 md:py-6">
            @yield('content')
        </main>
    </div>
</div>

<script>
    const sidebar = document.getElementById('admin-sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    const overlay = document.getElementById('mobile-overlay');
    if (toggle && sidebar && overlay) {
        const openSidebar = () => {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
        };
        const closeSidebar = () => {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        };
        toggle.addEventListener('click', () => {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            if (isClosed) openSidebar();
            else closeSidebar();
        });
        overlay.addEventListener('click', closeSidebar);
    }
</script>
@stack('scripts')
</body>
</html>

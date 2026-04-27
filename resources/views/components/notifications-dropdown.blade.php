@php
    $user = auth()->user();
    $notifications = collect();
    $unreadCount = 0;
    if ($user && \Illuminate\Support\Facades\Schema::hasTable('notifications')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_type')) {
        try {
            $notifications = $user->notifications()->latest()->take(5)->get();
            $unreadCount = $user->unreadNotifications()->count();
        } catch (\Throwable $e) {
            $notifications = collect();
            $unreadCount = 0;
        }
    }
@endphp

<div class="dropdown">
    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-bell"></i>
        @if ($unreadCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                {{ $unreadCount }}
            </span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 320px;">
        <h6 class="dropdown-header">Notifikasi</h6>
        @forelse ($notifications as $notification)
            @php
                $data = $notification->data ?? [];
                $title = $data['title'] ?? 'Notifikasi';
                $message = $data['message'] ?? '';
                $actionUrl = $data['action_url'] ?? null;
                $actionText = $data['action_text'] ?? null;
            @endphp
            <div class="dropdown-item d-flex flex-column gap-1 {{ $notification->read_at ? '' : 'fw-semibold' }}">
                <span>{{ $title }}</span>
                <small class="text-muted">{{ $message }}</small>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                    <div class="d-flex gap-2 align-items-center">
                        @if ($actionUrl && $actionText)
                            <a href="{{ $actionUrl }}" class="btn btn-sm btn-outline-secondary">{{ $actionText }}</a>
                        @endif
                        @if (!$notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">Tandai dibaca</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="dropdown-divider"></div>
        @empty
            <div class="dropdown-item text-muted">Belum ada notifikasi.</div>
        @endforelse
    </div>
</div>

@once
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@endonce

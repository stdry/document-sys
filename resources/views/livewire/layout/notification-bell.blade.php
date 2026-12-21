<div class="app-navbar-item ms-2 ms-md-4">
    <div class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-35px h-35px position-relative"
        data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-placement="bottom-end">
        <i class="ki-duotone ki-notification-on fs-2">
            <span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span>
        </i>
        @if ($unreadCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger fs-9">
                {{ $unreadCount }}
            </span>
        @endif
    </div>
    <div class="menu menu-sub menu-sub-dropdown menu-column w-300px w-lg-350px p-4" data-kt-menu="true">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold text-gray-900">Notifications</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="btn btn-link btn-sm p-0">Mark all read</button>
            @endif
        </div>
        <div class="separator mb-3"></div>
        @forelse ($notifications as $n)
            <div class="py-2 border-bottom">
                <div class="fs-7 fw-semibold text-gray-800">{{ $n->data['title'] ?? $n->data['message'] ?? 'Notification' }}</div>
                <div class="fs-8 text-muted">{{ optional($n->created_at)->diffForHumans() }}</div>
            </div>
        @empty
            <div class="text-center text-muted fs-7 py-6">No notifications yet.</div>
        @endforelse
    </div>
</div>

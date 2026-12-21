<?php

namespace App\Livewire\Layout;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class NotificationBell extends Component
{
    public $notifications = [];
    public int $unreadCount = 0;

    public function mount(): void
    {
        $this->loadNotifications();
    }

    public function loadNotifications(): void
    {
        $user = Auth::user();
        if (! $user || ! Schema::hasTable('notifications')) {
            $this->notifications = collect();
            $this->unreadCount = 0;
            return;
        }

        $this->notifications = $user->notifications()->latest()->limit(10)->get();
        $this->unreadCount = $user->unreadNotifications()->count();
    }

    public function markAllRead(): void
    {
        $user = Auth::user();
        if ($user && Schema::hasTable('notifications')) {
            $user->unreadNotifications->markAsRead();
        }
        $this->loadNotifications();
    }

    public function render()
    {
        return view('livewire.layout.notification-bell');
    }
}

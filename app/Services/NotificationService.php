<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    /**
     * Create and store a notification for a user related to a shipment.
     */
    public function notify(
        User $user,
        Shipment $shipment,
        string $type,
        string $title,
        string $message
    ): void {
        Notification::create([
            'user_id'     => $user->id,
            'shipment_id' => $shipment->id,
            'type'        => $type,
            'title'       => $title,
            'message'     => $message,
            'is_read'     => false,
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Notification $notification): void
    {
        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Get the count of unread notifications for a user.
     */
    public function getUnreadCount(User $user): int
    {
        return Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();
    }
}

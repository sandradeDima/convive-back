<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * List unread notifications for the authenticated user
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = Notification::forUser($user->id)
            ->unread()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($n) {
                return [
                    'id' => $n->id,
                    'title' => $n->title,
                    'body' => $n->body,
                    'type' => $n->type,
                    'image_url' => $n->image_path ? asset('storage/' . $n->image_path) : null,
                    'data' => $n->data,
                    'created_at' => $n->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'data' => $notifications,
            'unread_count' => $notifications->count(),
        ]);
    }

    /**
     * Count unread notifications
     */
    public function unreadCount(Request $request)
    {
        $count = Notification::forUser($request->user()->id)
            ->unread()
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    /**
     * Mark a single notification as read
     */
    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::forUser($request->user()->id)->findOrFail($id);
        $notification->update(['read_at' => now()]);

        return response()->json(['message' => 'Notificación marcada como leída']);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        Notification::forUser($request->user()->id)
            ->unread()
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Todas las notificaciones marcadas como leídas']);
    }
}

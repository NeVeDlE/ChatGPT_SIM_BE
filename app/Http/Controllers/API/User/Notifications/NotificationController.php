<?php

namespace App\Http\Controllers\API\User\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notes = $request->user()
            ->notifications()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn(DatabaseNotification $notification) => [
                'id' => $notification->id,
                'type' => class_basename($notification->type),
                'data' => $notification->data,
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at->toDateTimeString(),
            ]);
        return response()->json([
            'success' => true,
            'message' => __('responses.success'),
            'data' =>  $notes
        ], Response::HTTP_OK);

    }

    public function markAsRead(Request $request, $id)
    {
        $note = $request->user()->notifications()->findOrFail($id);
        $note->markAsRead();
        return response()->json([
            'success' => true,
            'message' => __('responses.success'),
            'data' =>  null
        ], Response::HTTP_OK);
    }

    public function markAsUnread(Request $request, $id)
    {
        $note = $request->user()->notifications()->findOrFail($id);
        $note->update(['read_at' => null]);
        return response()->json([
            'success' => true,
            'message' => __('responses.success'),
            'data' =>  null
        ], Response::HTTP_OK);
    }
    public function markAllAsRead(Request $request)
    {
        $request->user()
            ->unreadNotifications
            ->markAsRead();

        return response()->json([
            'success' => true,
            'message' => __('responses.success'),
            'data'    => null,
        ], Response::HTTP_OK);
    }
}

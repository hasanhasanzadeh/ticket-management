<?php

namespace App\Modules\Notification\Presentation\Http\Controllers;

use App\Modules\Notification\Presentation\Http\Resources\NotificationResource;
use App\Shared\Http\PaginatedApiData;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $data = PaginatedApiData::from(NotificationResource::collection($notifications), $request);
        $data['unread_count'] = $request->user()->unreadNotifications()->count();

        return ApiResponse::success(
            $data,
            'Notifications retrieved successfully.',
        );
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return ApiResponse::success(new NotificationResource($notification), 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return ApiResponse::success(message: 'All notifications marked as read.');
    }
}

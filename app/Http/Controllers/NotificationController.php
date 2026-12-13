<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark the branch notification feed as read for the current session.
     * The bell badge counts anything newer than this timestamp.
     */
    public function markRead(Request $request)
    {
        $request->session()->put('notifications_read_at', now()->toIso8601String());

        return back();
    }

    /**
     * Clear every notification currently in the authenticated user's feed.
     *
     * The feed is generated from branch activity, so there are no per-notice
     * rows to delete. Instead we stamp the user's own "cleared at" watermark:
     * everything at or before this moment disappears from their bell, while
     * other users (and other branches) keep their own feed untouched. This is
     * persisted on the user row so it survives a full page reload.
     */
    public function clearAll(Request $request)
    {
        $user = $request->user();
        $clearedAt = now();

        $user->forceFill(['notifications_cleared_at' => $clearedAt])->save();

        // Also treat the feed as read so the badge resets immediately, even
        // before the next page render recomputes the unread count.
        $request->session()->put('notifications_read_at', $clearedAt->toIso8601String());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'All notifications cleared.');
    }
}

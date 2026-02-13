<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use App\Models\Chat;


/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/
Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    $conv = \App\Models\Conversation::find($conversationId);

    if (! $conv) return false;

    // المستخدمين المشاركين في المحادثة أو الأدمن فقط
    return $conv->users->contains($user->id) || $user->type === 'admin';
});

<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSentEvent;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{

    // ChatController.php
    public function listOfficers()
    {
        return response()->json([
            'officers' => User::where('type', 'officer')
                ->select('id', 'name')
                ->get()
        ]);
    }

    public function createConversation(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        $me = $request->user();
        $otherId = $request->user_id;

        // if private, try find existing conversation with exactly these two users
        $conv = Conversation::where('type','private')
            ->whereHas('users', fn($q) => $q->where('user_id', $me->id))
            ->whereHas('users', fn($q) => $q->where('user_id', $otherId))
            ->first();

        if (!$conv) {
            $conv = Conversation::create(['type' => 'private']);
            $conv->users()->attach([$me->id, $otherId]);
        }

        return response()->json($conv->load('users'));
    }

    public function listConversations(Request $request)
    {
        $user = $request->user();
        $convs = $user->conversations()->withCount(['messages as unread_count' => function($q) use ($user){
            $q->whereNull('read_at')->where('user_id','!=',$user->id);
        }])->with('users')->latest('conversations.updated_at')->get();

        return response()->json($convs);
    }

    public function getConversation(Request $request, $id)
    {
        $user = $request->user();
        $conv = Conversation::with(['users','messages.user'])->findOrFail($id);

        // authorization: participant or admin
        if (! $conv->users->contains($user->id) && $user->type !== 'admin') {
            return response()->json(['message'=>'Not allowed'],403);
        }

        // paginate messages
        $messages = $conv->messages()->with('user')->paginate(30);
        return response()->json(['conversation'=>$conv,'messages'=>$messages]);
    }

    public function sendMessage(Request $request, $id)
    {
        $request->validate([
            'content' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120'
        ]);

        $conv = Conversation::findOrFail($id);
        $user = $request->user();

        // auth
        $isParticipant = $conv->users()->where('user_id',$user->id)->exists();
        if (!$isParticipant && $user->type !== 'admin') {
            return response()->json(['message'=>'Not allowed'],403);
        }

        $path = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store("conversations/{$conv->id}", 'public');
        }

        $message = Message::create([
            'conversation_id' => $conv->id,
            'user_id' => $user->id,
            'content' => $request->content,
            'attachment_path' => $path,
        ]);

        // broadcast event
        broadcast(new MessageSentEvent($message))->toOthers();

        // update conversation updated_at for ordering
        $conv->touch();

        return response()->json(['message'=>$message->load('user')]);
    }

    public function markRead($conversationId)
{
    $user = auth()->user();

    $messages = Message::where('conversation_id', $conversationId)->get();

    foreach ($messages as $message) {
        DB::table('message_reads')->updateOrInsert(
            [
                'message_id' => $message->id,
                'user_id' => $user->id,
            ],
            ['read_at' => now()]
        );
    }

    return response()->json(['message' => 'Messages marked as read']);
}

    // Admin endpoints
    public function adminListConversations(Request $request)
    {
        $this->authorizeAdmin($request->user());
        $convs = Conversation::with('users','messages')->paginate(50);
        return response()->json($convs);
    }

    protected function authorizeAdmin($user) {
        if ($user->type !== 'admin') abort(403);
    }
}
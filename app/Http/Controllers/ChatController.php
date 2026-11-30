<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // 1. Loads the chat UI and dynamic contacts based on role
    public function index()
    {
        $user = Auth::user();
        $contacts = collect();

        if ($user->role === 'student') {
            if ($user->supervisor_id) {
                $supervisor = User::find($user->supervisor_id);
                if ($supervisor) {
                    $contacts->push($supervisor);
                }
            }
            $admin = User::where('role', 'admin')->first();
            if ($admin) {
                $contacts->push($admin);
            }
        } elseif ($user->role === 'lecturer') {
            $contacts = User::where('role', 'student')
                            ->where('supervisor_id', $user->id)
                            ->get();
        } else {
            $contacts = User::where('id', '!=', $user->id)->get();
        }

        return view('chat.index', compact('contacts'));
    }

    // 2. Fetch specific conversation history
    public function fetchMessages($user_id)
    {
        // Automatically mark unread messages from this user as read when you open the chat!
        DirectMessage::where('sender_id', $user_id)
                    ->where('receiver_id', Auth::id())
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

        // Pull the chat history between you and this specific user
        $messages = DirectMessage::where(function($query) use ($user_id) {
            $query->where('sender_id', Auth::id())->where('receiver_id', $user_id);
        })->orWhere(function($query) use ($user_id) {
            $query->where('sender_id', $user_id)->where('receiver_id', Auth::id());
        })->orderBy('created_at', 'asc')->get();

        return response()->json($messages);
    }

    // 3. Save a new message to the database
    public function sendMessage(Request $request)
    {
        $message = DirectMessage::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        return response()->json($message);
    }

    // 4. Fetch the number for the red notification badge
    public function getUnreadCount()
    {
        $count = DirectMessage::where('receiver_id', Auth::id())
                            ->where('is_read', false)
                            ->count();
        return response()->json(['count' => $count]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ContactController extends Controller
{
    public function send(Request $request)
    {
        if (RateLimiter::tooManyAttempts('contact:'.($request->ip()), 5)) {
            return back()->with('error', 'You are sending messages too quickly. Please wait a moment and try again.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        RateLimiter::hit('contact:'.($request->ip()), 300);

        try {
            $message = ContactMessage::create($request->only(['name', 'email', 'subject', 'message']));

            NotificationService::notifyAdmins(
                'New Contact Message: '.e($message->subject),
                e($message->name).' ('.e($message->email).') sent: '.e($message->message),
                'contact_message',
                $message->id
            );
        } catch (\Exception $e) {
            \Log::warning('Failed to save contact message: '.$e->getMessage());

            return back()->with('error', 'Failed to send your message. Please try again later.');
        }

        return back()->with('success', 'Thank you for your message! We will get back to you soon.');
    }
}

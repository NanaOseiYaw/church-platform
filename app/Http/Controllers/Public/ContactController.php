<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\ContactFormMail;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function index(): Response
    {
        $church = app('church');

        return Inertia::render('Public/Contact', [
            'address'      => $church?->address       ?? config('church.address'),
            'phone'        => $church?->phone          ?? config('church.phone'),
            'email'        => $church?->email          ?? config('church.email'),
            'serviceTimes' => \App\Support\ServiceTimes::forDisplay($church?->service_times ?? config('church.service_times')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $church    = app('church');
        $recipient = $church?->email ?? config('church.email', env('MAIL_FROM_ADDRESS', 'hello@example.org'));

        try {
            Mail::to($recipient)->send(new ContactFormMail($validated));
        } catch (\Throwable) {
            // Visitors never see a 500. The log line names no visitor details
            // (data minimisation); admins should check the MAIL_* env vars.
            logger()->error('ContactFormMail failed to send');

            // The message is not stored anywhere else, so say plainly that it was
            // not delivered instead of thanking the visitor for a lost message.
            return back()->with('error', 'Your message could not be sent right now. Please try again later, or email us directly.');
        }

        return back()->with('success', 'Thank you for your message. We will be in touch soon.');
    }
}

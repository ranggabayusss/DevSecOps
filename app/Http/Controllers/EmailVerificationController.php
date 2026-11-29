<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();

            ActivityLogger::record(
                'auth.email_verified',
                'Alamat email berhasil diverifikasi.',
                $request->user()->id
            );
        }

        return redirect()->route('dashboard')->with('status', 'Email berhasil diverifikasi.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        ActivityLogger::record(
            'auth.email_verification_sent',
            'Email verifikasi dikirim ulang.',
            $request->user()->id
        );

        return back()->with('status', 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\CharityMagicLinkMail;
use App\Rules\AllowedCharityEmailDomain;
use App\Services\CharityMagicLinkService;
use App\Services\CharitySessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CharityMagicLoginController extends Controller
{
    public function show(Request $request, CharitySessionService $charitySession): View
    {
        return view('charity.auth.login', [
            'activeEmail' => $charitySession->activeEmail($request),
        ]);
    }

    public function sendLink(Request $request, CharityMagicLinkService $magicLink): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', new AllowedCharityEmailDomain],
        ]);

        $token = $magicLink->issueToken($validated['email']);
        $url = $magicLink->createSignedUrl($validated['email'], $token);

        Mail::to($validated['email'])->send(new CharityMagicLinkMail($url));

        return redirect()
            ->route('charity.login')
            ->with('status', 'Als het e-mailadres is toegestaan, hebben we een inloglink verstuurd.');
    }

    public function verify(
        Request $request,
        CharityMagicLinkService $magicLink,
        CharitySessionService $charitySession,
    ): RedirectResponse|Response {
        $email = $request->query('email');
        $token = $request->query('token');

        if (! is_string($email) || ! is_string($token) || ! $charitySession->isAllowedEmail($email) || ! $magicLink->consumeToken($email, $token)) {
            abort(403, 'Deze inloglink is ongeldig of verlopen.');
        }

        // Only disclose membership eligibility after the person proves they can open the email.
        if (! $charitySession->canSignIn($email)) {
            return response()->view('charity.auth.no-access', [], 403)
                ->header('Referrer-Policy', 'no-referrer')
                ->header('Cache-Control', 'no-store');
        }

        // Keep this identity separate from the ordinary Zijpalm authentication guard.
        $request->session()->regenerate(true);
        // Regenerating the session ID does not clear the previous payer details.
        $request->session()->forget(CharitySessionService::PAYMENT_DEBTOR_SESSION_KEY);
        $request->session()->put('charity_magic', [
            'email' => mb_strtolower(trim($email)),
            'expires_at' => now()->addHours(24)->timestamp,
        ]);

        return redirect()
            ->route('charity.login')
            ->with('status', 'Je bent ingelogd voor Lief & Leed.');
    }

    public function confirm(Request $request): Response
    {
        // Mail scanners can follow the link without using up the token.
        return response()->view('charity.auth.confirm', [
            'confirmUrl' => $request->fullUrl(),
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): RedirectResponse
    {
        // Leave any ordinary Zijpalm login in place.
        $request->session()->forget([
            'charity_magic',
            CharitySessionService::PAYMENT_DEBTOR_SESSION_KEY,
        ]);
        $request->session()->regenerate(true);

        return redirect()
            ->route('charity.login')
            ->with('status', 'Je bent uitgelogd bij Lief & Leed.');
    }
}

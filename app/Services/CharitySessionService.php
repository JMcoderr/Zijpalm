<?php

namespace App\Services;

use App\Models\CharityAdmin;
use App\Models\CharityMember;
use App\Rules\AllowedCharityEmailDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CharitySessionService
{
    public const PAYMENT_DEBTOR_SESSION_KEY = 'charity_payment_debtor';

    public function activeEmail(Request $request): ?string
    {
        // Recheck the domain and expiry on every protected page.
        $charitySession = $request->session()->get('charity_magic');

        if (
            ! is_array($charitySession)
            || ! is_string($charitySession['email'] ?? null)
            || ! $this->isAllowedEmail($charitySession['email'])
            || ! is_numeric($charitySession['expires_at'] ?? null)
            || (int) $charitySession['expires_at'] <= now()->timestamp
        ) {
            $request->session()->forget([
                'charity_magic',
                self::PAYMENT_DEBTOR_SESSION_KEY,
            ]);

            return null;
        }

        return mb_strtolower(trim($charitySession['email']));
    }

    public function isAllowedEmail(string $email): bool
    {
        return Validator::make(['email' => $email], [
            'email' => ['required', new AllowedCharityEmailDomain],
        ])->passes();
    }

    public function canSignIn(string $email): bool
    {
        $email = mb_strtolower(trim($email));

        return CharityAdmin::query()->where('employee', $email)->exists()
            || CharityMember::query()->availableForRequests()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->exists();
    }
}

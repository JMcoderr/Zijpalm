<?php
// This file is part of the app logic and has a short comment so it is easier to read.


namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $resetSuccess = false;

    public string $resetSuccessMessage = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = mb_strtolower(trim((string) request()->query('email', '')));
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        //BAND-AID FIX FOR SOFTDELETED USERS
        $user = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$this->email])
            ->first();
        $deleted_at = null;
        if ($user?->deleted_at?->lte(now())) {
            $deleted_at = $user->deleted_at;
            $user->restore();
        }

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );
        //BAND-AID FIX FOR SOFTDELETED USERS
        if ($deleted_at) {
            $user->forceFill(['deleted_at' => $deleted_at])->save();
        }

        if ($status != Password::PasswordReset) {
            $this->addError('email', __($status));

            return;
        }

        $this->resetSuccess = true;
        $this->resetSuccessMessage = __("Uw wachtwoord is succesvol gereset. U kunt nu inloggen.");
        Session::flash('status', $this->resetSuccessMessage);
    }
}

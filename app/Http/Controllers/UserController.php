<?php
// This file is part of the app logic and has a short comment so it is easier to read.


namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Models\Content;
use App\Models\User;
use App\UserNotifications;
use App\UserType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403);
        }

        return view('users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'regex:/^\d{8}$/'],
            'type' => ['required', 'in:' . implode(',', array_filter(UserType::toArray(), fn ($type) => $type !== UserType::System->value))],
            'membership_start_date' => ['nullable', 'date'],
            'membership_end_date' => [
                'exclude_unless:type,'.UserType::Stagiair->value,
                'nullable',
                'date_format:Y-m-d',
                'after:today',
                ...($request->filled('membership_start_date') ? ['after:membership_start_date'] : []),
            ],
            'is_admin' => ['sometimes', 'boolean'],
        ], [
            'firstName.required' => 'Vul een voornaam in',
            'lastName.required' => 'Vul een achternaam in',
            'email.required' => 'Vul een e-mailadres in',
            'email.email' => 'Voer een geldig e-mailadres in',
            'email.unique' => 'Dit e-mailadres is al in gebruik',
            'phone.regex' => 'Het telefoonnummer moet uit precies 8 cijfers bestaan',
            'type.required' => 'Kies een gebruikerstype',
            'type.in' => 'Het geselecteerde type is ongeldig',
            'membership_end_date.date_format' => 'Vul een geldige einddatum in',
            'membership_end_date.after' => 'De einddatum moet na vandaag en na de ingangsdatum liggen',
        ]);

        $user = User::create([
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'type' => UserType::from($data['type']),
            'membership_start_date' => $data['membership_start_date'] ?? null,
            'deleted_at' => $data['membership_end_date'] ?? null,
            'password' => Str::random(40),
        ]);

        $user->is_admin = $request->has('is_admin');
        $user->save();

        $status = Password::sendResetLink([
            'email' => $user->email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()->route('user.edit', $user)->with('success', 'Gebruiker is aangemaakt en de resetmail is verstuurd.');
        }

        Log::warning('[UserController] New user created but password reset link failed', [
            'admin_id' => auth()->id(),
            'target_user_id' => $user->id,
            'target_user_email' => $user->email,
            'status' => $status,
        ]);

        return redirect()->route('user.edit', $user)->with('error', 'De gebruiker is aangemaakt, maar de resetmail is niet verstuurd. Verstuur deze opnieuw vanaf het gebruikersprofiel.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        //
    }


     //Show the form for editing the specified resource.
    public function edit(User $user = null)
    {
        // If no user is provided, use the authenticated user
        if ($user === null) {
            $user = auth()->user();
        }

        return view('users.edit', compact('user'));
    }


     // Update the specified resource in storage.
    public function update(UpdateUserRequest $request, User $user)
    {
        $currentUser = auth()->user();

        // Users can update their own notifications, admins can do this for other users too.
        if ($currentUser->is($user) || $currentUser->isAdmin()) {
            // Preserve the saved reports preference now that it is no longer editable.
            $user->notifications &= UserNotifications::REPORTS->value;

            $submittedNotifications = $request->input('notifications', []);

            foreach (UserNotifications::cases() as $case) {
                if ($case !== UserNotifications::REPORTS && array_key_exists($case->name, $submittedNotifications)) {
                    $user->setNotification($case);
                }
            }

            $user->setNotification(UserNotifications::NEW_ACTIVITY);
        }

        // Only admins may update identity fields.
        if ($currentUser->isAdmin()) {
            $user->firstName = $request->input('firstName', $user->firstName);
            $user->lastName = $request->input('lastName', $user->lastName);
            $user->email = $request->input('email', $user->email);
            $user->emailSecondary = $request->input('emailSecondary', $user->emailSecondary);
            $user->emailTertiary = $request->input('emailTertiary', $user->emailTertiary);
        }

        $emailSecondary = $request->input('emailSecondary', $user->emailSecondary);
        $user->emailSecondary = $emailSecondary === '' ? null : $emailSecondary;

        $emailTertiary = $request->input('emailTertiary', $user->emailTertiary);
        $user->emailTertiary = $emailTertiary === '' ? null : $emailTertiary;

        $phone = $request->input('phone', $user->phone);
        $user->phone = $phone === '' ? null : $phone;

        // Only admins can change role/admin state, except for protected system users.
        if ($currentUser->isAdmin() && !$user->isType(UserType::System)) {

            $user->is_admin = $request->has('is_admin');

            if ($request->has('type') && in_array($request->input('type'), UserType::toArray())) {
                $user->type = UserType::from($request->input('type'));
            }

            if ($request->exists('membership_start_date')) {
                $user->membership_start_date = $request->input('membership_start_date');
            }

            $validated = $request->validated();
            if ($user->isType(UserType::Stagiair) && array_key_exists('membership_end_date', $validated)) {
                $user->deleted_at = $validated['membership_end_date'];
            }
        }

        $user->save();

        return redirect()->back()->with('success', 'Het gebruikersprofiel is bijgewerkt.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        //
    }

    /**
     * Show the form for canceling the subscription.
     */
    public function cancelSubscription(User $user = null)
    {
        // If no user is provided, use the authenticated user
        if ($user === null) {
            $user = auth()->user();
        }

        // Choose different page text for employees versus normal members.
        if ($user->isType(UserType::Medewerker)) {
            $content = Content::where('name', 'afmelden-zijpalm-medewerker')->first();
        } else {
            $content = Content::where('name', 'afmelden-zijpalm')->first();
        }

        // Build the right cancel route depending on who is doing the action.
        if (auth()->user()->is($user)) {
            $route = route('settings.processCancel');
        } else {
            $route = route('user.processCancel', $user);
        }

        return view('users.cancel', compact('user', 'content', 'route'));
    }

    /**
     * Process the subscription cancellation.
     */
    public function processCancelSubscription(Request $request, User $user = null)
    {
        // If no user is provided, use the authenticated user
        if ($user === null) {
            $user = auth()->user();
        }

        // Employees and system users must use HRM for cancellation.
        if ($user->isType(UserType::Medewerker) || $user->isType(UserType::System)) {
            return redirect()->back()->withErrors('Je kan je account niet afmelden op deze manier. Meld je af via MijnHRM');
        }

        // Soft-delete the user by setting deleted_at.
        $user->deleted_at = now();
        $user->save();

        // If users cancel themselves, log them out immediately.
        if(auth()->user()->is($user)) {
            // Log the user out
            auth()->logout();
        }
        // Redirect to the home page with a success message
        return redirect()->route('home')->with('success', 'Het account is succesvol afgemeld');
    }

    /**
     * Send a password reset link to the selected user (admin only).
     */
    public function sendPasswordResetLink(User $user)
    {
        $admin = auth()->user();

        if (!$admin || !$admin->isAdmin()) {
            abort(403);
        }

        if (empty($user->email)) {
            Log::warning('[UserController] Password reset link not sent: user has no email', [
                'admin_id' => $admin->id,
                'target_user_id' => $user->id,
            ]);

            return redirect()->back()->withErrors('Deze gebruiker heeft geen e-mailadres. Voeg eerst een e-mailadres toe.');
        }

        $status = Password::sendResetLink([
            'email' => $user->email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            Log::info('[UserController] Password reset link sent by admin', [
                'admin_id' => $admin->id,
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
            ]);

            return redirect()->back()->with('success', 'Resetmail is verstuurd naar de gebruiker.');
        }

        Log::warning('[UserController] Password reset link failed', [
            'admin_id' => $admin->id,
            'target_user_id' => $user->id,
            'target_user_email' => $user->email,
            'status' => $status,
        ]);

        return redirect()->back()->withErrors(__('De resetmail kon niet worden verstuurd. Probeer het opnieuw.'));
    }
}

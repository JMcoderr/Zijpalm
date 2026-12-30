<?php

use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\CustomResetPassword;
use App\UserType;
use App\UserNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps the reports email preference hidden and unchanged when saving a profile', function (bool $reportsEnabled) {
    $user = User::factory()->create();
    $user->notifications = $reportsEnabled ? UserNotifications::REPORTS->value : 0;
    $user->save();

    $this->actingAs($user)->get(route('user.edit', $user))
        ->assertOk()
        ->assertSee('notifications[NEWSLETTER]')
        ->assertDontSee('notifications[REPORTS]');

    $notifications = ['NEWSLETTER' => 'on'];
    if (! $reportsEnabled) {
        $notifications['REPORTS'] = 'on';
    }

    $this->put(route('user.update', $user), ['notifications' => $notifications])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->wantsNotification(UserNotifications::NEWSLETTER))->toBeTrue()
        ->and($user->wantsNotification(UserNotifications::REPORTS))->toBe($reportsEnabled);
})->with([true, false]);

it('prevents regular users from updating their own name and email', function () {
    $user = User::factory()->create([
        'firstName' => 'Jordy',
        'lastName' => 'Meijer',
        'email' => 'jordy@example.com',
        'phone' => '12345678',
    ]);

    $this->actingAs($user)
        ->put(route('user.update', $user), [
            'firstName' => 'Changed',
            'lastName' => 'Name',
            'email' => 'changed@example.com',
            'phone' => '87654321',
            'membership_start_date' => '2026-10-01',
        ])
        ->assertRedirect();

    $user->refresh();

    expect($user->firstName)->toBe('Jordy')
        ->and($user->lastName)->toBe('Meijer')
        ->and($user->email)->toBe('jordy@example.com')
        ->and($user->phone)->toBe('87654321')
        ->and($user->membership_start_date)->toBeNull();
});

it('allows admins to update user name and email', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create([
        'firstName' => 'Jordy',
        'lastName' => 'Meijer',
        'email' => 'jordy@example.com',
    ]);

    $this->actingAs($admin)
        ->put(route('user.update', $user), [
            'firstName' => 'Changed',
            'lastName' => 'Name',
            'email' => 'changed@example.com',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Het gebruikersprofiel is bijgewerkt.');

    $user->refresh();

    expect($user->firstName)->toBe('Changed')
        ->and($user->lastName)->toBe('Name')
        ->and($user->email)->toBe('changed@example.com');
});

it('shows an error when the reset email fails after account creation', function () {
    $admin = User::factory()->admin()->create();

    Password::shouldReceive('sendResetLink')
        ->once()
        ->with(['email' => 'new-user@example.test'])
        ->andReturn(Password::RESET_THROTTLED);

    $response = $this->actingAs($admin)->post(route('user.store'), [
        'firstName' => 'Nieuwe',
        'lastName' => 'Gebruiker',
        'email' => 'new-user@example.test',
        'type' => UserType::Gepensioneerde->value,
        'membership_end_date' => now()->addMonth()->toDateString(),
    ]);

    $user = User::query()->where('email', 'new-user@example.test')->firstOrFail();

    $response
        ->assertRedirect(route('user.edit', $user))
        ->assertSessionHas('error', 'De gebruiker is aangemaakt, maar de resetmail is niet verstuurd. Verstuur deze opnieuw vanaf het gebruikersprofiel.');

    $this->assertDatabaseHas('users', ['email' => 'new-user@example.test', 'deleted_at' => null]);
});

it('lets admins set an intern end date without blocking password setup before that date', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $endsAt = now()->addMonth()->startOfDay();
    $details = [
        'firstName' => 'Nieuwe',
        'lastName' => 'Stagiair',
        'email' => 'intern@example.test',
        'type' => UserType::Stagiair->value,
        'membership_start_date' => now()->toDateString(),
    ];

    $this->actingAs($admin)->get(route('user.create'))->assertSee('membership_end_date');

    $this->post(route('user.store'), $details + ['membership_end_date' => now()->toDateString()])
        ->assertSessionHasErrors('membership_end_date');

    $this->post(route('user.store'), $details + ['membership_end_date' => $endsAt->toDateString()])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Gebruiker is aangemaakt en de resetmail is verstuurd.');

    $intern = User::query()->where('email', $details['email'])->sole();
    expect($intern->deleted_at->eq($endsAt))->toBeTrue();
    $this->get(route('user.edit', $intern))
        ->assertOk()
        ->assertSeeText('Einddatum lidmaatschap')
        ->assertSee('value="'.$endsAt->toDateString().'"', false);
    $resetLink = Notification::sent($intern, CustomResetPassword::class)->sole();

    Livewire::test(ResetPassword::class, ['token' => $resetLink->token])
        ->set('email', $intern->email)
        ->set('password', 'Intern-test-password-2026')
        ->set('password_confirmation', 'Intern-test-password-2026')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertSet('resetSuccess', true);

    $this->travelTo($endsAt);
    expect(User::find($intern->id))->toBeNull();
    expect(User::withTrashed()->find($intern->id))->not->toBeNull();
});

it('allows only admins to change or clear an existing intern end date', function () {
    $admin = User::factory()->admin()->create();
    $intern = User::factory()->create([
        'type' => UserType::Stagiair,
        'membership_start_date' => now()->addDays(2)->toDateString(),
        'deleted_at' => now()->addDays(10)->toDateString(),
    ]);
    $url = route('user.update', $intern);

    $this->actingAs($intern)->put($url, ['membership_end_date' => null])->assertRedirect();
    expect($intern->fresh()->deleted_at?->toDateString())->toBe(now()->addDays(10)->toDateString());

    $this->actingAs($admin)->put($url, ['membership_end_date' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors('membership_end_date');
    $this->put($url, ['membership_end_date' => now()->addDays(20)->toDateString()])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($intern->fresh()->deleted_at?->toDateString())->toBe(now()->addDays(20)->toDateString());

    $this->put($url, ['membership_end_date' => null])->assertRedirect()->assertSessionHasNoErrors();
    expect($intern->fresh()->deleted_at)->toBeNull();
});

it('allows admins to update a user membership start date', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create([
        'type' => 'gepensioneerde',
    ]);

    $this->actingAs($admin)
        ->put(route('user.update', $user), [
            'membership_start_date' => '2026-10-01',
        ])
        ->assertRedirect();

    expect($user->fresh()->membership_start_date->format('Y-m-d'))->toBe('2026-10-01');
});

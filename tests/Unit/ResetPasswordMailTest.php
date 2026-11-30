<?php

use App\Models\Content;
use App\Models\User;
use App\Notifications\CustomResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

it('shows informal wording in the reset password mail', function () {
    $content = new Content([
        'text' => '{"time":1769171792368,"blocks":[{"id":"xnNwYZd4RN","type":"paragraph","data":{"text":"Je ontvangt deze e-mail omdat we een wachtwoordresetaanvraag voor je account hebben ontvangen."}}],"version":"2.31.0-rc.7"}',
    ]);

    $html = view('mail.reset-password', [
        'content' => $content,
        'resetUrl' => 'https://example.com/reset',
        'expire' => 60,
    ])->render();

    expect($html)
        ->toContain('Je ontvangt deze e-mail omdat we een wachtwoordresetaanvraag voor je account hebben ontvangen.')
        ->toContain('Als je geen wachtwoord hebt aangevraagd, hoef je verder niets te doen.')
        ->toContain('in je webbrowser')
        ->not->toContain('U ontvangt deze email omdat we een wachtwoord reset aanvraag hebben ontvangen voor uw account.')
        ->not->toContain('Als u geen wachtwoord heeft aangevraagd hoedt u verder niks te doen.')
        ->not->toContain('in uw web browser');
});

it('uses the configured site for the reset link instead of the incoming host', function () {
    config(['app.url' => 'https://zijpalm.example.test']);
    URL::setRequest(Request::create('http://internal.example.test'));
    Cache::put('email-reset-wachtwoord', new Content);

    $mail = (new CustomResetPassword('test-token', 'member@example.test'))->toMail(new User);

    $url = $mail->viewData['resetUrl'];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

    expect($url)->toStartWith('https://zijpalm.example.test/')
        ->toContain('test-token')
        ->and($query['email'] ?? null)->toBe('member@example.test');
});
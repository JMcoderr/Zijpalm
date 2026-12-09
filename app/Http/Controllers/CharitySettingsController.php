<?php

namespace App\Http\Controllers;

use App\Models\CharitySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CharitySettingsController extends Controller
{
    public function edit(): Response
    {
        return response()
            ->view('charity.settings.index', [
                'participantsLink' => CharitySetting::participantsLink(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'participants_link' => ['required', 'string', 'max:2048', 'url', 'starts_with:https://'],
        ], [
            'participants_link.required' => 'Vul de deelnemerslink in.',
            'participants_link.max' => 'De deelnemerslink mag maximaal 2048 tekens bevatten.',
            'participants_link.url' => 'Vul een geldige HTTPS-link in.',
            'participants_link.starts_with' => 'De deelnemerslink moet met https:// beginnen.',
        ]);

        CharitySetting::updateOrCreate(
            ['name' => CharitySetting::PARTICIPANTS_LINK],
            ['value' => $validated['participants_link']],
        );

        return redirect()
            ->route('charity.settings')
            ->with('status', 'De deelnemerslink is aangepast.');
    }
}

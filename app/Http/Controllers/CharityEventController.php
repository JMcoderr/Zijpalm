<?php

namespace App\Http\Controllers;

use App\Models\CharityEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CharityEventController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new CharityEvent, 'De gelegenheid is toegevoegd.');
    }

    public function update(Request $request, CharityEvent $charityEvent): RedirectResponse
    {
        return $this->save($request, $charityEvent, 'De gelegenheid is aangepast.');
    }

    private function save(Request $request, CharityEvent $event, string $message): RedirectResponse
    {
        $data = $request->validateWithBag('event', [
            'title' => ['required', 'string', 'max:255'],
        ], [
            'title.required' => 'Vul een naam in voor de gelegenheid.',
        ]);

        try {
            $event->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'title' => 'Er bestaat al een gelegenheid met deze naam.',
            ])->errorBag('event');
        }

        return redirect()->route('charity.event-costs.index')->with('status', $message);
    }
}

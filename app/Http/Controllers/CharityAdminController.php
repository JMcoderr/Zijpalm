<?php

namespace App\Http\Controllers;

use App\Models\CharityAdmin;
use App\Rules\AllowedCharityEmailDomain;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CharityAdminController extends Controller
{
    public function index(): Response
    {
        return response()->view('charity.admins.index', [
            'admins' => CharityAdmin::query()->orderBy('employee')->paginate(15),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee' => ['bail', 'required', 'string', 'max:255', new AllowedCharityEmailDomain],
        ]);

        try {
            CharityAdmin::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['employee' => 'Dit e-mailadres heeft al beheerrechten.']);
        }

        return redirect()->route('charity.admins.index')->with('status', 'De beheerder is toegevoegd.');
    }

    public function destroy(CharityAdmin $charityAdmin): RedirectResponse
    {
        // Keep superadmin grants out of the web workflow.
        abort_unless(CharityAdmin::query()->whereKey($charityAdmin->id)->whereNull('super')->delete() === 1, 403);

        return redirect()->route('charity.admins.index')->with('status', 'De beheerrechten zijn ingetrokken.');
    }
}

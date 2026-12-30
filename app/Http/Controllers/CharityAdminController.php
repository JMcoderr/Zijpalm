<?php

namespace App\Http\Controllers;

use App\Models\CharityAdmin;
use App\Models\CharityMember;
use App\Rules\AllowedCharityEmailDomain;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CharityAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['zoek' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['zoek'] ?? '');
        $members = CharityMember::query()->whereNotNull('email')->where('email', '<>', '');
        if ($search !== '') {
            $members->where(function ($query) use ($search): void {
                $query->whereLike('full_name', "%{$search}%")->orWhereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")->orWhere('personnel_number', $search);
            });
        }

        return response()->view('charity.admins.index', [
            'admins' => CharityAdmin::query()->orderBy('employee')->paginate(15),
            'search' => $search,
            'members' => $members->orderBy('full_name')->orderBy('id')->limit(26)->get(['id', 'full_name', 'name', 'email']),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('member_id')) {
            $selection = $request->validate(['member_id' => ['required', 'integer']]);
            $member = CharityMember::query()->find($selection['member_id']);
            if ($member === null || blank($member->email)) {
                throw ValidationException::withMessages(['member_id' => 'Kies een actief lid met een werk-e-mailadres.']);
            }

            Validator::make(['member_id' => $member->email], ['member_id' => [new AllowedCharityEmailDomain]])->validate();
            $data = ['employee' => $member->email];
            $errorField = 'member_id';
        } else {
            $data = $request->validate([
                'employee' => ['bail', 'required', 'string', 'max:255', new AllowedCharityEmailDomain],
            ]);
            $errorField = 'employee';
        }

        try {
            CharityAdmin::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([$errorField => 'Dit e-mailadres heeft al beheerrechten.']);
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

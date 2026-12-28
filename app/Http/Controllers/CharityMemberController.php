<?php

namespace App\Http\Controllers;

use App\Models\CharityMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CharityMemberController extends Controller
{
    private const CSV_COLUMNS = ['full_name', 'email', 'dob', 'years_of_service'];

    public function index(): Response
    {
        return response()->view('charity.members.index', [
            'members' => CharityMember::withTrashed()->orderBy('full_name')->orderBy('id')->paginate(15),
            'member' => new CharityMember,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function edit(CharityMember $charityMember): Response
    {
        return response()->view('charity.members.edit', ['member' => $charityMember])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        CharityMember::create($request->validate($this->rules()));

        return redirect()->route('charity.members.index')->with('status', 'Het lid is toegevoegd.');
    }

    public function update(Request $request, CharityMember $charityMember): RedirectResponse
    {
        $charityMember->update($request->validate($this->rules($charityMember)));

        return redirect()->route('charity.members.index')->with('status', 'Het lid is aangepast.');
    }

    public function archive(CharityMember $charityMember): RedirectResponse
    {
        $charityMember->delete();

        return redirect()->route('charity.members.index')->with('status', 'Het lid is uit dienst gezet. De bestaande aanvraagtermijn blijft gelden.');
    }

    public function restore(CharityMember $charityMember): RedirectResponse
    {
        abort_unless($charityMember->trashed(), 409);
        $charityMember->restore();

        return redirect()->route('charity.members.index')->with('status', 'Het lid is weer actief.');
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('import', [
            'members_file' => ['required', 'file', 'extensions:csv', 'max:512'],
        ]);
        $file = $data['members_file']->openFile();
        $file->setCsvControl(',', '"', '');
        $header = $file->fgetcsv();

        if (is_string($header[0] ?? null) && str_starts_with($header[0], "\xEF\xBB\xBF")) {
            $header[0] = substr($header[0], 3);
        }

        if ($header !== self::CSV_COLUMNS) {
            $this->invalidImport('Gebruik een CSV met deze kolommen: '.implode(', ', self::CSV_COLUMNS).'.');
        }

        $rows = [];
        for ($record = 2; ! $file->eof(); $record++) {
            $row = $file->fgetcsv();
            if ($row === false || $row === [null]) {
                continue;
            }

            if (count($row) !== count(self::CSV_COLUMNS) || ! mb_check_encoding($row, 'UTF-8')) {
                $this->invalidImport("Regel {$record} heeft niet de juiste kolommen of is geen UTF-8.");
            }

            $values = array_map(static fn (string $value): ?string => trim($value) === '' ? null : trim($value), $row);
            $validator = Validator::make(array_combine(self::CSV_COLUMNS, $values), $this->rules());
            if ($validator->fails()) {
                $this->invalidImport("Regel {$record}: ".$validator->errors()->first());
            }

            $rows[] = $validator->validated();
        }

        if ($rows === []) {
            $this->invalidImport('Het CSV-bestand bevat geen leden.');
        }

        // Email is not a unique identifier in the source; an import only adds new rows.
        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                CharityMember::create($row);
            }
        });

        return redirect()->route('charity.members.index')->with('status', count($rows).' leden toegevoegd. Bestaande leden zijn niet gewijzigd.');
    }

    private function invalidImport(string $message): never
    {
        throw ValidationException::withMessages(['members_file' => $message])->errorBag('import');
    }

    private function rules(?CharityMember $member = null): array
    {
        $uniqueNumber = Rule::unique('charity_members', 'personnel_number');
        if ($member !== null) {
            $uniqueNumber->ignore($member);
        }

        return [
            'personnel_number' => ['nullable', 'string', 'max:32', 'regex:/\A[0-9]+\z/', $uniqueNumber],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'dob' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
            'years_of_service' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ];
    }
}

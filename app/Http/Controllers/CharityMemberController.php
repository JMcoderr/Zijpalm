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
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReadException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class CharityMemberController extends Controller
{
    private const CSV_COLUMNS = ['full_name', 'email', 'dob', 'years_of_service'];

    private const EXCEL_COLUMNS = [
        'personnel_number' => 'mdw.',
        'full_name' => 'naam medewerk(st)er',
        'email' => 'mail werk',
        'dob' => 'geboren',
        'years_of_service' => 'in dienst (dienstjr.)',
    ];

    private const EXPORT_COLUMNS = [
        'personnel_number' => 'personeelsnummer',
        'full_name' => 'naam',
        'email' => 'e-mailadres',
        'dob' => 'geboortedatum',
        'years_of_service' => 'datum indiensttreding',
    ];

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
            'members_file' => ['required', 'file', 'extensions:csv,xlsx', 'max:512'],
        ]);

        $upload = $data['members_file'];
        $rows = strtolower($upload->getClientOriginalExtension()) === 'xlsx'
            ? $this->excelRows($upload->getPathname())
            : $this->csvRows($upload->openFile());

        if ($rows === []) {
            $this->invalidImport('Het bestand bevat geen leden.');
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                CharityMember::create($row);
            }
        });

        return redirect()->route('charity.members.index')->with('status', count($rows).' leden toegevoegd. Bestaande leden zijn niet gewijzigd.');
    }

    private function csvRows(\SplFileObject $file): array
    {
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
            $rows[] = $this->validateImportRow($record, array_combine(self::CSV_COLUMNS, $values), $this->rules());
        }

        return $rows;
    }

    private function excelRows(string $path): array
    {
        $reader = new Xlsx;
        $reader->setReadDataOnly(true);

        try {
            $sheets = $reader->listWorksheetInfo($path);
            if ($sheets === [] || $sheets[0]['totalRows'] > 5000 || $sheets[0]['totalColumns'] > 30) {
                $this->invalidImport('Het eerste Excel-tabblad ontbreekt of heeft meer dan 5000 rijen of 30 kolommen.');
            }
            $reader->setLoadSheetsOnly($sheets[0]['worksheetName']);
            $workbook = $reader->load($path);
        } catch (SpreadsheetReadException) {
            $this->invalidImport('Het Excel-bestand kan niet worden gelezen. Upload een geldig .xlsx-bestand.');
        }

        $sheet = $workbook->getSheet(0);
        $lastColumn = $sheet->getHighestDataColumn();
        $headerRow = null;
        $columns = [];
        foreach ($sheet->rangeToArray("A1:{$lastColumn}10", null, false, false) as $index => $row) {
            $headers = array_map(static fn ($value) => strtolower(trim((string) $value)), $row);
            foreach ([self::EXCEL_COLUMNS, self::EXPORT_COLUMNS] as $layout) {
                $columns = array_map(static fn (string $label) => array_search($label, $headers, true), $layout);
                if (! in_array(false, $columns, true)) {
                    $headerRow = $index + 1;
                    break 2;
                }
            }
        }
        if ($headerRow === null) {
            $this->invalidImport('Gebruik het eerste tabblad van het HR-Excelbestand of de Excel-export van Lief & Leed en laat de kolomkoppen staan.');
        }

        $rows = [];
        $seenNumbers = [];
        $rules = $this->rules();
        $rules['personnel_number'][0] = 'required';
        for ($record = $headerRow + 1; $record <= $sheet->getHighestDataRow(); $record++) {
            $cells = $sheet->rangeToArray("A{$record}:{$lastColumn}{$record}", null, false, false)[0];
            $values = array_map(static fn (int $column) => $cells[$column], $columns);
            if (array_filter($values, static fn ($value) => trim((string) $value) !== '') === []) {
                continue;
            }

            foreach ($values as $field => $value) {
                $text = trim((string) $value);
                if (str_starts_with($text, '=')) {
                    $this->invalidImport("Regel {$record}: gebruik waarden in plaats van formules.");
                }
                $values[$field] = $text === '' ? null : $text;
            }
            foreach (['dob', 'years_of_service'] as $dateField) {
                if (is_numeric($values[$dateField])) {
                    $serial = (float) $values[$dateField];
                    if ($serial < 1 || $serial > 2958465) {
                        $this->invalidImport("Regel {$record}: vul een geldige Excel-datum in.");
                    }
                    $values[$dateField] = Date::excelToDateTimeObject($serial)->format('Y-m-d');
                } elseif ($values[$dateField] !== null && preg_match('/\A(\d{2})-(\d{2})-(\d{4})\z/', $values[$dateField], $date)) {
                    $values[$dateField] = "{$date[3]}-{$date[2]}-{$date[1]}";
                }
            }

            $validated = $this->validateImportRow($record, $values, $rules);
            $number = $validated['personnel_number'];
            if (isset($seenNumbers[$number])) {
                $this->invalidImport("Regel {$record}: dit personeelsnummer staat meerdere keren in het bestand.");
            }
            $seenNumbers[$number] = true;
            $rows[] = $validated;
        }

        return $rows;
    }

    private function validateImportRow(int $record, array $values, array $rules): array
    {
        $validator = Validator::make($values, $rules, [
            'personnel_number.required' => 'Het personeelsnummer ontbreekt.',
            'personnel_number.unique' => 'Dit personeelsnummer bestaat al.',
            'personnel_number.regex' => 'Gebruik alleen cijfers voor het personeelsnummer.',
        ]);
        if ($validator->fails()) {
            $this->invalidImport("Regel {$record}: ".$validator->errors()->first());
        }

        return $validator->validated();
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

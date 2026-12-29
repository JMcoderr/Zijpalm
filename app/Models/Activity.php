<?php
// This file is part of the app logic and has a short comment so it is easier to read.


namespace App\Models;

use App\ActivityRecurrence;
use App\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use App\Mail\ActivityApplied;
use App\Mail\ReserveUpgrade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use BumpCore\EditorPhp\EditorPhp;
use App\ApplicationStatus;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class Activity extends Model
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    // Fields that can be mass assigned
    protected $fillable = [
        'title',
        'location',
        'description',
        'personal_confirmation_enabled',
        'personal_confirmation',
        'organizer',
        'organizer_user_ids',
        'maxParticipants',
        'maxGuests',
        'price',
        'whatsappUrl',
        'start',
        'end',
        'registrationStart',
        'registrationEnd',
        'cancellationEnd',
        'imagePath',
        'type',
        'recurrence_frequency',
        'recurrence_interval',
        'free_organizer_count',
        'manual_income_entries',
        'manual_expense_entries',
        'manual_budget',
    ];

    // How to cast fields
    protected $casts = [
        'type' => ActivityType::class,
        'recurrence_frequency' => ActivityRecurrence::class,
        'recurrence_interval' => 'integer',
        'organizer_user_ids' => 'array',
        'start' => 'datetime',
        'end' => 'datetime',
        'registrationStart' => 'datetime',
        'registrationEnd' => 'datetime',
        'cancellationEnd' => 'datetime',
        'personal_confirmation_enabled' => 'boolean',
        'manual_income_entries' => 'array',
        'manual_expense_entries' => 'array',
        'manual_budget' => 'decimal:2',
    ];

    // Relationship: activity has many applications
    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function shopProduct()
    {
        return $this->hasOne(Product::class);
    }

    // Relationship: activity has one report
    public function report()
    {
        return $this->hasOne(Report::class);
    }

    // Relationship: activity has many questions
    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    // Get if certain periods are ongoing
    /**
     * Return whether or not a certain period is ongoing
     */
    public function getPeriodAttribute()
    {
        // Weekly activities are always treated as active for all periods.
        if($this->type === ActivityType::Weekly){
            return (object)['registration' => true, 'cancellation' => true, 'activity' => true];
        }

        // For normal activities we check each period separately and return true or false.
        return (object)[
            'registration' => $this->registrationStart && $this->registrationEnd
                ? now()->between($this->registrationStart->startOfDay(), $this->registrationEnd->endOfDay())
                : false,
            'cancellation' => $this->registrationStart && $this->cancellationEnd
                ? now()->between($this->registrationStart->startOfDay(), $this->cancellationEnd->endOfDay())
                : false,
            'activity' => $this->start && $this->end
                ? now()->between($this->start, $this->end)
                : false,
        ];
    }

    public function isCancelled(): bool
    {
        return $this->type === ActivityType::Cancelled;
    }

    public function nextOccurrence(): ?CarbonImmutable
    {
        if ($this->type !== ActivityType::Weekly || $this->start === null) {
            return null;
        }

        $today = CarbonImmutable::today('Europe/Amsterdam');
        $start = CarbonImmutable::parse($this->start->toDateString(), $today->getTimezone());

        return ($this->recurrence_frequency ?? ActivityRecurrence::Week)
            ->nextDate($start, $today, $this->recurrence_interval ?? 1);
    }

    public function scopeOccursWeekly(Builder $query): Builder
    {
        return $query->where('type', ActivityType::Weekly)
            ->where(fn (Builder $query) => $query->whereNull('recurrence_frequency')
                ->orWhere(fn (Builder $query) => $query->where('recurrence_frequency', ActivityRecurrence::Week->value)
                    ->where('recurrence_interval', 1)));
    }

    /**
     * Get the activity's image
     */
    protected function image(): Attribute
    {
        // Convert the stored path to a public URL so Blade can use it directly.
        return Attribute::make(
            get: fn () => Storage::disk('public')->url($this->imagePath)
        );
    }

    /**
     * Convert the description to HTML
     */
    protected function descriptionHTML(): Attribute
    {
        // This accessor tries to render EditorJS content first and falls back to plain text if needed.
        return Attribute::make(
            get: function () {
                try {
                    $raw = (string) $this->description;

                    // Try a few times to decode the stored JSON because it may be double-encoded.
                    $attempts = 0;
                    $maxAttempts = 5;
                    while ($attempts < $maxAttempts) {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded) && array_key_exists('blocks', $decoded)) {
                            return EditorPhp::make($raw)->toHtml();
                        }
                        $new = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if ($new === $raw) {
                            break;
                        }
                        $raw = $new;
                        $attempts++;
                    }

                    // If it is still not valid JSON, show it as safe plain text.
                    $decodedText = (string) $this->description;
                    $prev = null;
                    $tries = 0;
                    while ($tries < $maxAttempts && $decodedText !== $prev) {
                        $prev = $decodedText;
                        $decodedText = html_entity_decode($decodedText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $tries++;
                    }

                    return '<p>' . e($decodedText) . '</p>';
                } catch (\Throwable $e) {
                    \Log::warning('[Activity] descriptionHTML fallback', [
                        'activity_id' => $this->id,
                        'error' => $e->getMessage(),
                    ]);
                    $decodedText = (string) $this->description;
                    $prev = null;
                    $tries = 0;
                    $maxAttempts = 5;
                    while ($tries < $maxAttempts && $decodedText !== $prev) {
                        $prev = $decodedText;
                        $decodedText = html_entity_decode($decodedText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $tries++;
                    }
                    return '<p>' . e($decodedText) . '</p>';
                }
            }
        );
    }

    protected function personalConfirmationHTML(): Attribute
    {
        // This accessor renders the confirmation text in HTML, but also keeps plain text working.
        return Attribute::make(
            get: function () {
                $rawConfirmation = (string) $this->getRawOriginal('personal_confirmation');

                // If nothing was stored, there is nothing to show.
                if (blank($rawConfirmation)) {
                    return null;
                }

                // Prefer editor JSON rendering, but fall back to plain text if needed.
                try {
                    $decoded = json_decode($rawConfirmation, true);

                    if (is_array($decoded) && array_key_exists('blocks', $decoded)) {
                        $renderedHtml = EditorPhp::make($rawConfirmation)->toHtml();

                        // If the rendered editor output is empty, try to build a simple text version.
                        if (!blank(trim(strip_tags((string) $renderedHtml)))) {
                            return $renderedHtml;
                        }

                        // Put the text blocks together and turn URLs into clickable links.
                        $plainTextFallback = collect(data_get($decoded, 'blocks', []))
                            ->pluck('data.text')
                            ->filter()
                            ->implode("\n");

                        if (!blank($plainTextFallback)) {
                            $escaped = e($plainTextFallback);
                            $withLinks = preg_replace('/(https?:\/\/[^\s<]+)/i', '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', $escaped) ?? $escaped;

                            return nl2br($withLinks);
                        }

                        return $renderedHtml;
                    }
                } catch (\Throwable) {
                    // Fall through to plain text fallback.
                }

                $escaped = e($rawConfirmation);
                $withLinks = preg_replace('/(https?:\/\/[^\s<]+)/i', '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', $escaped) ?? $escaped;

                return nl2br($withLinks);
            }
        );
    }

    public function getParticipantsAttribute(){
        // Only count applications that are not cancelled.
        $applications = $this->applications->whereNotIn('status', [ApplicationStatus::Cancelled]);

        // Build a small object with all participant groups and the remaining capacity.
        return (object)[
            'all' => $applications,
            'capacity' => $this->maxParticipants ? max(0, $this->maxParticipants - $applications->whereNotIn('status', [ApplicationStatus::Reserve])->sum('participants')) : null,
            'active' => $applications->where('status', ApplicationStatus::Active),
            'pending' => $applications->where('status', ApplicationStatus::Pending),
            'reserve' => $applications->where('status', ApplicationStatus::Reserve),
        ];
    }

    // Returns a user's application for the activity, if it's not cancelled
    public function userApplied()
    {
        return $this->applications()->where('user_id', auth()->id())->whereNotIn('status', [ApplicationStatus::Cancelled])->first();
    }

    // Returns a report if the activity has one
    public function hasReport()
    {
        return $this->report()->first();
    }

    // Checks if the activity has any associated cost (base price, question prices, or option prices)
    // Returns true if a payment should be created, false if the activity is entirely free
    public function hasAnyCost(): bool
    {
        // Start with the base participant price.
        // Check if the base price per participant is greater than 0
        if ($this->price > 0.0) {
            return true;
        }

        // Check if any question has a price greater than 0
        foreach ($this->questions as $question) {
            if ($question->price > 0.0) {
                return true;
            }

            // Check if any select option has a price greater than 0
            foreach ($question->selectOptions as $option) {
                if ($option->price > 0.0) {
                    return true;
                }
            }
        }

        return false;
    }

    // Update the applications, changing reserve applications to pending if there are spots available
    public function updateApplications()
    {
        // Track the changed Applications
        $updatedApplications = [];

        // Sum of the newly added participants
        $addedParticipants = 0;

        // Sum of currently non-cancelled, non-reserve applications
        $currentParticipants = $this->applications()->whereNotIn('status', [ApplicationStatus::Cancelled, ApplicationStatus::Reserve])->sum('participants');

        // Get all reserve applications, ordered by created_at, check if they can be upgraded to pending
        foreach($this->applications()->where('status', ApplicationStatus::Reserve)->orderBy('created_at')->get() as $reserve){
            if(($currentParticipants + $reserve->participants + $addedParticipants) <= $this->maxParticipants){
                // Previously paid reserves only need to pay the outstanding amount.
                if(!$this->hasAnyCost() || $reserve->calculateRemainingCost() <= 0){
                    // Free or already paid: activate without a new payment.
                    $reserve->update(['status' => ApplicationStatus::Active]);
                } else {
                    // Activity has a cost: set to pending, user will receive a payment link
                    $reserve->update(['status' => ApplicationStatus::Pending]);
                }
                $updatedApplications[] = $reserve;
                // Add the new participants to the current count
                $addedParticipants += $reserve->participants;
            }
        }

        // For all the updated applications, do something
        foreach($updatedApplications as $application){
            if($application->status === ApplicationStatus::Active){
                // Mail the user to notify them for their successful signup for the event, no payment required for a free event.
                Mail::to(config('mail.bestuur.address'), config('mail.bestuur.name'))->send(new ActivityApplied($this, $application->user));
            } else {
                // Mail the user to notify them for getting off the reserve list
                Mail::to(config('mail.bestuur.address'), config('mail.bestuur.name'))->send(new ReserveUpgrade($application));
            }
        }
    }

    /**
     * Format the dates and times for readability
     */
    public function getFormattedDatesAndTimesAttribute(){

        // Define the returned object including defaults
        $object = (object)[
            'activity' => (object)[
                'start' => (object)['date' => formatDate($this->start), 'time' => formatTime($this->start)],
                'end' => (object)['date' => formatDate($this->end), 'time' => formatTime($this->end)],
                'full' => null,
            ],
            'registration' => (object)[
                'start' => (object)['date' => formatDate($this->registrationStart), 'time' => formatTime($this->registrationStart)],
                'end' => (object)['date' => formatDate($this->registrationEnd), 'time' => formatTime($this->registrationEnd)],
                'full' => formatDate($this->registrationStart) . ' t/m ' . formatDate($this->registrationEnd),
            ],
            'cancellation' => (object)[
                'start' => (object)['date' => formatDate($this->registrationStart), 'time' => formatTime($this->registrationStart)],
                'end' => (object)['date' => formatDate($this->cancellationEnd), 'time' => formatTime($this->cancellationEnd)],
                'full' => formatDate($this->registrationStart) . ' t/m ' . formatDate($this->cancellationEnd),
            ],
        ];

        // Switch based on ActivityType Enum
        switch($this->type){

            // For one-day activities, formatted as '1 januarie, 15:00-17:00'
            case ActivityType::OneDay:
                $object->activity->full = formatDate($this->start).", ".formatTime($this->start).($this->end ? " - ".formatTime($this->end) : "");
                break;

            // For multi-day activities, formatted as '12 november 2026 t/m 20 januari 2027'
            case ActivityType::MultiDay:
                $object->activity->full = formatDate($this->start)." t/m ".($this->end ? formatDate($this->end) : "");
                break;

            // For weekly activities, formatted as 'Wekelijks' if no start or end dates/times have been given, otherwise formatted as 'Elke Vrijdag, 17:00-18:00'
            case ActivityType::Weekly:
                if(!$this->start || !$this->end){
                    $object->activity->full = 'Wekelijks';
                }
                else{
                    $object->activity->full = "Elke ".$this->start->isoFormat('l').", ".formatTime($this->start).($this->end ? " - ".formatTime($this->end) : "");
                }
                break;

            // For cancelled activities, simply set to a string that says it's cancelled
            case ActivityType::Cancelled:
                $object->activity->full = 'Geannuleerd';
                break;

            // For archived activities, simply set to a string that says it's archived
            case ActivityType::Archived:
                $object->activity->full = 'Gearchiveerd';
                break;
        }

        return $object;
    }

    /**
     * Retrieve all activities of a specific type, sorted by start date.
     *
     * @param  \App\ActivityType  $type
     * @return \Illuminate\Support\Collection<\App\Models\Activity>
     */
    public static function getByType(ActivityType $type)
    {
        return Activity::where('type', $type)->get()->sortBy('start');
    }


    public function participantApplications()
    {
        return $this->applications()
            ->select(['id', 'activity_id', 'user_id', 'email', 'phone', 'participants', 'status', 'created_at'])
            ->with([
                'user' => fn ($query) => $query->withTrashed()->select(['id', 'firstName', 'lastName', 'email', 'phone']),
                'guests:id,application_id,firstName,lastName,email,phone',
            ])
            ->whereIn('status', [ApplicationStatus::Active, ApplicationStatus::Reserve])
            ->orderBy('created_at')->orderBy('id');
    }

    /**
     * Generates an Excel file containing the applications for the current activity.
     *
     * This method creates an Excel file with two sheets:
     * - "Aanmeldingen": Lists all active and pending applications, including user and guest details,
     *   their answers to activity questions, and payment information.
     * - "Reserves": Lists all reserve applications with similar details.
     *
     * The file is generated using PhpSpreadsheet and saved as a temporary file.
     *
     * @return array<string, string> An array with the file name and file path
     */
    public function createApplicationsExcelFile()
    {
        // Create an Excel file with the applications for the given activity
        $applications = $this->applications;
        $questions = $this->questions->sortBy('id')->values();
        // Activive applications
        // $activeApplications = $applications->where('status', ApplicationStatus::Active);
        $activeApplications = $applications->whereIn('status', [
            ApplicationStatus::Active,
//            ApplicationStatus::Pending,
        ]);
        // Reserve applications
        $reserveApplications = $applications->where('status', ApplicationStatus::Reserve);

        // Get the total paid amount
        // Calculate the total amount paid from all payments of active applications
        $totalPaid = $activeApplications
            // Flatten all payments from the filtered applications into a single collection
            ->flatMap(fn ($application) => $application->payments)
            // Sum the price of each payment using the getPrice() method
            ->sum(fn ($payment) => $payment->getPrice());

        // Get the application count
        // Sum the number of participants from all active applications
        $applicationCount = $activeApplications
            // Sum the 'participants' field from each application
            ->sum('participants');

        // Get the reserve application count
        // Sum the number of participants from all reserve applications
        $reserveApplicationCount = $reserveApplications
            // Sum the 'participants' field from each application
            ->sum('participants');

        $fileName = 'aanmeldingen_' . $this->id . '.xlsx';

        // Use PhpSpreadsheet to create an Excel file
        $spreadsheet = new Spreadsheet();
        // Set the active sheet index to the first sheet
        $activeSheet = $spreadsheet->getSheet(0)->setTitle('Aanmeldingen');
        // Create a second sheet for reserves
        $reserveSheet = $spreadsheet->createSheet(1)->setTitle('Reserves');

        // Set the sheet headers
        foreach ([$activeSheet, $reserveSheet] as $sheet) {
            // Add headers to the active sheet
            // Text entered by members or admins must stay literal when opened in Excel.
            $sheet->setCellValueExplicit('A1', $this->title, DataType::TYPE_STRING);
            $sheet->mergeCells('A1:B1');
            $sheet->getStyle('A1')->getFont()->setBold(true);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

            if ($sheet === $activeSheet) {
                $sheet->setCellValue('C1', 'Aanmeldingen: ' . $applicationCount . '/' . $this->maxParticipants);
                $sheet->setCellValue('D1', 'Totaal betaald: ' . formatPrice($totalPaid));
            } else if ($sheet === $reserveSheet) {
                $sheet->setCellValue('C1', 'Reserves: ' . $reserveApplicationCount);
            }

            $sheet->setCellValue('A2', 'Datum');
            $sheet->setCellValue('B2', 'Type');
            $sheet->setCellValue('C2', 'Naam');
            $sheet->setCellValue('D2', 'Email');
            $sheet->setCellValue('E2', 'Telefoonnummer');
            $sheet->setCellValue('F2', 'Opmerking');
            $sheet->setCellValue('G2', 'Betaalde bedrag');

            // Make headers for each activity question
            // Sort the questions by id to ensure the order is correct
            // This is done to make sure the answers are in the same order as the questions
            $col = 8;
            foreach ($questions as $question) {
                $sheet->setCellValueExplicit([$col, 2], $question->query, DataType::TYPE_STRING);
                $col++;
            }

            // Remove last additional column
            $col--;

            // Make a border under the header and center the text
            $sheet->getStyle([1, 2, $col, 2])->getFont()->setBold(true);
            $sheet->getStyle([1, 2, $col, 2])->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THICK);
            $sheet->getStyle([1, 2, $col, 2])->getAlignment()->setHorizontal('center');
        }

        // Add the application data to the sheets
        foreach ([$activeApplications, $reserveApplications] as $applications) {
            // Determine sheet
            $sheet = $applications === $activeApplications ? $activeSheet : $reserveSheet;
            // Add application data to the Excel sheet
            $row = 3;
            foreach ($applications as $application) {
                $user = $application->user;

                // Color the row
                $sheet->getStyle([1, $row, $col, $row])->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF96c8e6');
//                    ->getStartColor()->setARGB('FF328cbe');

                $sheet->setCellValue([1, $row], optional($application->created_at)->format('d/m/Y'));
                $sheet->setCellValue([2, $row], $user ? 'Lid' : 'Lid (account ontbreekt)');
                $sheet->setCellValueExplicit([3, $row], $user?->name ?? 'Account niet gevonden', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit([4, $row], $application->email ?: $user?->email, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit([5, $row], formatPhoneNumber($application->phone ?: $user?->phone), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit([6, $row], $application->comment, DataType::TYPE_STRING);
                
                // Calculate paid amount from payments and keep numeric cell type for Excel formulas
                $paidAmount = (float) $application->payments->where('status', \App\PaymentStatus::paid)->sum('price');
                $paidAmountCoordinate = Coordinate::stringFromColumnIndex(7) . $row;

                if ($paidAmount > 0) {
                    $sheet->setCellValueExplicit($paidAmountCoordinate, $paidAmount, DataType::TYPE_NUMERIC);
                    $sheet->getStyle($paidAmountCoordinate)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_CURRENCY_EUR_SIMPLE);
                } else {
                    $sheet->setCellValue($paidAmountCoordinate, '');
                }

                $answersByQuestionId = $application->answers->keyBy('question_id');
                foreach ($questions as $index => $question) {
                    $answer = $answersByQuestionId->get($question->id)?->answer;

                    $sheet->setCellValueExplicit([8 + $index, $row], $answer ?? '', DataType::TYPE_STRING);
                }

                // Sets all to horizontal center
                $sheet->getStyle([1, $row, $col, 2])->getAlignment()->setHorizontal('left');

                $row++;

                // Add guest data if available
                foreach ($application->guests as $guest) {
                    // Color the row
                    $sheet->getStyle([1, $row, $col, $row])->getFill()->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFC2E8FF');
//                        ->getStartColor()->setARGB('FF96c8e6');

                    $sheet->setCellValue([1, $row], optional($application->created_at)->format('d/m/Y'));
                    $sheet->setCellValue([2, $row], 'Gast');
                    $sheet->setCellValueExplicit([3, $row], $guest->name, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit([4, $row], $guest->email, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit([5, $row], formatPhoneNumber($guest->phone), DataType::TYPE_STRING);
                    // Column 6 (Comment) empty for guests
                    // Column 7 (Paid amount) empty for guests

                    // Sets all to horizontal center
                    $sheet->getStyle([1, $row, $col, 2])->getAlignment()->setHorizontal('left');

                    $row++;
                }
            }
        }

        // Auto size all columns
        foreach (range(1, $col) as $column) {
            $columnLetter = Coordinate::stringFromColumnIndex($column);
            $activeSheet->getColumnDimension($columnLetter)->setAutoSize(true);
            $reserveSheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }

        // Set the active sheet to the first one
        $spreadsheet->setActiveSheetIndex(0);

        // Write the Excel file to a temporary file
        $writer = new XlsxWriter($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $tempFile = tempnam(sys_get_temp_dir(), 'applications');
        $writer->save($tempFile);

        return ['fileName' => $fileName, 'filePath' => $tempFile];
    }
}

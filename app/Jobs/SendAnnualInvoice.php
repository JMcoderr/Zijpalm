<?php
// This file is part of the app logic and has a short comment so it is easier to read.


namespace App\Jobs;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mollie\Laravel\Facades\Mollie;

class SendAnnualInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    /** @var list<array{title: string, amount: float}> */
    public array $activityItems = [];

    /** @param list<array{title: string, amount: float}> $activityItems */
    public function __construct(
        public int $userId,
        public float $amount,
        public int $year,
        array $activityItems = [],
    ) {
        $this->activityItems = $activityItems;
    }

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (!$user || !$user->email) {
            return;
        }

        $description = "Jaarlijkse contributie {$this->year} - {$user->name}";

        $payment = Payment::generatePaymentLink(
            $this->amount,
            $description,
            now()->addMonth()
        );

        $paymentLink = Mollie::api()->paymentLinks->get($payment->mollieId)->getCheckoutUrl();
        if (! $paymentLink) {
            throw new \RuntimeException('Mollie did not return a checkout URL for the annual invoice.');
        }

        $amountText = 'Bedrag: '.formatPrice($this->amount)."\n\n";
        if ($this->activityItems !== []) {
            $baseAmount = $this->amount - array_sum(array_column($this->activityItems, 'amount'));
            $amountText = 'Contributie: '.formatPrice($baseAmount)."\n";
            foreach ($this->activityItems as $item) {
                $amountText .= $item['title'].': '.formatPrice($item['amount'])."\n";
            }
            $amountText .= 'Totaal: '.formatPrice($this->amount)."\n\n";
        }

        Mail::raw(
            "Beste {$user->name},\n\n" .
            "Hierbij ontvang je de jaarlijkse factuur voor {$this->year}.\n" .
            $amountText .
            "Je kan via onderstaande link betalen.\n{$paymentLink}\n\n" .
            "Met vriendelijke groet,\nHet Bestuur",
            function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->cc('Zijpalm@almere.nl', 'Het Bestuur')
                        ->subject("Jaarlijkse factuur {$this->year} - Zijpalm #Z");
            }
        );
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('[SendAnnualInvoice] Job failed', [
            'user_id' => $this->userId,
            'amount' => $this->amount,
            'year' => $this->year,
            'error' => $exception->getMessage(),
        ]);
    }
}

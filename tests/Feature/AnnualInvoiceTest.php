<?php

use App\Jobs\SendAnnualInvoice;
use App\Models\User;
use App\UserType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mollie\Api\MollieApiClient;
use Mollie\Api\Resources\PaymentLink;
use Mollie\Laravel\Facades\Mollie;

uses(RefreshDatabase::class);

it('queues the specified invoice only for active retired members', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create(['type' => UserType::Medewerker]);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    User::factory()->create(['type' => UserType::Gepensioneerde])->delete();

    $this->actingAs($admin)->post(route('admin.users.sendAnnualInvoices'), [
        'year' => 2027,
        'amount' => '42.50',
    ])->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

    Queue::assertPushed(SendAnnualInvoice::class, 1);
    Queue::assertPushed(SendAnnualInvoice::class, fn (SendAnnualInvoice $invoice) => $invoice->userId === $retired->id
        && $invoice->year === 2027 && $invoice->amount === 42.50);
});

it('sends the Mollie payment link with the annual invoice', function () {
    config(['mail.default' => 'array']);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $client = Mockery::mock(MollieApiClient::class);
    $link = new PaymentLink($client);
    $link->id = 'pl_invoice_test';
    $link->_links = (object) [
        'paymentLink' => (object) ['href' => 'https://payments.example.test/annual-invoice'],
    ];

    $paymentLinks = Mockery::mock();
    $paymentLinks->shouldReceive('create')->once()
        ->withArgs(fn (array $data) => $data['amount'] === ['currency' => 'EUR', 'value' => '42.50'])
        ->andReturn($link);
    $paymentLinks->shouldReceive('get')->once()->with($link->id)->andReturn($link);
    $client->paymentLinks = $paymentLinks;
    Mollie::shouldReceive('api')->twice()->andReturn($client);

    (new SendAnnualInvoice($retired->id, 42.50, 2027))->handle();

    $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getTo()[0]->getAddress())->toBe($retired->email)
        ->and($message->getTextBody())->toContain('2027', 'https://payments.example.test/annual-invoice');
});

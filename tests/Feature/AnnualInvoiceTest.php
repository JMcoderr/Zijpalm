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

it('previews invoices without sending and queues the reviewed amount for each active retired member', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create(['type' => UserType::Medewerker]);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $otherRetired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $departed = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $departed->delete();

    $preview = route('admin.users.previewAnnualInvoices', ['year' => 2027, 'amount' => '42.50']);
    $this->actingAs($admin)->get($preview)
        ->assertOk()
        ->assertSee($retired->email)
        ->assertSee('name="amounts['.$retired->id.']"', false)
        ->assertSee('value="42.50"', false)
        ->assertDontSee('name="amounts['.$departed->id.']"', false)
        ->assertDontSee('name="amounts['.$admin->id.']"', false);
    Queue::assertNothingPushed();

    $this->post(route('admin.users.sendAnnualInvoices'), [
        'year' => 2027,
        'amounts' => [$retired->id => '42.50', $otherRetired->id => '52.75'],
    ])->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

    Queue::assertPushed(SendAnnualInvoice::class, 2);
    Queue::assertPushed(SendAnnualInvoice::class, fn (SendAnnualInvoice $invoice) => $invoice->userId === $retired->id
        && $invoice->year === 2027 && $invoice->amount === 42.50);
    Queue::assertPushed(SendAnnualInvoice::class, fn (SendAnnualInvoice $invoice) => $invoice->userId === $otherRetired->id
        && $invoice->year === 2027 && $invoice->amount === 52.75);
});

it('does not queue any invoices when the amount is invalid or the recipient list has changed', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create(['type' => UserType::Medewerker]);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $preview = route('admin.users.previewAnnualInvoices', ['year' => 2027, 'amount' => '42.50']);
    $send = route('admin.users.sendAnnualInvoices');

    $this->actingAs($admin)->from($preview)->post($send, [
        'year' => 2027,
        'amounts' => [$retired->id => '42.555'],
    ])->assertRedirect($preview)->assertSessionHasErrors(['amounts.'.$retired->id], null, 'annualInvoice');

    User::factory()->create(['type' => UserType::Gepensioneerde]);

    $this->from($preview)->post($send, [
        'year' => 2027,
        'amounts' => [$retired->id => '42.50'],
    ])->assertRedirect($preview)->assertSessionHasErrors(['amounts'], null, 'annualInvoice');

    Queue::assertNothingPushed();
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

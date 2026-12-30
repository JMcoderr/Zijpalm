<?php

use App\ActivityRecurrence;
use App\ActivityType;
use App\Jobs\SendAnnualInvoice;
use App\Models\Activity;
use App\Models\User;
use App\UserType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mollie\Api\MollieApiClient;
use Mollie\Api\Resources\PaymentLink;
use Mollie\Laravel\Facades\Mollie;

uses(RefreshDatabase::class);

it('saves the default for later annual invoice rounds without sending invoices', function () {
    Queue::fake();
    $route = route('admin.users.updateAnnualInvoiceDefault');

    $this->actingAs(User::factory()->create())->patch($route, ['default_amount' => '35.75'])
        ->assertRedirect(route('home'));

    $this->actingAs(User::factory()->admin()->create())
        ->patch($route, ['default_amount' => '35.75'])
        ->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

    $this->patch($route, ['default_amount' => '1.234'])
        ->assertSessionHasErrors(['default_amount'], null, 'annualInvoiceDefault');

    $html = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users'))->assertOk()->getContent();
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

    expect($document->getElementById('amount')->getAttribute('value'))->toBe('35.75');
    Queue::assertNothingPushed();
});

it('keeps decimal amounts and valid years in the annual invoice form', function () {
    $html = $this->actingAs(User::factory()->admin()->create())
        ->withSession(['_old_input' => ['amount' => '42.50', 'year' => '2027']])
        ->get(route('admin.users'))->assertOk()->getContent();

    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $amount = $document->getElementById('amount');
    $year = $document->getElementById('year');

    expect($amount->getAttribute('value'))->toBe('42.50')
        ->and($amount->getAttribute('step'))->toBe('0.01')
        ->and($amount->getAttribute('min'))->toBe('0.01')
        ->and($year->getAttribute('value'))->toBe('2027')
        ->and($year->getAttribute('min'))->toBe('2000')
        ->and($year->getAttribute('max'))->toBe('2100');
});

it('previews invoices without sending and queues the reviewed amount for each active retired member', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create(['type' => UserType::Medewerker]);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $otherRetired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $departed = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $departed->delete();
    $weekly = Activity::factory()->create(['type' => ActivityType::Weekly, 'title' => 'Wekelijks zwemmen']);
    $monthly = Activity::factory()->create([
        'type' => ActivityType::Weekly, 'title' => 'Maandelijks overleg',
        'recurrence_frequency' => ActivityRecurrence::Month, 'recurrence_interval' => 1,
    ]);
    $oneDay = Activity::factory()->create(['type' => ActivityType::OneDay, 'title' => 'Losse excursie']);

    $preview = route('admin.users.previewAnnualInvoices', ['year' => 2027, 'amount' => '42.50']);
    $this->actingAs($admin)->get($preview)
        ->assertOk()
        ->assertSee($retired->email)
        ->assertSee('name="amounts['.$retired->id.']"', false)
        ->assertSee('value="42.50"', false)
        ->assertSeeText($weekly->title)
        ->assertDontSeeText($monthly->title)
        ->assertDontSeeText($oneDay->title)
        ->assertSee('name="activities['.$retired->id.'][]"', false)
        ->assertDontSee('name="amounts['.$departed->id.']"', false)
        ->assertDontSee('name="amounts['.$admin->id.']"', false);
    Queue::assertNothingPushed();

    $this->post(route('admin.users.sendAnnualInvoices'), [
        'year' => 2027,
        'amounts' => [$retired->id => '42.50', $otherRetired->id => '52.75'],
        'activity_rates' => [$weekly->id => '12.30'],
        'activities' => [$retired->id => [$weekly->id, $weekly->id]],
        'form_complete' => '1',
    ])->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

    Queue::assertPushed(SendAnnualInvoice::class, 2);
    Queue::assertPushed(SendAnnualInvoice::class, fn (SendAnnualInvoice $invoice) => $invoice->userId === $retired->id
        && $invoice->year === 2027 && $invoice->amount === 54.80
        && $invoice->activityItems === [['title' => $weekly->title, 'amount' => 12.30]]);
    Queue::assertPushed(SendAnnualInvoice::class, fn (SendAnnualInvoice $invoice) => $invoice->userId === $otherRetired->id
        && $invoice->year === 2027 && $invoice->amount === 52.75 && $invoice->activityItems === []);
});

it('rejects selected activities without a tariff or no longer offered weekly without queuing invoices', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create(['type' => UserType::Medewerker]);
    $retired = User::factory()->create(['type' => UserType::Gepensioneerde]);
    $activity = Activity::factory()->create(['type' => ActivityType::Weekly]);
    $send = route('admin.users.sendAnnualInvoices');
    $batch = [
        'year' => 2027,
        'amounts' => [$retired->id => '42.50'],
        'activities' => [$retired->id => [$activity->id]],
    ];

    $this->actingAs($admin)->post($send, $batch)->assertSessionHasErrors(['form_complete'], null, 'annualInvoice');
    $batch['form_complete'] = '1';
    $this->post($send, $batch)->assertSessionHasErrors(['activities'], null, 'annualInvoice');
    $activity->update(['type' => ActivityType::Archived]);
    $this->post($send, $batch + ['activity_rates' => [$activity->id => '12.30']])
        ->assertSessionHasErrors(['activities'], null, 'annualInvoice');

    Queue::assertNothingPushed();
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
        'form_complete' => '1',
    ])->assertRedirect($preview)->assertSessionHasErrors(['amounts.'.$retired->id], null, 'annualInvoice');

    User::factory()->create(['type' => UserType::Gepensioneerde]);

    $this->from($preview)->post($send, [
        'year' => 2027,
        'amounts' => [$retired->id => '42.50'],
        'form_complete' => '1',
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

    (new SendAnnualInvoice($retired->id, 42.50, 2027, [
        ['title' => 'Wekelijks zwemmen', 'amount' => 12.30],
    ]))->handle();

    $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getTo()[0]->getAddress())->toBe($retired->email)
        ->and($message->getTextBody())->toContain(
            '2027',
            'Contributie: '.formatPrice(30.20),
            'Wekelijks zwemmen: '.formatPrice(12.30),
            'Totaal: '.formatPrice(42.50),
            "Je kan via onderstaande link betalen.\nhttps://payments.example.test/annual-invoice",
        );
});

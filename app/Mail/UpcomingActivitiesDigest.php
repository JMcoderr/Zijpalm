<?php

namespace App\Mail;

use App\Models\Activity;
use App\Models\Content as ContentModel;
use App\Support\ConfiguredSiteUrl;
use BumpCore\EditorPhp\EditorPhp;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class UpcomingActivitiesDigest extends Mailable
{
    public Collection $emails;
    public Collection $activities;
    public Collection $runningActivities;
    public Collection $products;
    public array $validatedData;
    public ?ContentModel $content;

    /**
     * Create a new message instance.
     */
    public function __construct(Collection $emails, Collection $activities, Collection $runningActivities, array $validatedData = [], ?Collection $products = null)
    {
        $this->emails = $emails;
        $this->activities = $activities;
        $this->runningActivities = $runningActivities;
        $this->products = $products ?? collect();
        // Cast batch_size and delay to integers when provided so downstream code
        // and JSON consumers receive integers instead of strings.
        $this->validatedData = $validatedData;
        if (isset($this->validatedData['batch_size'])) {
            $this->validatedData['batch_size'] = (int) $this->validatedData['batch_size'];
        }
        if (isset($this->validatedData['delay'])) {
            $this->validatedData['delay'] = (int) $this->validatedData['delay'];
        }
        $this->content = ContentModel::where('name', 'email-toekomstige-activiteiten')->first();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'AUTOMATE BATCH upcoming_activities_digest',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $runningActivityIds = $this->runningActivities
            ->pluck('id')
            ->filter()
            ->unique()
            ->values();

        $upcomingActivities = $this->activities
            ->reject(fn ($activity) => $runningActivityIds->contains($activity->id))
            ->values();

            $introHtml = '<p>Beste leden,</p><p>Hieronder vinden jullie de komende activiteiten van Zijpalm.</p>';

            if ($this->content?->text) {
                try {
                    $raw = html_entity_decode((string) $this->content->text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $decoded = json_decode($raw, true);

                    if (is_array($decoded) && array_key_exists('blocks', $decoded)) {
                        $introHtml = EditorPhp::make($raw)->toHtml();
                    } else {
                        $introHtml = '<p>' . e($this->content->text) . '</p>';
                    }
                } catch (Throwable $exception) {
                    Log::warning('[UpcomingActivitiesDigest] introHtml fallback to plain text', [
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
            
        $introHtml = $this->sanitizeIntroHtml($this->normalizeIntroLinks($this->plainTextLinks($introHtml)));
        $urls = ConfiguredSiteUrl::generator();
        try {
            $renderedContent = view('mail.upcoming-activities-digest', [
                'user' => null,
                'introHtml' => $introHtml,
                'activities' => $upcomingActivities,
                'runningActivities' => $this->runningActivities,
                'products' => $this->products,
                'urls' => $urls,
                'batch_size' => $this->validatedData['batch_size'],
                'delay' => $this->validatedData['delay'],
            ])->render();
        } catch (Throwable $exception) {
            Log::error('[UpcomingActivitiesDigest] Mail view render failed, using fallback body', [
                'error' => $exception->getMessage(),
                'activities' => $this->activities->count(),
                'running_activities' => $this->runningActivities->count(),
            ]);

            $renderedContent = '<p>Beste leden,</p><p>Hieronder vinden jullie de komende activiteiten van Zijpalm.</p>';

            if ($this->runningActivities->isNotEmpty()) {
                $renderedContent .= '<p><strong>Lopende activiteiten:</strong></p><ul>';

                foreach ($this->runningActivities as $activity) {
                    $renderedContent .= '<li><strong>' . e($activity->title) . '</strong><br>';
                    $renderedContent .= e($urls->route('activity.show', $activity)) . '</li>';
                }

                $renderedContent .= '</ul>';
            }

            if ($upcomingActivities->isNotEmpty()) {
                $renderedContent .= '<p><strong>Komende activiteiten:</strong></p><ul>';

                foreach ($upcomingActivities as $activity) {
                    $renderedContent .= '<li><strong>' . e($activity->title) . '</strong><br>';
                    $renderedContent .= e((string) formatDate($activity->start));

                    if (! empty($activity->location)) {
                        $renderedContent .= ' - ' . e($activity->location);
                    }

                    $renderedContent .= '<br>' . e($urls->route('activity.show', $activity)) . '</li>';
                }

                $renderedContent .= '</ul>';
            }

            if ($this->products->isNotEmpty()) {
                $renderedContent .= '<p><strong>Shop / Overig:</strong></p><ul>';

                foreach ($this->products as $product) {
                    $renderedContent .= '<li><strong>' . e($product->name) . '</strong><br>';
                    $renderedContent .= e($urls->route('product.show', $product)) . '</li>';
                }

                $renderedContent .= '</ul>';
            }
        }

        $jsonBody = json_encode([
            'emails' => $this->emails->values()->all(),
            'subject' => 'Zijpalm: Nieuwsbrief komende activiteiten',
            'body' => $renderedContent,
            'batch_size' => $this->validatedData['batch_size'],
            'delay' => $this->validatedData['delay'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        if ($jsonBody === false) {
            Log::error('[UpcomingActivitiesDigest] JSON encode failed', [
                'error' => json_last_error_msg(),
                'emails' => $this->emails->count(),
                'activities' => $this->activities->count(),
                'running_activities' => $this->runningActivities->count(),
            ]);

            $jsonBody = '{}';
        }

        return new Content(
            text: 'mail.raw-json',
            with: [
                'jsonBody' => $jsonBody,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    private function normalizeIntroLinks(string $html): string
    {
        return preg_replace_callback(
            '/href\s*=\s*(["\'])(.*?)\1/i',
            function (array $matches) {
                $quote = $matches[1];
                $href = trim($matches[2]);

                if ($href === '') {
                    return 'href=' . $quote . $href . $quote;
                }

                if (str_starts_with($href, 'www.')) {
                    $href = 'https://' . $href;
                }

                return 'href=' . $quote . e($href) . $quote;
            },
            $html
        ) ?? $html;
    }

    private function sanitizeIntroHtml(string $html): string
    {
        $sanitized = $html;

        // Remove problematic editor classes/attributes for mail clients.
        $sanitized = strip_tags($sanitized, '<p><br><strong><em><b><i><u><ul><ol><li>') ?? $sanitized;
        $sanitized = preg_replace('/\s(?:class|style|id|data-[a-z0-9_-]+|role)=("[^"]*"|\'[^\']*\')/i', '', $sanitized) ?? $sanitized;

        // Normalize pasted non-breaking spaces and reduce excessive blank paragraphs.
        $sanitized = str_replace(["\xC2\xA0", '&nbsp;'], ' ', $sanitized);
        $sanitized = preg_replace('/(<p>\s*<\/p>\s*){2,}/i', '<p></p>', $sanitized) ?? $sanitized;

        return $sanitized;
    }

    private function plainTextLinks(string $html): string
    {
        return preg_replace_callback(
            '/<a\s+[^>]*href=("|\")(.*?)(\1)[^>]*>(.*?)<\/a>/is',
            function (array $matches) {
                $href = trim(html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $label = trim(strip_tags(html_entity_decode($matches[4], ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                if ($href === '') {
                    return $label;
                }

                if ($label === '' || $label === $href) {
                    return e($href);
                }

                return e($label . ' (' . $href . ')');
            },
            $html
        ) ?? $html;
    }
}

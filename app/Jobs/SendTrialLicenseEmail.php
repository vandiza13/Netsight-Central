<?php

namespace App\Jobs;

use App\Models\TrialRequest;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SendTrialLicenseEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $trialRequestId,
        public string $email,
        public string $licenseKey,
        public string $installCommand,
    ) {}

    public function handle(): void
    {
        $apiKey = trim((string) config('services.resend.key', ''));
        if ($apiKey === '') {
            TrialRequest::whereKey($this->trialRequestId)->update(['email_status' => 'not_configured']);

            return;
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.resend.com/emails', [
                'from' => 'Netsight <netsight@vandiza.com>',
                'reply_to' => 'support@vandiza.com',
                'to' => [$this->email],
                'subject' => 'Trial Netsight siap',
                'text' => "Trial Netsight siap.\n\nLicense key:\n{$this->licenseKey}\n\nInstall:\n{$this->installCommand}\n\nTrial 30 hari mulai saat aktivasi pertama.",
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Email trial gagal dikirim.');
        }

        TrialRequest::whereKey($this->trialRequestId)->update(['email_status' => 'sent']);
    }

    public function failed(Throwable $exception): void
    {
        TrialRequest::whereKey($this->trialRequestId)->update(['email_status' => 'failed']);
    }
}

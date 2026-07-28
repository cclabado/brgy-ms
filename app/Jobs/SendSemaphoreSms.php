<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

class SendSemaphoreSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];

    public function __construct(public int $smsMessageId) { $this->onQueue('sms'); }

    public function handle(): void
    {
        $sms = SmsMessage::findOrFail($this->smsMessageId);
        if (! config('services.semaphore.key')) {
            $sms->update(['status'=>'Skipped','error_message'=>'Semaphore API key is not configured.']);
            return;
        }

        $response = Http::asForm()->retry(3, 1000)->timeout(20)->post(config('services.semaphore.url'), [
            'apikey' => config('services.semaphore.key'),
            'number' => $sms->recipient,
            'message' => $sms->message,
            'sendername' => config('services.semaphore.sender_name'),
        ])->throw();

        $payload = $response->json();
        $sms->update(['status'=>'Sent','provider_reference'=>data_get($payload,'0.message_id'),'sent_at'=>now(),'error_message'=>null]);
    }

    public function failed(Throwable $exception): void
    {
        SmsMessage::whereKey($this->smsMessageId)->update(['status'=>'Failed','error_message'=>str($exception->getMessage())->limit(1000)]);
    }
}

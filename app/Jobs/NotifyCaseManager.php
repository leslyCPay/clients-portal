<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class NotifyCaseManager implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly object $caseManager) {}

    public function handle(): void
    {
        $this->sendEmail();
        $this->sendSms();
    }

    private function sendEmail(): void
    {
        Mail::send([], [], function ($message) {
            $date_today = date("Y-m-d");
            $message->to($this->caseManager->email, $this->caseManager->name)
                ->subject('Case '.$this->caseManager->case_id.' New File Uploaded - '.$date_today)
                ->html("
                        <p>Hello {$this->caseManager->name},</p>
                        <p>A new file has been uploaded to {$this->caseManager->case_id} and is pending your review.</p>
                        <p><b>Name of file uploaded:</b></p>
                        <p>> {$this->caseManager->files_name}</p>
                        <p>Please log in to the PMC to view the document.</p>
                        <br>
                        <p>Best regards,<br>PMC System</p>
                    ");
        });
    }

    private function sendSms(): void
    {
        $twilio = new \Twilio\Rest\Client(
            config('services.twilio.sid'),
            config('services.twilio.token')
        );

        $twilio->messages->create(
            $this->caseManager->phone,
            [
                'from' => config('services.twilio.from'),
                'body' => "Hello {$this->caseManager->name}, a new file has been uploaded to {$this->caseManager->case_id} and is pending your review. Filename: {$this->caseManager->files_name}",
            ]
        );
    }









}

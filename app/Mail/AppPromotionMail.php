<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppPromotionMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $store;
    public string $type;

    public function __construct(string $store, string $type)
    {
        $this->store = $store;
        $this->type = $type;
    }

    public function build()
    {
        return $this->subject("Boost Your Store with {$this->type} 🚀")
            ->view('emails.app_promotion');
    }
}

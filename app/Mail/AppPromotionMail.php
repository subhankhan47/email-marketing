<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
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
        return $this->subject("Helping {$this->store} to grow faster and increase Average Order Value")
            ->view('emails.app_promotion')
            ->with([
                'store' => $this->store,
                'type'  => $this->type,
            ]);
    }
}

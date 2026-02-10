<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Condominium;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminAssignmentNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $condominium;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, Condominium $condominium)
    {
        $this->user = $user;
        $this->condominium = $condominium;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("Acceso concedido a {$this->condominium->name}")
                    ->view('emails.admin-assignment');
    }
}

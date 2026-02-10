<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Condominium;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $tempPassword;
    public $condominium;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, string $tempPassword, Condominium $condominium)
    {
        $this->user = $user;
        $this->tempPassword = $tempPassword;
        $this->condominium = $condominium;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("Invitación a administrar {$this->condominium->name}")
                    ->view('emails.admin-invitation');
    }
}

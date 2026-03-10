<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Unit;
use App\Models\Condominium;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResidentInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $tempPassword;
    public $condominium;
    public $unit;

    public function __construct(User $user, string $tempPassword, Condominium $condominium, Unit $unit)
    {
        $this->user = $user;
        $this->tempPassword = $tempPassword;
        $this->condominium = $condominium;
        $this->unit = $unit;
    }

    public function build()
    {
        return $this->subject("Bienvenido a {$this->condominium->name} - Condolink")
                    ->view('emails.resident-invitation');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationSent extends Notification
{
    use Queueable;

    public $password;

    /**
     * Create a new notification instance.
     */
    public function __construct($password)
    {
        $this->password = $password;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Invitación a Condolink - Acceso Inicial')
                    ->greeting('¡Hola ' . $notifiable->name . '!')
                    ->line('Has sido invitado a formar parte de Condolink.')
                    ->line('Para acceder por primera vez, utiliza el siguiente código como contraseña temporal:')
                    ->line('**' . $this->password . '**')
                    ->line('Al iniciar sesión, se te pedirá que cambies esta contraseña por una segura.')
                    ->action('Acceder a la App', url('/')) // O deep link a la app móvil
                    ->line('Gracias por usar nuestra aplicación!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}

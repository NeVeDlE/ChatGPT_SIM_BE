<?php


namespace App\Notifications\User;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordSetupNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected string $link) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Set Your Account Password')
            ->line('An account was created for you. Click below to choose your password:')
            ->action('Set Password', $this->link)
            ->line('This link expires in 24 hours.');
    }
}

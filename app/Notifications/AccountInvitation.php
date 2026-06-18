<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountInvitation extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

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
        $url = route('invite.setup', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $hours = (int) round(config('auth.passwords.invites.expire') / 60);

        return (new MailMessage)
            ->subject('Your '.config('app.name').' account is ready')
            ->greeting('Welcome to '.config('app.name').'!')
            ->line('An account has been created for you on the farm board. Set a password to get started.')
            ->action('Set your password', $url)
            ->line("This invite link expires in {$hours} hours.")
            ->line("If you weren't expecting this, you can ignore this email.");
    }
}

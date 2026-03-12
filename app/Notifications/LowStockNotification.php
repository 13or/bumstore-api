<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(public array $items) {}

    public function via($notifiable): array
    {
        return ['database']; // ou ['mail','database']
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'LOW_STOCK',
            'items' => $this->items,
            'message' => 'Stock bas détecté',
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BUMSTORE: Alerte stock bas')
            ->line('Certains produits sont en dessous du stock minimum.')
            ->line('Consultez le dashboard.');
    }
}

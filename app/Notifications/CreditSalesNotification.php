<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CreditSalesNotification extends Notification
{
    public function __construct(public array $sales) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'CREDIT_SALES',
            'message' => 'Ventes à crédit en attente',
            'sales' => $this->sales,
        ];
    }
}

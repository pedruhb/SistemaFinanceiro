<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BudgetAlert extends Notification
{
    use Queueable;

    public $category;
    public $percentage;

    public function __construct($category, $percentage)
    {
        $this->category = $category;
        $this->percentage = $percentage;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'percentage' => $this->percentage,
            'message' => "Atenção: Você atingiu {$this->percentage}% do orçamento definido para {$this->category} neste mês."
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['direction', 'reference', 'mail_date', 'correspondent', 'subject', 'department', 'status', 'notes'])]
class Correspondence extends Model
{
    public const DIRECTIONS = ['incoming' => 'Entrant', 'outgoing' => 'Sortant'];

    public const STATUSES = [
        'incoming' => ['received' => 'Reçu', 'processing' => 'En traitement', 'processed' => 'Traité'],
        'outgoing' => ['sent' => 'Envoyé', 'delivered' => 'Réception confirmée', 'returned' => 'Retourné'],
    ];

    protected function casts(): array
    {
        return ['mail_date' => 'date'];
    }
}

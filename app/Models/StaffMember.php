<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['matricule', 'last_name', 'first_name', 'position', 'department', 'start_date', 'status', 'email', 'phone'])]
class StaffMember extends Model
{
    public const STATUSES = [
        'active' => 'En poste',
        'leave' => 'En congé',
        'departed' => 'Départ définitif',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }
}

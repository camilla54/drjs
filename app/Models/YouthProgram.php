<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'objectives', 'manager', 'starts_on', 'ends_on', 'status', 'progress'])]
class YouthProgram extends Model
{
    public const STATUSES = [
        'planned' => 'Planifié',
        'ongoing' => 'En cours',
        'suspended' => 'Suspendu',
        'completed' => 'Terminé',
        'cancelled' => 'Annulé',
    ];

    public const FIXED_PROGRESS = ['planned' => 0, 'completed' => 100];

    public function beneficiaries(): BelongsToMany
    {
        return $this->belongsToMany(Beneficiary::class, 'program_enrollments')->withTimestamps();
    }

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'progress' => 'integer',
            'version' => 'integer',
        ];
    }
}

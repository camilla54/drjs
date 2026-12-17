<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'type', 'discipline', 'starts_on', 'ends_on', 'venue', 'organizer', 'status'])]
class SportsActivity extends Model
{
    public const TYPES = ['activity' => 'Activité', 'competition' => 'Compétition'];

    public const STATUSES = [
        'planned' => 'Planifiée',
        'ongoing' => 'En cours',
        'completed' => 'Terminée',
        'cancelled' => 'Annulée',
    ];

    public const CLOSED = ['completed', 'cancelled'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status_history' => 'array',
        ];
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(SportsOrganization::class, 'activity_participants', 'activity_id', 'organization_id');
    }
}

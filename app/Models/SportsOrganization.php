<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'type', 'registration_number', 'discipline', 'municipality', 'address', 'contact_name', 'email', 'phone'])]
class SportsOrganization extends Model
{
    public const TYPES = [
        'club' => 'Club',
        'association' => 'Association sportive',
    ];
}

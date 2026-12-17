<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['last_name', 'first_name', 'municipality', 'phone'])]
class Beneficiary extends Model
{
    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(YouthProgram::class, 'program_enrollments')->withTimestamps();
    }
}

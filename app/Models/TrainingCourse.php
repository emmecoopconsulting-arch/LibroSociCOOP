<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'provider', 'held_on', 'expires_on'])]
class TrainingCourse extends Model
{
    protected function casts(): array
    {
        return ['held_on' => 'date', 'expires_on' => 'date'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SocioDocument::class);
    }
}

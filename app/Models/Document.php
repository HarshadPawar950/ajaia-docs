<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Document extends Model
{
    protected $fillable = ['title', 'content'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Users (other than the owner) who were granted access. */
    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function canBeAccessedBy(User $user): bool
    {
        return $this->isOwnedBy($user)
            || $this->collaborators()->whereKey($user->id)->exists();
    }

    public function scopeSharedWith(Builder $query, User $user): Builder
    {
        return $query->whereHas('collaborators', fn ($q) => $q->whereKey($user->id));
    }
}

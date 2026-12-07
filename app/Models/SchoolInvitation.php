<?php

namespace App\Models;

use App\Enums\SchoolRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Undangan bergabung ke sekolah. Token disimpan sebagai hash SHA-256; token
 * mentah hanya dikirim lewat email dan tidak dapat dipulihkan dari database.
 */
#[Fillable(['school_id', 'email', 'role', 'token', 'invited_by', 'expires_at', 'accepted_at'])]
class SchoolInvitation extends Model
{
    protected function casts(): array
    {
        return [
            'role' => SchoolRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

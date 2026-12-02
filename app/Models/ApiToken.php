<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $token
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User $user
 */
#[Fillable(['user_id', 'token', 'expires_at', 'last_used_at'])]
#[Hidden(['token'])]
class ApiToken extends Model
{
    /**
     * Number of days a newly issued token remains valid.
     */
    public const LIFETIME_DAYS = 30;

    /**
     * Get the user that owns the token.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Issue a new plain-text token for the given user.
     *
     * Only the SHA-256 hash is persisted; the plain-text token is returned once.
     *
     * @return array{0: self, 1: string}
     */
    public static function issue(User $user): array
    {
        $plainTextToken = bin2hex(random_bytes(32));

        $token = $user->apiTokens()->create([
            'token' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(self::LIFETIME_DAYS),
        ]);

        return [$token, $plainTextToken];
    }

    /**
     * Find a valid (non-expired) token using its plain-text value.
     */
    public static function findValid(string $plainTextToken): ?self
    {
        return static::query()
            ->with('user')
            ->where('token', hash('sha256', $plainTextToken))
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();
    }

    /**
     * Determine whether the token has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }
}

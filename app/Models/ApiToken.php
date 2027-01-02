<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $table = 'api_tokens';

    protected $fillable = [
        'id_pengguna',
        'name',
        'token',
        'last_used_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public static function ensureTableExists(): void
    {
        if (! Schema::hasTable('api_tokens')) {
            Schema::create('api_tokens', function (Blueprint $table): void {
                $table->id();
                $table->char('id_pengguna', 10)->index();
                $table->string('name', 100)->default('api');
                $table->string('token', 64)->unique();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Issue a new personal API token for the given user.
     *
     * @return array{plain_text_token: string, token_model: self}
     */
    public static function issueFor(Pengguna $user, string $name = 'postman', int $ttlDays = 30): array
    {
        self::ensureTableExists();

        $plain = Str::random(64);
        $hashed = hash('sha256', $plain);

        $model = self::create([
            'id_pengguna' => $user->id_pengguna,
            'name' => mb_substr(trim($name) ?: 'postman', 0, 100),
            'token' => $hashed,
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return [
            'plain_text_token' => $plain,
            'token_model' => $model,
        ];
    }

    public static function findValidToken(string $plainTextToken): ?self
    {
        if ($plainTextToken === '') {
            return null;
        }

        self::ensureTableExists();

        $record = self::with('pengguna.kampus')
            ->where('token', hash('sha256', $plainTextToken))
            ->first();

        if (! $record || ! $record->pengguna) {
            return null;
        }

        if ($record->expires_at && $record->expires_at->isPast()) {
            $record->delete();

            return null;
        }

        return $record;
    }
}

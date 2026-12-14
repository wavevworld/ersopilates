<?php

namespace App\Models;

use App\Enums\BookingGoal;
use App\Enums\ReferralSource;
use Database\Factories\SessionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'email', 'phone', 'service_id', 'goal', 'referral_source', 'message'])]
class SessionRequest extends Model
{
    /** @use HasFactory<SessionRequestFactory> */
    use HasFactory;

    use MassPrunable;

    /** Requests hold personal (often health-related) details, so keep them only this long. */
    public const RETENTION_DAYS = 180;

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function markHandled(): void
    {
        $this->forceFill(['handled_at' => now()])->save();
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unhandled(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
            'goal' => BookingGoal::class,
            'referral_source' => ReferralSource::class,
        ];
    }
}

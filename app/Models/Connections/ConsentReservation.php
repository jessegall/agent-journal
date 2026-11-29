<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Connections\ConsentReservationMade;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Connect attempt's place in its client's consent: made before the browser goes to the provider, and live while the
 * attempt is neither ended nor past its deadline, so a grant-wide cleanup waits for it to drain.
 *
 * @property string $id
 * @property string $attempt_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_consent_reservations')]
final class ConsentReservation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Reserves the attempt's consent once; reserving it again keeps the first.
     */
    public static function create(ConnectAttempt $attempt): self
    {
        $reservation = new self();
        $reservation->setAttribute($reservation->getKeyName(), $reservation->newUniqueId());
        $reservation->attempt_id = $attempt->id;

        if ($reservation->insertIfAbsent()) {
            $reservation->raise(new ConsentReservationMade($reservation->id, $attempt->id));
        }

        return self::findOfAttempt($attempt->id);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ConnectAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ConnectAttempt::class, 'attempt_id');
    }

    // ----------[ Queries ]----------

    /**
     * Whether any attempt at the application's client may still bring a fresh consent back.
     */
    public static function hasLiveOf(string $applicationId, CarbonImmutable $now): bool
    {
        return self::query()->ofApplication($applicationId)->whileAttemptOpen($now)->exists();
    }

    public static function findOfAttempt(string $attemptId): self
    {
        return self::query()->ofAttempt($attemptId)->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofApplication(Builder $query, string $applicationId): void
    {
        $query->whereHas('attempt', fn (Builder $attempts) => $attempts->ofApplication($applicationId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAttempt(Builder $query, string $attemptId): void
    {
        $query->where('attempt_id', $attemptId);
    }

    /**
     * The reservations whose attempt has neither ended nor passed its deadline.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whileAttemptOpen(Builder $query, CarbonImmutable $now): void
    {
        $query->whereHas('attempt', fn (Builder $attempts) => $attempts->openAt($now));
    }
}

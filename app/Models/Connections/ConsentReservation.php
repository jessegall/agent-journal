<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Events\Connections\ConsentReservationMade;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * A Connect attempt's place in its client's consent: made before the browser goes to the provider, and live while the
 * attempt is neither ended nor past its deadline, so a grant-wide cleanup waits for it to drain.
 *
 * @property string $id
 * @property string $application_id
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

    // ----------[ Constructors ]----------

    /**
     * Reserves the attempt's consent once; reserving it again keeps the first.
     */
    public static function reserve(ConnectAttempt $attempt): self
    {
        $reservation = new self();
        $reservation->setAttribute($reservation->getKeyName(), $reservation->newUniqueId());
        $reservation->application_id = $attempt->application_id;
        $reservation->attempt_id = $attempt->id;

        if ($reservation->insertIfAbsent()) {
            $reservation->raise(new ConsentReservationMade($reservation->id, $attempt->id));
        }

        return self::query()->where('attempt_id', $attempt->id)->sole();
    }

    // ----------[ Queries ]----------

    /**
     * Whether any attempt at the application's client may still bring a fresh consent back.
     */
    public static function hasLiveOf(string $applicationId, CarbonImmutable $now): bool
    {
        $ended = array_map(fn (AttemptPhase $phase) => $phase->value, AttemptPhase::ended());

        return self::query()
            ->where('application_id', $applicationId)
            ->whereIn('attempt_id', fn ($attempts) => $attempts
                ->select('id')
                ->from('integration_attempts')
                ->whereNotIn('phase', $ended)
                ->where('expires_at', '>', $now))
            ->exists();
    }
}

<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\HandoffStep;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * One one-use ticket of a Connect's browser steps, kept only as its digest: it is spent once, by the step it was made
 * for, before its deadline, and a copied or replayed link finds nothing to spend.
 *
 * @property string $id
 * @property string $ticket_digest
 * @property string $attempt_id
 * @property HandoffStep $step
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $used_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_handoffs')]
final class IntegrationHandoff extends JournalModel implements ReadableModel
{
    use BoundedReads;

    public const int MINUTES = 5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => HandoffStep::class,
            'expires_at' => 'immutable_datetime',
            'used_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Makes a ticket for the attempt's step and answers it; only its digest is kept.
     */
    public static function mint(ConnectAttempt $attempt, HandoffStep $step, CarbonImmutable $now): string
    {
        $ticket = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $handoff = new self();
        $handoff->ticket_digest = hash('sha256', $ticket);
        $handoff->attempt_id = $attempt->id;
        $handoff->step = $step;
        $handoff->expires_at = $now->addMinutes(self::MINUTES);
        $handoff->saveAndAssert();

        return $ticket;
    }

    // ----------[ Mutations ]----------

    /**
     * Spends the ticket for its step and answers its attempt, once the check of what else the step needs passed; a
     * ticket spent before, for another step or past its deadline spends nothing, and a failed check leaves it unspent.
     *
     * @param  Closure(ConnectAttempt): void  $check  refuses, by throwing, an attempt the step cannot go on with
     */
    public static function spend(string $ticket, HandoffStep $step, CarbonImmutable $now, Closure $check): ConnectAttempt
    {
        $handoff = self::query()
            ->where('ticket_digest', hash('sha256', $ticket))
            ->where('step', $step->value)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->firstOr(fn () => throw IntegrationAttemptRefused::ticketSpent());
        $attempt = ConnectAttempt::query()->findOrFail($handoff->attempt_id);

        $check($attempt);

        $spent = self::query()
            ->whereKey($handoff->id)
            ->whereNull('used_at')
            ->update(['used_at' => $now, 'updated_at' => $now]);

        if ($spent !== 1) {
            throw IntegrationAttemptRefused::ticketSpent();
        }

        return $attempt;
    }
}

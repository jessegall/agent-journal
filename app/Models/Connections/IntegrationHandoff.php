<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\HandoffStep;
use App\Events\Connections\IntegrationHandoffIssued;
use App\Events\Connections\IntegrationHandoffSpent;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One one-use code of a Connect's browser steps, kept only as its digest: it is spent once, by the step it was made
 * for, before its deadline, and a copied or replayed link finds nothing to spend.
 *
 * @property string $id
 * @property string $code_digest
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
    use Linkable;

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
     * Makes a code for the attempt's step and answers it; only its digest is kept.
     */
    public static function create(ConnectAttempt $attempt, HandoffStep $step, CarbonImmutable $now): string
    {
        $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $handoff = new self();
        $handoff->code_digest = hash('sha256', $code);
        $handoff->attempt_id = $attempt->id;
        $handoff->step = $step;
        $handoff->expires_at = $now->addMinutes(self::MINUTES);
        $handoff->saveAndAssert();
        $handoff->raise(new IntegrationHandoffIssued($handoff->id, $attempt->id));

        return $code;
    }

    // ----------[ Mutations ]----------

    /**
     * Spends the code, once; the caller holds its row locked, so a second spend of it finds it used.
     */
    public function markSpent(CarbonImmutable $now): void
    {
        $this->assertUnspent($now);
        $this->used_at = $now;
        $this->saveAndAssert();
        $this->raise(new IntegrationHandoffSpent($this->id, $this->attempt_id));
    }

    // ----------[ Asserts ]----------

    /**
     * @throws IntegrationAttemptRefused when the code was spent before or its deadline passed
     */
    private function assertUnspent(CarbonImmutable $now): void
    {
        if ($this->used_at !== null || ! $this->expires_at->isAfter($now)) {
            throw IntegrationAttemptRefused::codeSpent();
        }
    }

    // ----------[ Queries ]----------

    /**
     * The code's row for its step, locked for its spend; a code of another step or none at all is refused.
     */
    public static function findLockedOfCode(string $code, HandoffStep $step): self
    {
        return self::query()
            ->ofCode($code, $step)
            ->lockForUpdate()
            ->firstOr(IntegrationAttemptRefused::throwing()->codeSpent());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofCode(Builder $query, string $code, HandoffStep $step): void
    {
        $query->where('code_digest', hash('sha256', $code))->where('step', $step->value);
    }
}

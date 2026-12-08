<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\AttemptSelection;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\AttemptStatus;
use App\Bus\Routines\Enums\SendStatus;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasUlidKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $entry_id
 * @property ActionDirection $direction
 * @property int $generation
 * @property string $resource_key
 * @property AttemptStatus $dispatch_state
 * @property SendStatus $send_state
 * @property string|null $reconciliation_outcome
 * @property-read RoutineEntry $entry
 *
 * @mixin \Eloquent
 */
final class RoutineAttempt extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;

    public $timestamps = false;

    protected $table = 'routine_attempts';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ActionDirection::class,
            'generation' => 'integer',
            'dispatch_state' => AttemptStatus::class,
            'send_state' => SendStatus::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Claims the attempt for sending.
     */
    public function claim(): void
    {
        $this->dispatch_state = AttemptStatus::Claimed;
        $this->send_state = SendStatus::Sending;
        $this->save();
    }

    /**
     * Revokes the attempt, so it is never sent.
     */
    public function revoke(): void
    {
        $this->dispatch_state = AttemptStatus::Revoked;
        $this->save();
    }

    /**
     * Settles the attempt as confirmed after its send was reconciled.
     */
    public function reconcile(): void
    {
        $this->dispatch_state = AttemptStatus::Settled;
        $this->send_state = SendStatus::Reconciled;
        $this->reconciliation_outcome = 'confirmed';
        $this->save();
    }

    // ----------[ Internals ]----------

    private function fillRequest(AttemptSelection $selection, string $resourceKey): void
    {
        $this->entry_id = $selection->identity->entryId;
        $this->direction = $selection->identity->direction;
        $this->generation = $selection->generation;
        $this->resource_key = $resourceKey;
        $this->dispatch_state = AttemptStatus::Ready;
        $this->send_state = SendStatus::Unsent;
    }

    // ----------[ Queries ]----------

    public static function ready(AttemptSelection $selection, string $resourceKey): self
    {
        $attempt = new self();
        $attempt->fillRequest($selection, $resourceKey);
        $attempt->save();

        return $attempt;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forAttempt(Builder $query, AttemptSelection $selection): void
    {
        $query->where('entry_id', $selection->identity->entryId)
            ->where('direction', $selection->identity->direction)
            ->where('generation', $selection->generation);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unresolvedFor(Builder $query, string $entryId): void
    {
        $query->where('entry_id', $entryId)->whereIn('dispatch_state', [AttemptStatus::Ready, AttemptStatus::Claimed]);
    }

    /**
     * The entry the record belongs to.
     *
     * @return BelongsTo<RoutineEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(RoutineEntry::class, 'entry_id');
    }
}

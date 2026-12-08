<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\ReceiptKey;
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
 * @property string $command_type
 * @property int $command_version
 * @property OutcomeTag $outcome_tag
 * @property array<array-key, mixed>|null $result
 * @property string|null $failure_code
 * @property-read RoutineEntry $entry
 *
 * @mixin \Eloquent
 */
final class RoutineCommandReceipt extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;

    public $timestamps = false;

    protected $table = 'routine_command_receipts';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ActionDirection::class,
            'command_version' => 'integer',
            'outcome_tag' => OutcomeTag::class,
            'result' => 'array',
        ];
    }

    // ----------[ Internals ]----------

    /**
     * @param  array<string, mixed>|null  $result
     */
    private function fillOutcome(ReceiptKey $key, OutcomeTag $tag, array|null $result = null, string|null $failure = null): void
    {
        $this->entry_id = $key->identity->entryId;
        $this->direction = $key->identity->direction;
        $this->command_type = $key->command->name;
        $this->command_version = $key->command->version;
        $this->outcome_tag = $tag;
        $this->result = $result;
        $this->failure_code = $failure;
    }

    // ----------[ Queries ]----------

    /**
     * @param  array<string, mixed>|null  $result
     */
    public static function record(ReceiptKey $key, OutcomeTag $tag, array|null $result = null, string|null $failure = null): self
    {
        $receipt = new self();
        $receipt->fillOutcome($key, $tag, $result, $failure);
        $receipt->save();

        return $receipt;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forIdentity(Builder $query, ActionIdentity $identity): void
    {
        $query->where('entry_id', $identity->entryId)->where('direction', $identity->direction);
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

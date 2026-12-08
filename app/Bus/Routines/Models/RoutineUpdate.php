<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Enums\UpdateStatus;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\UpdateMessage;
use App\Bus\Routines\UpdateSelection;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasUlidKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $run_id
 * @property string $message_key
 * @property string $method
 * @property int $version
 * @property array<array-key, mixed> $input
 * @property CarbonImmutable $accepted_at
 * @property UpdateStatus $status
 * @property string|null $suspended_entry_id
 * @property int|null $delivery_sequence
 * @property OutcomeTag|null $outcome_tag
 * @property array<array-key, mixed>|null $reply
 * @property string|null $failure_code
 * @property-read UpdateMessage $message
 * @property-read RoutineRun $run
 * @property-read RoutineEntry|null $suspendedEntry
 * @property-read RoutineType $update_type
 *
 * @mixin \Eloquent
 */
final class RoutineUpdate extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;

    public $timestamps = false;

    protected $table = 'routine_updates';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input' => 'array',
            'version' => 'integer',
            'accepted_at' => 'immutable_datetime',
            'status' => UpdateStatus::class,
            'delivery_sequence' => 'integer',
            'outcome_tag' => OutcomeTag::class,
            'reply' => 'array',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Starts delivering the update to the suspended step at this place in the run.
     */
    public function deliver(RoutineEntry $suspension, int $sequence): void
    {
        $this->suspended_entry_id = $suspension->id;
        $this->delivery_sequence = $sequence;
        $this->status = UpdateStatus::Delivering;
        $this->save();
    }

    /**
     * Settles the update with how it ended, its reply or its failure code.
     *
     * @param  array<string, mixed>|null  $reply
     */
    public function settle(OutcomeTag $tag, array|null $reply = null, string|null $code = null): void
    {
        $this->status = UpdateStatus::Settled;
        $this->outcome_tag = $tag;
        $this->reply = $reply;
        $this->failure_code = $code;
        $this->save();
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<UpdateMessage, never>
     */
    protected function message(): Attribute
    {
        return Accessor::get(fn () => new UpdateMessage($this->run_id, $this->message_key));
    }

    /**
     * @return Attribute<RoutineType, never>
     */
    protected function updateType(): Attribute
    {
        return Accessor::get(fn () => new RoutineType($this->method, $this->version));
    }

    // ----------[ Internals ]----------

    /**
     * @param  array<string|int, mixed>  $input
     */
    private function fillMessage(string $runId, string $key, RoutineType $type, array $input): void
    {
        $this->run_id = $runId;
        $this->message_key = $key;
        $this->method = $type->name;
        $this->version = $type->version;
        $this->input = $input;
        $this->accepted_at = CarbonImmutable::now();
        $this->status = UpdateStatus::Accepted;
    }

    // ----------[ Queries ]----------

    /**
     * @param  array<string|int, mixed>  $input
     */
    public static function accept(string $runId, string $key, RoutineType $type, array $input): self
    {
        $update = new self();
        $update->fillMessage($runId, $key, $type, $input);
        $update->save();

        return $update;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forDelivery(Builder $query, UpdateSelection $selection): void
    {
        $query->where('run_id', $selection->runId);

        if ($selection->deadlineAt !== null) {
            $query->where('accepted_at', '<', $selection->deadlineAt);
        }

        if ($selection->suspensionId === null) {
            $query->whereNull('suspended_entry_id')->orderBy('accepted_at')->orderBy('id');

            return;
        }

        $query->where('suspended_entry_id', $selection->suspensionId)
            ->where('delivery_sequence', '>', $selection->afterSequence)
            ->orderBy('delivery_sequence');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMessage(Builder $query, UpdateMessage $message): void
    {
        $query->where('run_id', $message->runId)->where('message_key', $message->key);
    }

    /**
     * The run the record belongs to.
     *
     * @return BelongsTo<RoutineRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(RoutineRun::class, 'run_id');
    }

    /**
     * The suspended entry the record belongs to.
     *
     * @return BelongsTo<RoutineEntry, $this>
     */
    public function suspendedEntry(): BelongsTo
    {
        return $this->belongsTo(RoutineEntry::class, 'suspended_entry_id');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Inboxes\Models\Inbox;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Events\RunPresentationChanged;
use Domain\Chat\Resources\ProcessCardResource;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * The chat a run may show in and the last presentation written for it.
 *
 * @property string $id
 * @property string $inbox_id
 * @property CarbonImmutable|null $first_visible_at
 * @property RunPresentation|null $presentation
 * @property int $revision
 * @property-read Chat $chat
 * @property-read Inbox $inbox
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProcessCard extends JournalModel
{
    use Linkable;

    public $timestamps = false;

    protected $attributes = ['revision' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'first_visible_at' => 'immutable_datetime',
            'presentation' => RunPresentation::class,
            'revision' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(Chat $chat, string $runId): self
    {
        $card = new self();
        $card->id = $runId;
        $card->inbox_id = $chat->id;
        $card->saveAndAssert();

        return $card;
    }

    // ----------[ Mutations ]----------

    /** Saves the visible status and publishes its new revision. */
    public function present(ProcessRun $run, RunPresentation $next): void
    {
        if (! $this->changesTo($next)) {
            return;
        }

        $now = CarbonImmutable::now();
        $firstShownAt = $this->first_visible_at ?? $run->watched_accepted_at ?? $run->heartbeat_at ?? $now;
        $this->recordPresentation($next, $firstShownAt);
        $origin = $this->originOf($run, $now);
        $shownAt = $firstShownAt->toIso8601ZuluString('microsecond');
        $this->raise(new RunPresentationChanged($run->id, $this->revision, $next, $shownAt, $origin));
    }

    // ----------[ Predicates ]----------

    public function hasShown(): bool
    {
        return $this->first_visible_at !== null;
    }

    // ----------[ Getters ]----------

    public function asResource(): ProcessCardResource
    {
        return ProcessCardResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class, 'inbox_id');
    }

    // ----------[ Internals ]----------

    private function recordPresentation(RunPresentation $next, CarbonImmutable $firstShownAt): void
    {
        $this->first_visible_at = $firstShownAt;
        $this->presentation = $next;
        $this->revision++;
        $this->saveAndAssert();
    }

    private function changesTo(RunPresentation $next): bool
    {
        $isReopening = $this->presentation?->hasEnded() === true && ! $next->hasEnded();

        return $this->presentation !== $next && ! $isReopening;
    }

    private function originOf(ProcessRun $run, CarbonImmutable $now): ChangeOrigin
    {
        $owner = $run->owningActor();
        $address = FactAddress::agentIn($owner->actorId(), $this->inbox_id);
        $source = RecordIdentity::of($run);

        return ChangeOrigin::of((string) Str::ulid(), $source, $now, $owner, $address);
    }

    /**
     * The inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }
}

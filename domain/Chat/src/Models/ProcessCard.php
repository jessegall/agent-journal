<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Models\ProcessRun;
use App\Records\Contracts\ReadableModel;
use App\Records\Dtos\ReadOrder;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Events\RunPresentationChanged;
use Domain\Chat\Resources\ProcessCardResource;
use Illuminate\Support\Str;

/**
 * The chat a run may show in and the last presentation written for it.
 *
 * @property string $id
 * @property string $inbox_id
 * @property CarbonImmutable|null $first_visible_at
 * @property RunPresentation|null $presentation
 * @property int $revision
 */
final class ProcessCard extends JournalModel implements ReadableModel
{
    use BoundedReads;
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

    public static function create(string $runId, FactAddress $address): self
    {
        $card = new self();
        $card->id = $runId;
        $card->inbox_id = $address->inbox->id;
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

    // ----------[ Transformers ]----------

    public function asResource(): ProcessCardResource
    {
        return ProcessCardResource::from($this);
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

    // ----------[ Queries ]----------

    /**
     * Cards have no timestamps, so they are read in the order of their keys.
     */
    public function defaultReadOrder(): ReadOrder
    {
        return ReadOrder::by([], $this->getKeyName());
    }

    public static function findLockedForRun(string $runId): self|null
    {
        return self::query()->whereKey($runId)->lockForUpdate()->first();
    }
}

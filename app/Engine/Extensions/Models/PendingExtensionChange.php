<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Extensions\Resources\PendingExtensionChangeResource;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Enums\ExtensionChange;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The install or removal of an extension that was approved last: one at a time, open until the updater takes it over,
 * a user stops it or its run is seen.
 *
 * @property string $id
 * @property bool $is_current
 * @property ExtensionChange $type
 * @property string $target_id
 * @property CarbonImmutable $requested_at
 * @property CarbonImmutable|null $handed_over_at
 * @property CarbonImmutable|null $stopped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forTarget(string $targetId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('pending_extension_changes')]
final class PendingExtensionChange extends RootModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ExtensionChange::class,
            'requested_at' => 'immutable_datetime',
            'handed_over_at' => 'immutable_datetime',
            'stopped_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Puts a newly approved change in the place of the last one; refused while that one is open.
     */
    public static function claim(
        ExtensionChange $type,
        string $targetId,
        UpdateStatus $status,
        CarbonImmutable $now,
    ): self {
        $last = self::query()->first();

        if ($last !== null && $last->isOpen($status, $now)) {
            throw UpdateRefused::alreadyRunning();
        }

        $last?->delete();

        $change = new self();

        $change->type = $type;
        $change->target_id = $targetId;
        $change->requested_at = $now;

        $change->save();

        return $change;
    }

    // ----------[ Mutations ]----------

    /**
     * Notes that the updater takes over this change; refused for one that was stopped, replaced or is for another target.
     */
    public static function pickUp(string $changeId, string $targetId, CarbonImmutable $now): void
    {
        // One statement, so a stop that commits meanwhile is never passed over.
        $taken = self::query()
            ->forTarget($targetId)
            ->whereKey($changeId)
            ->whereNull('stopped_at')
            ->update(['handed_over_at' => $now]);

        if ($taken === 0) {
            throw UpdateRefused::changeStopped();
        }
    }

    /**
     * Notes that the updater has taken the change over.
     */
    public function handedOver(CarbonImmutable $now): void
    {
        $this->handed_over_at = $now;

        $this->save();
    }

    /**
     * Notes that a user stopped the change.
     */
    public function stop(CarbonImmutable $now): void
    {
        $this->stopped_at = $now;

        $this->save();
    }

    /**
     * Writes the updater's request for the change.
     */
    public function publishTo(UpdateFolder $folder, CarbonImmutable $now): void
    {
        if ($this->type->is(ExtensionChange::Install)) {
            $folder->requestExtensionInstall($this->target_id, $this->id, $now);

            return;
        }

        $deletesData = $this->type->is(ExtensionChange::UninstallDelete);

        $folder->requestExtensionRemoval($this->target_id, $deletesData, $this->id, $now);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PendingExtensionChangeResource
    {
        return PendingExtensionChangeResource::from($this);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the change still waits for the updater: not taken over, not stopped, and no run of it seen.
     */
    public function isOpen(UpdateStatus $status, CarbonImmutable $now): bool
    {
        if ($this->handed_over_at !== null || $this->stopped_at !== null) {
            return false;
        }

        return ! $this->hasRun($status, $now);
    }

    /**
     * Whether the status is that of a run of this change that ended.
     */
    private function hasRun(UpdateStatus $status, CarbonImmutable $now): bool
    {
        $target = Str::lower($this->target_id);
        $since = $this->requested_at->getTimestamp();

        return ! $status->isUpdating($now)
            && $status->extension->filter(self::isRunSince(?, $target, $since))->isDefined();
    }

    // ----------[ Scopes ]----------

    /**
     * Those the updater has not taken over and nobody stopped.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('handed_over_at')->whereNull('stopped_at');
    }

    /**
     * @param  Builder<self>  $query
     * @param  string  $targetId
     */
    #[Scope]
    protected function forTarget(Builder $query, string $targetId): void
    {
        $query->where('target_id', $targetId);
    }

    /**
     * Whether the run is that of the target and began at or after the moment.
     */
    private static function isRunSince(ExtensionRun $run, string $target, int $since): bool
    {
        return $run->id === $target
            && $run->started->filter(static fn ($at): bool => $at->getTimestamp() >= $since)->isDefined();
    }
}

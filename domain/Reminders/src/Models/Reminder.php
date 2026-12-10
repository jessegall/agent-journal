<?php

declare(strict_types=1);

namespace Domain\Reminders\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Concerns\FindsForUpdate;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Events\ReminderChanged;
use Domain\Reminders\Events\ReminderFinished;
use Domain\Reminders\Exceptions\ReminderEnded;
use Domain\Reminders\Policies\ReminderPolicy;
use Domain\Reminders\Resources\ReminderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $title
 * @property CarbonImmutable $due_at
 * @property ReminderStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ReminderPolicy::class)]
final class Reminder extends JournalModel implements RootModel
{
    use BelongsToOneActor;
    use FindsForUpdate;
    use Linkable;

    /**
     * The most characters a reminder's title holds.
     */
    public const int TITLE_CHARACTER_LIMIT = 255;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'immutable_datetime',
            'status' => ReminderStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open reminder for its owner, due at that moment.
     */
    public static function create(ActorReference $owner, string $title, CarbonImmutable $dueAt): self
    {
        $reminder = new self();
        $reminder->title = $title;
        $reminder->due_at = $dueAt;
        $reminder->status = ReminderStatus::Open;
        $reminder->belongTo($owner);
        $reminder->save();
        $reminder->raise(new ReminderChanged($reminder->id));

        return $reminder;
    }

    // ----------[ Mutations ]----------

    /**
     * Marks an open reminder done; one already done or cancelled is refused.
     *
     * @throws ReminderEnded
     */
    public function finish(): void
    {
        $this->assertWaiting();

        $this->status = ReminderStatus::Done;
        $this->saveAndAssert();
        $this->raise(new ReminderFinished($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReminderResource
    {
        return ReminderResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to finish a reminder that already ended.
     *
     * @throws ReminderEnded
     */
    private function assertWaiting(): void
    {
        if (! $this->status->isWaiting()) {
            throw ReminderEnded::as($this->id, $this->status);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Open reminders first, each group by the moment it is due.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inDueOrder(Builder $query): void
    {
        $query->orderFirstWhere('status', ReminderStatus::Open->value)
            ->orderBy('due_at')
            ->orderBy('id');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Autofill\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Enums\DialogDraftStatus;
use Carbon\CarbonInterface;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Data\DraftFieldData;
use Domain\Autofill\Data\DraftValueData;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Events\DraftCreated;
use Domain\Autofill\Events\DraftUpdated;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Models\Concerns\Api\DraftRelationApi;
use Domain\Autofill\Resources\DraftResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An agent's draft of a creation dialog for an actor: the sentence, the dialog's fields, the chat its drafter answers in
 * and the values it gave, or why it was refused.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $dialog
 * @property DataCollection<int, DraftFieldData> $fields
 * @property string $sentence
 * @property DialogDraftStatus $status
 * @property DataCollection<int, DraftValueData> $values
 * @property ClearableOption<string> $refusal
 * @property ClearableOption<string> $inbox_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox|null $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> createdBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ownedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingInChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> withChat()
 *
 * @mixin \Eloquent
 */
#[Table('drafts')]
#[WithoutPolicy('The tool takes only a draft that waits in the chat the agent works in.')]
final class Draft extends RootModel
{
    use BelongsToOneActor;
    use DraftRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['values' => '[]'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fields' => DataCollection::asCast(DraftFieldData::class),
            'values' => DataCollection::asCast(DraftValueData::class),
            'status' => DialogDraftStatus::class,
            'refusal' => ClearableOption::class,
            'inbox_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft waiting for its drafter in the chat; refused when there is no chat to put its question in.
     *
     * @param  Actor  $actor
     * @param  Option<InboxContract>  $chat
     * @param  CreateDraftData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $chat, CreateDraftData $data): self
    {
        $draft = new self();

        $draft->setActor($actor);
        $draft->setInbox($chat);

        $draft->fillFromData($data);

        $draft->status = $chat->isDefined() ? DialogDraftStatus::Waiting : DialogDraftStatus::Refused;
        $draft->refusal = self::refusalWithout($chat);

        $draft->save();

        $draft->raise(new DraftCreated($draft->id));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Fills the fields with the values the drafter wrote, or refuses the draft it left unfilled; a refusal that comes
     * after the draft was filled changes nothing.
     */
    public function updateWith(UpdateDraftData $data): void
    {
        if ($this->isSettledBefore($data)) {
            return;
        }

        $this->assertWaiting();
        $this->assertHasFields($data->names());

        $this->fillFromData($data);

        $this->refusal = self::refusalOf($this->status);

        $this->save();

        $this->raise(new DraftUpdated($this->id));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the draft.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Getters ]----------

    /**
     * The drafts of the signed-in actor.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        $current = Container::getInstance()->make(CurrentActor::class);

        return self::query()->ownedBy($current->actor()->actorId());
    }

    /**
     * The draft as other code reads it.
     */
    #[Override]
    public function asResource(): DraftResource
    {
        return DraftResource::from($this);
    }

    /**
     * The draft as the creation dialog reads it.
     */
    public function asDialogDraft(): DialogDraftData
    {
        $values = array_column($this->values->toArray(), 'value', 'name');
        $dialog = DialogReferenceData::from(['key' => $this->dialog]);

        return DialogDraftData::from([
            'id' => $this->id,
            'dialog' => $dialog,
            'status' => $this->status,
            'values' => $values,
            'refusal' => $this->refusal,
        ]);
    }

    /**
     * The names of the dialog's fields.
     *
     * @return list<string>
     */
    public function fieldNames(): array
    {
        return array_column($this->fields->toArray(), 'name');
    }

    /**
     * What the drafter is given: the fields by name and label, the sentence, and to fill them with its tool.
     */
    public function prompt(): string
    {
        $lines = array_map(
            static fn (DraftFieldData $field): string => "- {$field->name}: {$field->label}",
            $this->fields->all(),
        );

        $fields = implode("\n", $lines);

        return __('autofill.prompts.draft', [
            'id' => $this->id,
            'fields' => $fields,
            'sentence' => $this->sentence,
        ]);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to fill a draft that has its answer already.
     */
    private function assertWaiting(): void
    {
        if ($this->status->isNot(DialogDraftStatus::Waiting)) {
            throw DraftRefused::settled();
        }
    }

    /**
     * Refuses names that are no fields of the form.
     *
     * @param  list<string>  $names
     */
    private function assertHasFields(array $names): void
    {
        $fields = $this->fieldNames();
        $unknown = array_values(array_diff($names, $fields));

        if ($unknown !== []) {
            throw DraftRefused::unknownFields($unknown, $fields);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the draft has its result already and the update only refuses it.
     */
    private function isSettledBefore(UpdateDraftData $data): bool
    {
        return $this->status->isNot(DialogDraftStatus::Waiting) && $data->status->is(DialogDraftStatus::Refused);
    }

    /**
     * Why a draft of the status was refused; none for one that was not.
     *
     * @param  DialogDraftStatus  $status
     * @return Option<string>
     */
    private static function refusalOf(DialogDraftStatus $status): Option
    {
        if ($status->isNot(DialogDraftStatus::Refused)) {
            return None::create();
        }

        return new Some(__('autofill.draft.unfilled'));
    }

    /**
     * Why a draft with no chat to put its question in is refused; none when it has a chat.
     *
     * @param  Option<InboxContract>  $chat
     * @return Option<string>
     */
    private static function refusalWithout(Option $chat = new None()): Option
    {
        if ($chat->isDefined()) {
            return None::create();
        }

        return new Some(__('autofill.draft.no_account'));
    }

    // ----------[ Scopes ]----------

    /**
     * The drafts of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function ownedBy(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * The drafts that have a chat their drafter answers in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withChat(Builder $query): void
    {
        $query->whereNotNull('inbox_id');
    }

    /**
     * The drafts that wait for their drafter's answer in the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function waitingInChat(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->where('status', DialogDraftStatus::Waiting->value);
    }

    /**
     * The drafts made before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function createdBefore(Builder $query, CarbonInterface $time): void
    {
        $query->where('created_at', '<=', $time);
    }

    /**
     * Orders the drafts newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}

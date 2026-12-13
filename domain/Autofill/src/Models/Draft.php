<?php

declare(strict_types=1);

namespace Domain\Autofill\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Http\Data\DialogDraftData;
use App\Http\Enums\DialogDraftStatus;
use Carbon\CarbonInterface;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Data\DraftFieldData;
use Domain\Autofill\Data\DraftValueData;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Events\DraftCreated;
use Domain\Autofill\Events\DraftUpdated;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Resources\DraftResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\DataCollection;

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
 * @property Option<string> $refusal
 * @property Option<string> $inbox_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> createdBefore(\Carbon\CarbonInterface $time)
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
final class Draft extends RootModel
{
    /**
     * Why a draft with no chat and no account to start one on is refused.
     */
    private const string NO_ACCOUNT = 'Add an account first, so an agent can draft.';

    /**
     * Why a draft its drafter left unfilled is refused.
     */
    private const string UNFILLED = 'The agent did not fill the fields. Try another sentence.';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'values' => '[]',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fields' => DataCollection::class.':'.DraftFieldData::class,
            'values' => DataCollection::class.':'.DraftValueData::class,
            'status' => DialogDraftStatus::class,
            'refusal' => OptionCast::class,
            'inbox_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft waiting for its drafter in the chat; refused when there is no chat to ask in.
     *
     * @param  Option<string>  $chatId
     * @return self
     */
    public static function create(Actor $actor, CreateDraftData $data, Option $chatId): self
    {
        $draft = new self();

        $draft->fillFromData($data);

        $draft->actor_id = $actor->getKey();
        $draft->inbox_id = $chatId;
        $draft->status = $chatId->isDefined() ? DialogDraftStatus::Waiting : DialogDraftStatus::Refused;
        $draft->refusal = self::refusalWithout($chatId);

        $draft->save();

        $draft->raise(new DraftCreated($draft->id));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Fills the fields with the values the drafter wrote.
     */
    public function fillFields(FillDraftData $data): void
    {
        $this->assertWaiting();
        $this->assertHasFields($data->names());

        $this->fillFromData($data);

        $this->status = DialogDraftStatus::Filled;

        $this->save();

        $this->raise(new DraftUpdated($this->id));
    }

    /**
     * Refuses the draft when its drafter left it unfilled; one with its answer stays as it is.
     */
    public function refuseUnfilled(): void
    {
        if ($this->status !== DialogDraftStatus::Waiting) {
            return;
        }

        $this->status = DialogDraftStatus::Refused;
        $this->refusal = new Some(self::UNFILLED);

        $this->save();

        $this->raise(new DraftUpdated($this->id));
    }

    // ----------[ Getters ]----------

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

        return DialogDraftData::from([
            'id' => $this->id,
            'dialog' => $this->dialog,
            'status' => $this->status,
            'values' => $values,
            'refusal' => $this->refusal->getOrElse(null),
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
     * What the drafter is asked: the fields by name and label, the sentence, and to fill them with its tool.
     */
    public function prompt(): string
    {
        $lines = array_map(static fn (DraftFieldData $field): string => "- {$field->name}: {$field->label}", $this->fields->all());
        $fields = implode("\n", $lines);

        return <<<TEXT
            Fill in a form for me from one sentence. The form is draft {$this->id}. Its fields, by name and label:
            {$fields}

            The sentence: {$this->sentence}

            Fill it with the tool drafts_update. Leave out a field the sentence says nothing about.
            TEXT;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to fill a draft that has its answer already.
     */
    private function assertWaiting(): void
    {
        if ($this->status !== DialogDraftStatus::Waiting) {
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
     * Why a draft with no chat to ask in is refused; none when it has a chat.
     *
     * @param  Option<string>  $chatId
     * @return Option<string>
     */
    private static function refusalWithout(Option $chatId): Option
    {
        if ($chatId->isDefined()) {
            return None::create();
        }

        return new Some(self::NO_ACCOUNT);
    }

    // ----------[ Scopes ]----------

    /**
     * The drafts of the actor.
     *
     * @param  Builder<self>  $query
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

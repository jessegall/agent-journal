<?php

declare(strict_types=1);

namespace Domain\Autofill\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Http\Data\DialogDraftData;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Data\DraftFieldData;
use Domain\Autofill\Data\DraftValueData;
use Domain\Autofill\Data\SettleDraftData;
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
use Spatie\LaravelData\Optional;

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
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'values' => '[]',
    ];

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
        $sentence = trim($data->sentence);
        self::assertSentence($sentence);

        $draft = new self();
        $draft->actor_id = $actor->getKey();
        $draft->dialog = $data->dialog;
        $draft->fields = DraftFieldData::collect($data->fields, DataCollection::class);
        $draft->sentence = $sentence;
        $draft->inbox_id = $chatId;
        $draft->status = $chatId->isDefined() ? DialogDraftStatus::Waiting : DialogDraftStatus::Refused;
        $draft->refusal = self::refusalWithout($chatId);
        $draft->save();
        $draft->raise(new DraftCreated($draft->id));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Sets the drafter's answer: the values it gave, or why it was refused.
     */
    public function updateWith(SettleDraftData $data): void
    {
        $this->status = $data->status;
        $this->values = DraftValueData::collect($data->values, DataCollection::class);

        if (! $data->refusal instanceof Optional) {
            $this->refusal = new Some($data->refusal);
        }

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
     * What the drafter is asked: the fields by name and label, the sentence, and to answer with JSON alone.
     */
    public function prompt(): string
    {
        $lines = array_map(static fn (DraftFieldData $field): string => "- {$field->name}: {$field->label}", $this->fields->all());
        $fields = implode("\n", $lines);

        return <<<TEXT
            Fill in a form for me from one sentence. The form's fields, by name and label:
            {$fields}

            The sentence: {$this->sentence}

            Answer with one JSON object and nothing else: {"values": {"<field name>": "<its text>"}}. Leave out a field the sentence says nothing about.
            TEXT;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a sentence with nothing in it.
     */
    private static function assertSentence(string $sentence): void
    {
        if ($sentence === '') {
            throw DraftRefused::emptySentence();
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

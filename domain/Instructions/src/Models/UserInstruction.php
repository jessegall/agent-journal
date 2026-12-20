<?php

declare(strict_types=1);

namespace Domain\Instructions\Models;

use App\Engine\Actors\Models\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\RootModel;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\DownloadableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Data\UserInstructionActionsData;
use Domain\Instructions\Data\UserInstructionListItemData;
use Domain\Instructions\Data\UserInstructionReaderData;
use Domain\Instructions\Events\UserInstructionCreated;
use Domain\Instructions\Events\UserInstructionDeleted;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Events\UserInstructionUpdated;
use Domain\Instructions\Models\Concerns\Api\UserInstructionRelationApi;
use Domain\Instructions\Resources\UserInstructionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A piece of instructions a user wrote for every agent, read in the user part under its own key.
 *
 * @property string $id
 * @property string $name
 * @property string $body
 * @property string|null $text_digest
 * @property ClearableOption<string> $text_actor_id
 * @property bool $is_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Actor|null $textActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> enabled()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('user_instructions')]
#[ReloadSignal(UserInstructionEvent::class)]
final class UserInstruction extends RootModel implements ActionableRecord, DownloadableRecord, ListedRecord, ReadableRecord, SearchableRecord
{
    use MatchesWords;
    use TracksText;
    use UserInstructionRelationApi;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_enabled' => true];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'text_actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new piece with the given values.
     */
    public static function create(CreateUserInstructionData $data): self
    {
        $instruction = new self();

        $instruction->fillFromData($data);

        $instruction->trackText();

        $instruction->save();

        $instruction->raise(new UserInstructionCreated($instruction->id));

        return $instruction;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the piece by the given values and raises its update event.
     */
    public function updateWith(UpdateUserInstructionData $data): void
    {
        $this->fillFromData($data);
        $this->trackText();
        $this->save();
        $this->raise(new UserInstructionUpdated($this->id));
    }

    /**
     * Deletes the piece and raises its event.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new UserInstructionDeleted($this->id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The text actor of the user instruction.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function textActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function searchedAttributes(): array
    {
        return ['name', 'body'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'instructions.index', $this->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UserInstructionResource
    {
        return UserInstructionResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return UserInstructionListItemData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return UserInstructionReaderData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return UserInstructionActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadName(): string
    {
        $slug = Str::slug($this->name);

        return "{$slug}.md";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadBody(): Option
    {
        return new Some($this->body);
    }

    /**
     * Whether agents read the piece, in words.
     */
    public function stateLabel(): string
    {
        if ($this->is_enabled) {
            return __('instructions.state.enabled');
        }

        return __('instructions.state.disabled');
    }

    /**
     * The piece as the composer reads it: in the user part, keyed by its id, so two of one name stay two.
     */
    public function asInstruction(): Instruction
    {
        $text = "# {$this->name}\n\n{$this->body}";

        return Instruction::ofUser($this->instructionKey(), $text, $this->text_actor_id);
    }

    /**
     * The key the piece has in the agents' instructions.
     */
    public function instructionKey(): string
    {
        return "user/{$this->id}";
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function trackedText(): string
    {
        return implode("\n", [$this->name, $this->body]);
    }

    // ----------[ Scopes ]----------

    /**
     * The pieces in the order the list shows them: the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The pieces that are switched on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('is_enabled', true);
    }
}

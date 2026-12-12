<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\ScriptActionsData;
use Domain\Scripts\Data\ScriptListItemData;
use Domain\Scripts\Data\ScriptReaderData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Models\Concerns\Api\ScriptRelationApi;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * A saved script: its name and its source, which reads as the script language. The root of the Scripts domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $working_copy
 * @property-read Collection<int, ScriptRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Collection<int, ScriptTestRun> $testRuns
 * @property-read int|null $test_runs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('scripts')]
final class Script extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use MatchesWords;
    use ScriptRelationApi;

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    #[Override]
    protected function casts(): array
    {
        return [
            'working_copy' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the script and its first revision, with the actor as its owner.
     */
    public static function create(Actor $actor, CreateScriptData $data): self
    {
        $name = trim($data->name);
        self::assertNameAndSource($name, $data->source);

        $script = new self();
        $script->actor_id = $actor->getKey();
        $script->name = $name;
        $script->source = $data->source;
        $script->save();
        $script->createRevision($actor);
        $script->raise(new ScriptCreated($script->id));

        return $script;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the script to the given values; a new source becomes its next revision and the text being edited.
     */
    public function updateWith(Actor $actor, UpdateScriptData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->workingCopy instanceof Optional) {
            $this->working_copy = new Some($data->workingCopy);
        }

        if (! $data->source instanceof Optional) {
            self::assertReadable($data->source);
            $this->source = $data->source;
            $this->working_copy = new Some($data->source);
        }

        $isSourceChanged = $this->isDirty('source');
        $this->save();

        if ($isSourceChanged) {
            $this->createRevision($actor);
        }

        $this->raise(new ScriptUpdated($this->id));
    }

    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ScriptDeleted($this->id));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * The text being edited: the working copy kept as it is typed, or the source before anything was typed.
     */
    public function workingCopy(): string
    {
        return $this->working_copy->getOrElse($this->source);
    }

    /**
     * The working copy read into its handlers; refused while it does not compile.
     */
    public function parsedWorkingCopy(): ParsedScript
    {
        self::assertReadable($this->workingCopy());

        return ScriptParser::parse($this->workingCopy());
    }

    #[Override]
    public function asResource(): ScriptResource
    {
        return ScriptResource::from($this);
    }

    /**
     * The script with its owner and its source.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ScriptReaderData::from($this);
    }

    /**
     * The script as an item of the scripts list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ScriptListItemData::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The revisions of the script's source; the newest is the one that runs.
     *
     * @return HasMany<ScriptRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ScriptRevision::class);
    }

    /**
     * The revisions of the script, the newest first.
     *
     * @return HasMany<ScriptRevision, $this>
     */
    public function newestRevisions(): HasMany
    {
        return $this->revisions()->newestNumberFirst();
    }

    /**
     * The test runs of the script.
     *
     * @return HasMany<ScriptTestRun, $this>
     */
    public function testRuns(): HasMany
    {
        return $this->hasMany(ScriptTestRun::class);
    }

    /**
     * The test runs of the script, the newest first.
     *
     * @return HasMany<ScriptTestRun, $this>
     */
    public function newestTestRuns(): HasMany
    {
        return $this->testRuns()->newestFirst();
    }

    // ----------[ Asserts ]----------

    /**
     * The name and the source are both fit for a script.
     */
    private static function assertNameAndSource(string $name, string $source): void
    {
        self::assertValidName($name);
        self::assertReadable($source);
    }

    /**
     * Fails when the name is empty or too long.
     */
    private static function assertValidName(string $name): void
    {
        RequiredText::assertFits($name, self::NAME_MAX_LENGTH, ScriptRefused::invalidName(...));
    }

    /**
     * The source reads as the script language and names only what the journal has.
     */
    private static function assertReadable(string $source): void
    {
        try {
            $parsed = ScriptParser::parse($source);
            ScriptValidator::validate($parsed);
        } catch (ScriptSyntaxError $error) {
            throw ScriptRefused::syntax($error);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the scripts newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The script's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ScriptActionsData::from($this);
    }
}

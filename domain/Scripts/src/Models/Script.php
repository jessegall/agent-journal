<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\CreationFormData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Language\ScriptChecker;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('scripts')]
final class Script extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    private const string READER_META = 'Script';

    private const string RENAME = 'Rename';

    // ----------[ Constructors ]----------

    /**
     * Creates the script with the actor as its owner.
     */
    public static function create(Actor $actor, CreateScriptData $data): self
    {
        $name = trim($data->name);
        self::assertValidName($name);
        self::assertReadable($data->source);

        $script = new self();
        $script->actor_id = $actor->getKey();
        $script->name = $name;
        $script->source = $data->source;
        $script->save();
        $script->raise(new ScriptCreated($script->id));

        return $script;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the script to the given values.
     */
    public function updateWith(UpdateScriptData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->source instanceof Optional) {
            self::assertReadable($data->source);
            $this->source = $data->source;
        }

        $this->save();
        $this->raise(new ScriptUpdated($this->id));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ScriptDeleted($this->id));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptResource
    {
        return ScriptResource::from($this);
    }

    /**
     * The script with its owner and its source.
     */
    public function toRecordReader(): RecordReaderData
    {
        $rename = CreationFormData::rename('scripts.rename', $this->name, 'name', route('scripts.update', $this->id));

        return RecordReaderData::titled($this->name)
            ->withMeta(self::READER_META)
            ->withSecondaryFormAction(self::RENAME, $rename);
    }

    /**
     * The script as an item of the scripts list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('scripts.show', $this->id);

        return ListPageItemData::of($this->id, $this->name, Icon::Command, $href);
    }

    // ----------[ Asserts ]----------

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
            ScriptChecker::check(ScriptParser::parse($source));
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
}

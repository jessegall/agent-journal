<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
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
use Spatie\LaravelData\Optional;

/**
 * A saved script: its name and its source, which reads as the script language. The root of the Scripts domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $source
 */
#[Table('scripts')]
final class Script extends RootModel
{
    private const int NAME_MAX_LENGTH = 120;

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

    // ----------[ Asserts ]----------

    /**
     * Fails when the name is empty or too long.
     */
    private static function assertValidName(string $name): void
    {
        if ($name === '' || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw ScriptRefused::invalidName($name);
        }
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

    /**
     * Keeps the scripts whose name holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}

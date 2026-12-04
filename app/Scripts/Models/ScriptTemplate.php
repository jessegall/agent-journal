<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Events\ScriptTemplateChanged;
use App\Scripts\Resources\ScriptTemplateResource;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $name
 * @property string $description
 * @property ScriptSource $script_source
 */
final class ScriptTemplate extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

    public const int NAME_LIMIT = 120;

    public const int DESCRIPTION_LIMIT = 500;

    protected function casts(): array
    {
        return ['script_source' => ScriptSource::class];
    }

    // ----------[ Constructors ]----------

    public static function create(
        ActorReference $actor,
        string $name,
        string $description,
        ScriptSource $source,
    ): self {
        $template = new self();
        $template->belongTo($actor);
        $template->name = $name;
        $template->description = $description;
        $template->script_source = $source;
        $template->saveAndAssert();
        $template->raise(new ScriptTemplateChanged(RecordIdentity::of($template)));

        return $template;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the template a new name.
     */
    public function rename(string $name): void
    {
        if ($name === $this->name) {
            return;
        }

        $this->name = $name;
        $this->saveAndAssert();
        $this->raise(new ScriptTemplateChanged(RecordIdentity::of($this)));
    }

    /**
     * Deletes the template.
     */
    public function remove(): void
    {
        $this->delete();
        $this->raise(new ScriptTemplateChanged(RecordIdentity::of($this)));
    }

    // ----------[ Transformers ]----------

    public function asResource(): ScriptTemplateResource
    {
        return ScriptTemplateResource::from($this);
    }

    // ----------[ Answers ]----------

    public function identityType(): string
    {
        return self::linkType();
    }

    public function identityId(): string
    {
        return $this->id;
    }

    // ----------[ Queries ]----------

    public static function findLockedForChange(RecordIdentity $template): self
    {
        return self::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matchingName(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}

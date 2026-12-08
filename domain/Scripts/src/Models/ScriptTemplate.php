<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Events\ScriptTemplateChanged;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\Resources\ScriptTemplateResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $name
 * @property string $description
 * @property ScriptSource $script_source
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ScriptTemplatePolicy::class)]
final class ScriptTemplate extends JournalModel implements RootModel
{
    use BelongsToOneActor;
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
        if ($this->hasSameName($name)) {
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

    // ----------[ Getters ]----------

    public function asResource(): ScriptTemplateResource
    {
        return ScriptTemplateResource::from($this);
    }

    public function identityType(): string
    {
        return self::linkType();
    }

    public function identityId(): string
    {
        return $this->id;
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

    private function hasSameName(string $name): bool
    {
        return $name === $this->name;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Events\DesignSystemChoiceChanged;
use Domain\Artifacts\Resources\ArtifactSystemChoiceResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The design system a person chose for the journal or for one project: the version in use there, and the version whose
 * rules a person approved.
 *
 * @property string $id
 * @property string $scope
 * @property string $artifact_id
 * @property int $version
 * @property string $chosen_by
 * @property ClearableOption<int> $rules_version
 * @property ClearableOption<string> $rules_by
 * @property Carbon|null $rules_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forSystem(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> inScope(string $scope)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static ModelQuery<static>|ArtifactSystemChoice ofProject()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_system_choices')]
#[WithoutPolicy('Who may choose is asked by the commands that change it, for the journal or the project it is for.')]
final class ArtifactSystemChoice extends RootModel
{
    /**
     * The scope of the choice for the whole journal.
     */
    public const string JOURNAL = 'journal';

    private const string PROJECT = 'project:';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'rules_version' => ClearableOption::class,
            'rules_by' => ClearableOption::class,
            'rules_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Chooses the newest version of the system for the scope, over what was chosen there. The yes to the rules of the
     * same version that the same person gave elsewhere holds here too.
     */
    public static function choose(string $scope, Artifact $system, string $chooserId): self
    {
        $choice = self::query()->inScope($scope)->first() ?? new self();

        $said = self::query()->forSystem($system->id)->where('version', $system->version)
            ->where('rules_version', $system->version)->where('rules_by', $chooserId)->first();

        $choice->scope = $scope;
        $choice->artifact_id = $system->id;
        $choice->version = $system->version;
        $choice->chosen_by = $chooserId;

        $rulesVersion = $said === null ? null : $system->version;
        $rulesBy = $said === null ? null : $chooserId;

        $choice->setAttribute('rules_version', $rulesVersion);
        $choice->setAttribute('rules_by', $rulesBy);

        $choice->rules_at = $said?->rules_at;

        $choice->save();

        $choice->announce($system);

        return $choice;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over the values and components of the newest version; its rules wait for their own yes.
     */
    public function useVersion(Artifact $system): void
    {
        $this->version = $system->version;

        $this->save();

        $this->announce($system);
    }

    /**
     * Notes the yes of the person to the rules of the version in use.
     */
    public function approveRules(Artifact $system, Actor $person): void
    {
        $this->setAttribute('rules_version', $this->version);
        $this->setAttribute('rules_by', $person->actorId());

        $this->rules_at = Carbon::now();

        $this->save();

        $this->announce($system);
    }

    /**
     * Ends the choice of the scope.
     */
    public function withdraw(Artifact $system): void
    {
        $this->delete();

        $this->announce($system);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a person approved the rules of the version in use.
     */
    public function hasApprovedRules(): bool
    {
        return $this->rules_version->getOrElse(0) === $this->version;
    }

    // ----------[ Getters ]----------

    /**
     * The scope of a project by its key.
     */
    public static function scopeOfProject(string $projectKey): string
    {
        return self::PROJECT.$projectKey;
    }

    /**
     * The key of the project the choice is for; none for the journal's.
     *
     * @return Option<string>
     */
    public function projectKey(): Option
    {
        if (str_starts_with($this->scope, self::PROJECT)) {
            return new Some(substr($this->scope, strlen(self::PROJECT)));
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactSystemChoiceResource
    {
        return ArtifactSystemChoiceResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Raises that the choices of the system changed.
     */
    private function announce(Artifact $system): void
    {
        $this->raise(new DesignSystemChoiceChanged($system->id, $system->number, $system->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the choices to the one of the scope.
     *
     * @param  Builder<self>  $query
     * @param  string  $scope
     */
    #[Scope]
    protected function inScope(Builder $query, string $scope): void
    {
        $query->where('scope', $scope);
    }

    /**
     * Limits the choices to those of the design system.
     *
     * @param  Builder<self>  $query
     * @param  string  $artifactId
     */
    #[Scope]
    protected function forSystem(Builder $query, string $artifactId): void
    {
        $query->where('artifact_id', $artifactId);
    }
}

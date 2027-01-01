<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Events\ProjectGithubAccountChosen;
use Domain\Integrations\Events\ProjectGithubAccountRefused;
use Domain\Integrations\Models\Concerns\Api\ProjectGithubAccountRelationApi;
use Domain\Integrations\Resources\ProjectGithubAccountResource;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The GitHub account a project fetches and pushes its repository with; without an account once it was disconnected.
 *
 * @property string $id
 * @property string $project_id
 * @property ClearableOption<string> $account_id
 * @property string $repository
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $host
 * @property ClearableOption<CheckRefusal> $refusal
 * @property ClearableOption<string> $choice_id
 * @property ClearableOption<string> $choice_account_id
 * @property ClearableOption<string> $choice_actor_id
 * @property ClearableOption<string> $choice_started_at
 * @property-read IntegrationAccount|null $account
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRepositories(list<\App\Engine\Git\RepositoryAddress> $addresses)
 * @method static \App\Engine\Domains\ModelQuery<static> forRepository(\App\Engine\Git\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_github_accounts')]
final class ProjectGithubAccount extends RootModel
{
    use ProjectGithubAccountRelationApi;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'account_id' => ClearableOption::class,
            'refusal' => ClearableOption::asCast(CheckRefusal::class),
            'choice_id' => ClearableOption::class,
            'choice_account_id' => ClearableOption::class,
            'choice_actor_id' => ClearableOption::class,
            'choice_started_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives the project the account for its repository, in the place of the one it had.
     */
    public static function create(IntegrationAccount $account, string $projectId, string $repository): self
    {
        $chosen = self::query()->forProject($projectId)->option()->getOrCall(static fn (): self => new self());

        $chosen->project_id = $projectId;
        $chosen->host = $account->repositoryHost();
        $chosen->repository = $repository;

        $chosen->setAccount($account);

        if ($chosen->exists) {
            $chosen->refusal->clear();
        }

        $chosen->save();

        $chosen->raise(new ProjectGithubAccountChosen($account->id, $account->number, $account->actor_id));

        return $chosen;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps a new account choice until its check ends.
     */
    public function choose(IntegrationAccount $account, string $actorId): string
    {
        $id = (string) Str::ulid();
        $this->choice_id = new Some($id);
        $this->choice_account_id = new Some($account->id);
        $this->choice_actor_id = new Some($actorId);
        $this->choice_started_at = new Some(now()->toDateTimeString());
        $this->refusal->clear();
        $this->save();

        return $id;
    }

    /**
     * Whether this check is still the current choice.
     */
    public function isChoosing(string $id): bool
    {
        return $this->choice_id->isSameAs(new Some($id));
    }

    /**
     * Clears a finished choice.
     */
    public function endChoice(): void
    {
        $this->choice_id->clear();
        $this->choice_account_id->clear();
        $this->choice_actor_id->clear();
        $this->choice_started_at->clear();
        $this->save();
    }

    /**
     * Keeps why the project did not get the account.
     */
    public function refuse(IntegrationAccount $account, CheckRefusal $reason): void
    {
        $this->refusal = new Some($reason);

        $this->save();

        $this->raise(new ProjectGithubAccountRefused($account->id, $account->number, $account->actor_id));
    }

    // ----------[ Relations ]----------

    /**
     * The account the project uses.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    /**
     * The project that uses the account.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project uses the account.
     */
    public function isOf(IntegrationAccount $account): bool
    {
        return $this->account_id->isSameAs(new Some($account->id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectGithubAccountResource
    {
        return ProjectGithubAccountResource::from($this);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project is at the repository, in any case at GitHub.
     */
    public function isAt(RepositoryAddress $address): bool
    {
        $name = $address->isAtGithub() ? mb_strtolower($this->repository) : $this->repository;

        return $this->host === $address->host && $name === $address->fullName();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the account of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the projects that use one of the accounts.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function forAccounts(Builder $query, array $accountIds): void
    {
        $query->whereIn('account_id', $accountIds);
    }

    /**
     * Keeps the accounts of the projects at the repository, in any case at GitHub, as it was kept there as it was
     * written.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function forRepository(Builder $query, RepositoryAddress $address): void
    {
        $column = $address->isAtGithub() ? 'lower(repository)' : 'repository';

        $query->where('host', $address->host)->whereRaw("{$column} = ?", [$address->fullName()]);
    }

    /**
     * Keeps the accounts of the projects at one of the repositories.
     *
     * @param  Builder<self>  $query
     * @param  list<RepositoryAddress>  $addresses
     */
    #[Scope]
    protected function forRepositories(Builder $query, array $addresses): void
    {
        $query->where(static function (Builder $any) use ($addresses): void {
            foreach ($addresses as $address) {
                $any->orWhere(static fn (Builder $one) => $one->forRepository($address));
            }
        });
    }
}

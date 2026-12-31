<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Plugins\Data\CreatePluginProposalData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginVersion;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Events\PluginProposalDecided;
use Domain\Plugins\Events\PluginProposalEvent;
use Domain\Plugins\Events\PluginProposalLoaded;
use Domain\Plugins\Events\PluginProposed;
use Domain\Plugins\Exceptions\PluginProposalRefused;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginProposalRelationApi;
use Domain\Plugins\Resources\PluginProposalResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A plugin an agent wants installed or updated. Nothing of it is on until an owner of the journal approves it.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $project_id
 * @property ClearableOption<string> $release_id
 * @property PluginSourceType $source_type
 * @property string $source_location
 * @property ClearableOption<string> $source_revision
 * @property ClearableOption<string> $commit
 * @property string $reason
 * @property bool $is_release_new
 * @property PluginProposalStatus $status
 * @property ClearableOption<string> $failure
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $replaced_by_version
 * @property-read PluginRelease|null $release
 *
 * @method static \App\Engine\Domains\ModelQuery<static> about(\Domain\Plugins\Data\StagePluginReleaseData $source)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forPluginIn(string $pluginId, string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('plugin_proposals')]
#[ReloadSignal(PluginProposalEvent::class)]
final class PluginProposal extends RootModel
{
    use BelongsToOneActor;
    use PluginProposalRelationApi;

    /**
     * The most proposals of one agent that wait at the same time.
     */
    public const int WAITING_LIMIT = 5;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PluginProposalStatus::Waiting,
        'is_release_new' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'project_id' => ClearableOption::class,
            'release_id' => ClearableOption::class,
            'source_type' => PluginSourceType::class,
            'source_revision' => ClearableOption::class,
            'commit' => ClearableOption::class,
            'is_release_new' => 'boolean',
            'status' => PluginProposalStatus::class,
            'failure' => ClearableOption::class,
            'replaced_by_version' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The proposal of the agent, for the project it works in; refused while too many of its proposals wait.
     *
     * @param  Actor  $actor
     * @param  CreatePluginProposalData  $data
     * @param  Option<string>  $projectId
     * @return self
     */
    public static function create(Actor $actor, CreatePluginProposalData $data, Option $projectId = new None()): self
    {
        if (self::query()->forActor($actor)->waiting()->count() >= self::WAITING_LIMIT) {
            throw PluginProposalRefused::tooMany(self::WAITING_LIMIT);
        }

        $proposal = new self();

        $proposal->setActor($actor);

        $proposal->project_id = $projectId;
        $proposal->source_type = $data->source;
        $proposal->source_location = $data->location;
        $proposal->source_revision = $data->revision;
        $proposal->commit = $data->commit;
        $proposal->reason = $data->reason;

        $proposal->save();

        $proposal->raise(new PluginProposed($proposal->id, $proposal->actor_id));

        return $proposal;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the staged release to decide about.
     */
    public function keepRelease(PluginRelease $release): void
    {
        $this->setRelease($release);

        $this->is_release_new = $release->wasRecentlyCreated;

        $this->save();

        $this->raise(new PluginProposalLoaded($this->id));
    }

    /**
     * Keeps the staged release, refused when the project uses its version or a newer one.
     */
    public function keepNewerRelease(PluginRelease $release): void
    {
        $this->assertNotOvertaken($release);

        $this->keepRelease($release);
    }

    /**
     * Ends the proposal as approved.
     */
    public function approve(): void
    {
        $this->end(PluginProposalStatus::Approved);
    }

    /**
     * Ends the proposal as refused.
     */
    public function refuse(): void
    {
        $this->end(PluginProposalStatus::Refused);
    }

    /**
     * Ends the proposal because its plugin could not be loaded.
     */
    public function fail(PluginRefused $cause): void
    {
        $this->failure = new Some($cause->getMessage());

        $this->end(PluginProposalStatus::Failed);
    }

    /**
     * Ends the waiting proposal when its project uses its version or a newer one, and says whether it did.
     */
    public function closeWhenOvertaken(): bool
    {
        foreach ($this->findRelease()->flatMap($this->versionOvertaking(...)) as $version) {
            $this->replaced_by_version = new Some($version);

            $this->end(PluginProposalStatus::Replaced);

            return true;
        }

        return false;
    }

    // ----------[ Relations ]----------

    /**
     * The release the proposal is about, once it is loaded.
     *
     * @return BelongsTo<PluginRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'release_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether an owner still has to decide.
     */
    public function isWaiting(): bool
    {
        return $this->status->is(PluginProposalStatus::Waiting);
    }

    /**
     * Whether it was approved without a project.
     */
    private function isOnNowhere(): bool
    {
        return $this->status->is(PluginProposalStatus::Approved) && $this->project_id->isEmpty();
    }

    // ----------[ Getters ]----------

    /**
     * What its agent reads once the proposal is decided.
     */
    public function decisionLine(): string
    {
        $line = $this->isOnNowhere() ? 'approved_without_project' : $this->status->value;

        $values = ['plugin' => $this->title()];

        foreach ($this->failure as $reason) {
            $values['reason'] = $reason;
        }

        foreach ($this->replaced_by_version as $version) {
            $values['version'] = $version;
        }

        return __("plugins.prompts.proposal.{$line}", $values);
    }

    /**
     * How the proposal stands, in the words a user reads.
     */
    public function statusLabel(): string
    {
        foreach ($this->replaced_by_version as $version) {
            $isProposed = $this->findRelease()
                ->filter(static fn (PluginRelease $release): bool => $release->version === $version)
                ->isDefined();

            $key = $isProposed ? 'in_use' : 'replaced';

            return __("plugins.proposal.status.{$key}", ['version' => $version]);
        }

        return $this->status->label();
    }

    /**
     * Where the plugin comes from.
     */
    public function source(): StagePluginReleaseData
    {
        return StagePluginReleaseData::new(
            $this->source_type,
            $this->source_location,
            $this->source_revision,
            $this->commit,
        );
    }

    /**
     * Where the plugin comes from, to have it loaded; refused once the proposal was decided.
     */
    public function sourceToLoad(): StagePluginReleaseData
    {
        $this->assertWaiting();

        return $this->source();
    }

    /**
     * The name and version of the plugin once it is loaded, and until then the place it comes from.
     */
    public function title(): string
    {
        return Option::fromValue($this->release)
            ->map(static fn (PluginRelease $release): string => "{$release->pluginName()} {$release->version}")
            ->getOrCall(fn (): string => $this->source_location);
    }

    /**
     * The release to approve; refused once the proposal is decided, and while its plugin is not loaded.
     */
    public function releaseToApprove(): PluginRelease
    {
        $this->assertWaiting();

        return $this->findRelease()->getOrThrow(PluginProposalRefused::notLoaded());
    }

    /**
     * The release that came with the refused proposal, when nobody approved it and no other proposal waits with it.
     *
     * @return Option<PluginRelease>
     */
    public function releaseToRemove(): Option
    {
        return $this->findRelease()->filter($this->isLeftover(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginProposalResource
    {
        return PluginProposalResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a proposal that was decided already.
     */
    public function assertWaiting(): void
    {
        if (! $this->isWaiting()) {
            throw PluginProposalRefused::decided();
        }
    }

    /**
     * Refuses a release when the project of the proposal uses its version or a newer one.
     */
    private function assertNotOvertaken(PluginRelease $release): void
    {
        foreach ($this->versionOvertaking($release) as $version) {
            throw PluginProposalRefused::inUse($version);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The version the project uses, when it is the release's or a newer one.
     *
     * @param  PluginRelease  $release
     * @return Option<string>
     */
    private function versionOvertaking(PluginRelease $release): Option
    {
        return $this->project_id
            ->flatMap($release->root->findUseIn(...))
            ->map(static fn (ProjectPlugin $choice): string => $choice->release->version)
            ->filter(static fn (string $used): bool => PluginVersion::compareTexts($used, $release->version) >= 0);
    }

    /**
     * Whether the release came with this proposal and nobody has a use for it: not approved, and awaited by no other.
     */
    private function isLeftover(PluginRelease $release): bool
    {
        if (! $this->is_release_new || ! $release->isStaged()) {
            return false;
        }

        return self::query()->waiting()->where('release_id', $release->id)->doesntExist();
    }

    /**
     * Gives the waiting proposal its outcome.
     */
    private function end(PluginProposalStatus $outcome): void
    {
        $this->assertWaiting();

        $this->status = $outcome;

        $this->save();

        $this->raise(new PluginProposalDecided($this->id, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the proposals an owner still has to decide.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', PluginProposalStatus::Waiting);
    }

    /**
     * Limits the query to the proposals of the plugin for the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $pluginId
     * @param  string  $projectId
     */
    #[Scope]
    protected function forPluginIn(Builder $query, string $pluginId, string $projectId): void
    {
        $query->where('project_id', $projectId)->whereHas(
            'release',
            static fn (Builder $releases): Builder => $releases->where('plugin_id', $pluginId),
        );
    }

    /**
     * Limits the query to the proposals of exactly this source.
     *
     * @param  Builder<self>  $query
     * @param  StagePluginReleaseData  $source
     */
    #[Scope]
    protected function about(Builder $query, StagePluginReleaseData $source): void
    {
        $query->where('source_type', $source->source)
            ->where('source_location', $source->location)
            ->where('source_revision', $source->revision->getOrElse(null))
            ->where('commit', $source->commit->getOrElse(null));
    }
}

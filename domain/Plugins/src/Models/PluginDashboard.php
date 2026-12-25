<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Dashboards\Dashboard;
use Domain\Plugins\Dashboards\DashboardPage;
use Domain\Plugins\Events\PluginDashboardChanged;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Models\Concerns\Api\PluginDashboardRelationApi;
use Domain\Plugins\Resources\PluginDashboardResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The dashboard of a plugin for one project: the last good one with the time it was made, whether a new one is wanted
 * or being made, and what went wrong with the last try.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $project_plugin_id
 * @property string|null $start
 * @property array<array-key, mixed>|null $pages
 * @property CarbonImmutable|null $made_at
 * @property CarbonImmutable|null $requested_at
 * @property CarbonImmutable|null $started_at
 * @property string|null $failure
 * @property CarbonImmutable|null $failed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectPlugin $projectPlugin
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> wantedAndFree(\Carbon\CarbonImmutable $now)
 *
 * @mixin \Eloquent
 */
#[Table('plugin_dashboards')]
final class PluginDashboard extends ChildModel
{
    use PluginDashboardRelationApi;

    /**
     * The seconds a worker holds a dashboard before another may make it. Building the image can take most of them.
     */
    private const int HELD_SECONDS = 900;

    /**
     * The pages of the dashboard and how its making went are for its own page alone.
     *
     * @var list<string>
     */
    protected $hidden = ['start', 'pages', 'made_at', 'requested_at', 'started_at', 'failure', 'failed_at'];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'pages' => 'array',
            'made_at' => 'immutable_datetime',
            'requested_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The dashboard of the choice, before the first one is made.
     */
    public static function createFor(ProjectPlugin $choice): self
    {
        $dashboard = new self();

        $dashboard->plugin_id = $choice->plugin_id;
        $dashboard->project_plugin_id = $choice->id;

        $dashboard->save();

        return $dashboard;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that a new one is wanted now.
     */
    public function request(): void
    {
        $this->requested_at = CarbonImmutable::now();

        $this->save();

        $this->raise($this->changedEvent());
    }

    /**
     * Holds the dashboard to make it; false when none is wanted, or while another worker makes it.
     */
    public function hold(): bool
    {
        $now = CarbonImmutable::now();

        $held = self::queryUnder(Plugin::query())
            ->whereKey($this->id)
            ->wantedAndFree($now)
            ->update(['started_at' => $now]);

        $this->refresh();

        return $held === 1;
    }

    /**
     * Keeps what the plugin printed as the dashboard that shows.
     */
    public function keep(Dashboard $dashboard): void
    {
        $this->start = $dashboard->start;
        $this->pages = array_map(self::fieldsOf(...), $dashboard->pages);
        $this->made_at = CarbonImmutable::now();
        $this->failure = null;
        $this->failed_at = null;

        $this->letGo();
    }

    /**
     * Keeps why no new one was made; the last good one stays.
     */
    public function failWith(DashboardRefused $refused): void
    {
        $this->failure = $refused->getMessage();
        $this->failed_at = CarbonImmutable::now();

        $this->letGo();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    /**
     * The project it is for, with the release the project uses.
     *
     * @return BelongsTo<ProjectPlugin, $this>
     */
    public function projectPlugin(): BelongsTo
    {
        return $this->belongsTo(ProjectPlugin::class, 'project_plugin_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a new one is wanted for longer than a worker takes, as when the worker stopped.
     */
    public function isLeftBehind(CarbonImmutable $now): bool
    {
        return $this->requested_at !== null && $this->requested_at < $now->subSeconds(self::HELD_SECONDS);
    }

    /**
     * Whether a check with a result ended after it was made.
     */
    public function isOlderThan(PluginCheckRun $run): bool
    {
        return $this->made_at !== null && $run->ended_at !== null && $this->made_at < $run->ended_at;
    }

    // ----------[ Getters ]----------

    /**
     * What tells the pages that show it to read it again.
     */
    public function changedEvent(): PluginDashboardChanged
    {
        return new PluginDashboardChanged($this->plugin_id, $this->id);
    }

    /**
     * When one was last made or failed; none before the first.
     *
     * @return Option<CarbonImmutable>
     */
    public function lastTriedAt(): Option
    {
        return Option::fromValue(max($this->made_at, $this->failed_at));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginDashboardResource
    {
        return PluginDashboardResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Ends the work on it. One that was requested again meanwhile stays wanted.
     */
    private function letGo(): void
    {
        $requestedAt = self::queryUnder(Plugin::query())->whereKey($this->id)->value('requested_at');

        if ($requestedAt <= $this->started_at) {
            $this->requested_at = null;
        }

        $this->started_at = null;

        $this->save();
    }

    /**
     * The page as it is stored.
     *
     * @param  DashboardPage  $page
     * @return array<string, mixed>
     */
    private static function fieldsOf(DashboardPage $page): array
    {
        return [
            'key' => $page->key,
            'title' => $page->title,
            'parent' => $page->parent->getOrElse(null),
            'blocks' => $page->blocks,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps those a new dashboard is wanted for that no worker makes now.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $now
     */
    #[Scope]
    protected function wantedAndFree(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNotNull('requested_at')->where(
            static fn (Builder $dashboards): Builder => $dashboards
                ->whereNull('started_at')
                ->orWhere('started_at', '<', $now->subSeconds(self::HELD_SECONDS)),
        );
    }
}

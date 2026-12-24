<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Dashboards\Dashboard;
use Domain\Plugins\Dashboards\DashboardPage;
use Domain\Plugins\Resources\PluginDashboardResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * The dashboard of a plugin for one project: the last good one with the time it was made, whether a new one is wanted
 * or being made, and what went wrong with the last try.
 */
#[Table('plugin_dashboards')]
final class PluginDashboard extends ChildModel
{
    /**
     * The seconds a worker holds a dashboard before another may make it. Building the image can take most of them.
     */
    private const int HELD_SECONDS = 900;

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
     * The dashboard of the choice, with a new one wanted now.
     */
    public static function requestedFor(ProjectPlugin $choice): self
    {
        $dashboard = self::queryUnder(Plugin::query())
            ->where('project_plugin_id', $choice->id)
            ->option()
            ->getOrCall(static fn (): self => new self());

        $dashboard->plugin_id = $choice->plugin_id;
        $dashboard->project_plugin_id = $choice->id;
        $dashboard->requested_at = CarbonImmutable::now();

        $dashboard->save();

        return $dashboard;
    }

    // ----------[ Mutations ]----------

    /**
     * Holds the dashboard to make it; false when none is wanted, or while another worker makes it.
     */
    public function hold(): bool
    {
        $now = CarbonImmutable::now();

        $held = self::queryUnder(Plugin::query())
            ->whereKey($this->id)
            ->where(static fn (Builder $dashboards): Builder => $dashboards->wantedAndFree($now))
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
    public function failWith(string $reason): void
    {
        $this->failure = $reason;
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

    // ----------[ Getters ]----------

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

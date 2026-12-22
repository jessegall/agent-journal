<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Support\Collection;

/**
 * How the releases of a plugin stand to each other: the one that counts now, and a newer one that waits for the owner
 * or for a project that still uses an older one. Reads the plugin's loaded releases and projects.
 */
final readonly class ReleaseStanding
{
    /**
     * @param  Collection<int, PluginRelease>  $releases  the newest version first
     * @param  Collection<int, PluginRelease>  $used  those a project uses now, the newest version first
     */
    private function __construct(private Collection $releases, private Collection $used) {}

    /**
     * The standing of the plugin's releases.
     */
    public static function of(Plugin $plugin): self
    {
        $releases = $plugin->releases->toBase()->sort(self::newestFirst(...))->values();
        $usedIds = $plugin->projectPlugins->where('state', ProjectPluginState::On)->pluck('release_id');
        $used = $releases->whereIn('id', $usedIds)->values();

        return new self($releases, $used);
    }

    /**
     * Every release, the newest version first.
     *
     * @return Collection<int, PluginRelease>
     */
    public function releases(): Collection
    {
        return $this->releases;
    }

    /**
     * The release that counts now: the newest one in use, or else the newest approved one, or else the newest.
     */
    public function current(): PluginRelease
    {
        $approved = $this->releases->filter(static fn (PluginRelease $release): bool => $release->isUsable());

        return [...$this->used, ...$approved, ...$this->releases][0];
    }

    /**
     * The newest release the owner approved and did not revoke.
     *
     * @return Option<PluginRelease>
     */
    public function newestUsable(): Option
    {
        return Option::fromValue(
            $this->releases->first(static fn (PluginRelease $release): bool => $release->isUsable()),
        );
    }

    /**
     * The newest release when it waits: for its approval, or for a project that still uses an older one.
     *
     * @return Option<PluginRelease>
     */
    public function waiting(): Option
    {
        $newest = $this->releases->first(static fn (PluginRelease $release): bool => $release->revoked_at === null);
        $isUsedByAll = $this->used->every(static fn (PluginRelease $release): bool => $release->is($newest));

        return Option::fromValue($newest)
            ->filter(static fn (PluginRelease $release): bool => ! $release->isUsable() || ! $isUsedByAll);
    }

    /**
     * The newest release that is not revoked, when the plugin is on for the project with another one.
     *
     * @param  ProjectPlugin  $choice
     * @return Option<PluginRelease>
     */
    public function updateFor(ProjectPlugin $choice): Option
    {
        $newest = $this->releases->first(static fn (PluginRelease $release): bool => $release->revoked_at === null);

        return self::otherThan($choice, Option::fromValue($newest));
    }

    /**
     * The newest approved release, when the plugin is on for the project with another one.
     *
     * @param  ProjectPlugin  $choice
     * @return Option<PluginRelease>
     */
    public function approvedUpdateFor(ProjectPlugin $choice): Option
    {
        return self::otherThan($choice, $this->newestUsable());
    }

    /**
     * Whether any project uses the plugin now.
     */
    public function isInUse(): bool
    {
        return $this->used->isNotEmpty();
    }

    /**
     * The release when the project uses the plugin with another one.
     *
     * @param  ProjectPlugin  $choice
     * @param  Option<PluginRelease>  $release
     * @return Option<PluginRelease>
     */
    private static function otherThan(ProjectPlugin $choice, Option $release = new None()): Option
    {
        return $release->filter(static fn (PluginRelease $candidate): bool => $choice->isOn()
            && $candidate->id !== $choice->release_id);
    }

    /**
     * The order of two releases, the newer version first, and of the same version the one staged last.
     */
    private static function newestFirst(PluginRelease $one, PluginRelease $other): int
    {
        return version_compare($other->version, $one->version) ?: strcmp($other->id, $one->id);
    }
}

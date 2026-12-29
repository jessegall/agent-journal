<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Models\PluginRelease;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One release on the page of a plugin: where it stands and since when, how many projects use it, and what the owner can
 * do with it.
 */
#[TypeScript]
final class PluginReleaseLineData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $version
     * @param  PluginReleaseStatus  $status
     * @param  CarbonImmutable  $since
     * @param  int  $projects
     * @param  Option<string>  $reviewHref  only for a release that waits for its approval
     * @param  Option<PageActionData>  $revoke  only for an approved release
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $version,
        public readonly PluginReleaseStatus $status,
        public readonly CarbonImmutable $since,
        public readonly int $projects,
        public readonly Option $reviewHref,
        public readonly Option $revoke,
    ) {}

    /**
     * The line of one release.
     */
    public static function ofRelease(PluginRelease $release, int $projects): self
    {
        $reviewHref = route('plugins.releases.show', [$release->plugin_id, $release->id]);

        return self::from([
            'id' => $release->id,
            'version' => $release->version,
            'status' => $release->status(),
            'since' => $release->revoked_at ?? $release->approved_at ?? $release->created_at,
            'projects' => $projects,
            'reviewHref' => Option::when($release->isStaged(), $reviewHref),
            'revoke' => Option::when(
                $release->isUsable(),
                static fn (): PageActionData => self::revokeOf($release, $projects),
            ),
        ]);
    }

    /**
     * The action that takes the approval back, which asks first, as it turns the release off everywhere for good.
     */
    private static function revokeOf(PluginRelease $release, int $projects): PageActionData
    {
        $label = __('plugins.release_line.revoke');

        $revoke = PageActionData::ofCommand($label, RevokePluginReleaseCommand::class, $release->plugin_id, [
            'release' => $release->id,
            'notice' => __('plugins.states.revoked'),
        ]);

        return $revoke
            ->withConfirm(__('plugins.release_line.revoke_question', ['version' => $release->version]))
            ->withConfirmLine(trans_choice('plugins.release_line.revoke_line', $projects))
            ->asDangerous();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Plugins\Commands\ApprovePluginProposal\ApprovePluginProposalCommand;
use Domain\Plugins\Commands\LoadPluginProposal\LoadPluginProposalCommand;
use Domain\Plugins\Commands\RefusePluginProposal\RefusePluginProposalCommand;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Http\Support\ProposalStanding;
use Domain\Plugins\Http\Support\ReleaseContentsBuilder;
use Domain\Plugins\Http\Support\SourcePlace;
use Domain\Plugins\Models\PluginProposal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands under the name of a proposed plugin: why, where it comes from, what it may do more, and the buttons.
 */
#[TypeScript]
final class PluginProposalData extends JournalData
{
    /**
     * @param  string  $reason
     * @param  string  $source
     * @param  list<string>  $rights  the permissions it gets on top of those it has
     * @param  list<string>  $notices  what the user has to know before they decide
     * @param  Option<PageActionData>  $load  gets the plugin from an address that is new here
     * @param  Option<PageActionData>  $approve
     * @param  Option<PageActionData>  $review  opens the page with everything the release brings
     * @param  Option<PageActionData>  $refuse
     */
    public function __construct(
        public readonly string $reason,
        public readonly string $source,
        public readonly array $rights,
        public readonly array $notices,
        public readonly Option $load,
        public readonly Option $approve,
        public readonly Option $review,
        public readonly Option $refuse,
    ) {}

    /**
     * The proposal as the viewer sees it.
     */
    public static function ofStanding(ProposalStanding $standing, string $reviewHref): self
    {
        $proposal = $standing->proposal;
        $isLoaded = $standing->release->isDefined();
        $isDecidable = $standing->isDecidable;

        $load = self::action('load', LoadPluginProposalCommand::class, $proposal);
        $approve = self::action('approve', ApprovePluginProposalCommand::class, $proposal, $standing->approvalValues());
        $refuse = self::action('refuse', RefusePluginProposalCommand::class, $proposal);
        $review = PageActionData::visit(__('plugins.proposal.review'), $reviewHref);

        return self::from([
            'reason' => $proposal->reason,
            'source' => self::sourceOf($proposal->source()),
            'rights' => array_map(self::rightOf(...), $standing->newPermissions()),
            'notices' => self::noticesOf($standing),
            'load' => Option::when($isDecidable && ! $isLoaded, $load),
            'approve' => Option::when($isDecidable && $isLoaded, $approve),
            'review' => Option::when($isDecidable && $isLoaded, $review),
            'refuse' => Option::when($isDecidable, $refuse),
        ]);
    }

    /**
     * Where the plugin comes from, such as github.com/ada/checks · v2.1.0 · 1a2b3c4.
     */
    private static function sourceOf(StagePluginReleaseData $source): string
    {
        if ($source->source->isNot(PluginSourceType::Git)) {
            return "{$source->source->label()} · {$source->location}";
        }

        $commit = $source->commit->map(substr(?, 0, 7));

        return implode(' · ', [SourcePlace::of($source->location), ...$source->revision, ...$commit]);
    }

    /**
     * The permission in the words of the page of a release.
     */
    private static function rightOf(string $permission): string
    {
        return ReleaseContentsBuilder::rightOf($permission)->label;
    }

    /**
     * That its address is another one or a new one, that it reads more files, and why it could not be loaded.
     *
     * @param  ProposalStanding  $standing
     * @return list<string>
     */
    private static function noticesOf(ProposalStanding $standing): array
    {
        $isNew = $standing->proposal->isWaiting() && $standing->release->isEmpty();

        $readsMore = $standing->comparison()
            ->filter(static fn (ReleaseComparisonData $comparison): bool => $comparison->paths->isGrown())
            ->isDefined();

        return [
            ...Option::when($isNew, __('plugins.proposal.new_address')),
            ...Option::when($standing->isFromElsewhere(), __('plugins.proposal.other_address')),
            ...Option::when($readsMore, __('plugins.update.more_files')),
            ...$standing->proposal->failure,
        ];
    }

    /**
     * A button that runs the command on the proposal.
     *
     * @param  string  $name
     * @param  class-string<Command>  $command
     * @param  PluginProposal  $proposal
     * @param  array<string, int|string>  $values
     * @return PageActionData
     */
    private static function action(
        string $name,
        string $command,
        PluginProposal $proposal,
        array $values = [],
    ): PageActionData {
        return PageActionData::ofCommand(__("plugins.proposal.{$name}"), $command, $proposal->id, $values);
    }
}

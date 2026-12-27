<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Plugins\Http\Support\PluginSwitches;
use Domain\Plugins\Http\Support\ProposalStanding;
use Domain\Plugins\Http\Support\SourcePlace;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a proposed plugin: its name and version, how it stands, and what a user needs to decide.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class PluginProposalCardData extends RecordCardData
{
    /**
     * The component that draws the reason and the buttons under the title.
     */
    private const string BODY = 'exports/PluginProposalCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  Option<string>  $authorActorId
     * @param  PluginProposalData  $proposal
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        Option $authorActorId,
        public readonly PluginProposalData $proposal,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Plug, $badge, $status, $href, $body, authorActorId: $authorActorId);
    }

    /**
     * The card of the proposal: that it waits for the viewer, or what was decided.
     */
    public static function ofStanding(ProposalStanding $standing): self
    {
        $proposal = $standing->proposal;
        $status = $proposal->status;
        $badge = ReaderStateData::of($status->label(), $status->tone());
        $href = self::hrefOf($standing);
        $cardStatus = $proposal->isWaiting() ? RecordCardStatus::Waiting : RecordCardStatus::Ended;

        $card = new self(
            self::labelOf($standing),
            self::titleOf($standing),
            $badge,
            $cardStatus,
            $href,
            new Some($proposal->actor_id),
            PluginProposalData::ofStanding($standing, $href),
        );

        return $card->withValue(self::valueOf($proposal))->withIconStatus($status->iconStatus());
    }

    /**
     * What is asked, with the project it is for, such as Update plugin · Webshop.
     */
    private static function labelOf(ProposalStanding $standing): string
    {
        $isUpdate = $standing->inUse()->isDefined();
        $asked = $isUpdate ? __('plugins.proposal_card.update') : __('plugins.proposal_card.install');
        $project = $standing->project->map(static fn (ProjectContract $contract): string => $contract->name);

        return implode(' · ', [$asked, ...$project]);
    }

    /**
     * The plugin with its version, and for an update the version it moves from too.
     */
    private static function titleOf(ProposalStanding $standing): string
    {
        foreach ($standing->release as $release) {
            $versions = $standing->proposal->isWaiting()
                ? $standing->inUse()->map(static fn (ProjectPlugin $choice): string => $choice->release->version)
                : new None();

            return "{$release->pluginName()} ".implode(' → ', [...$versions, $release->version]);
        }

        return SourcePlace::of($standing->proposal->source_location);
    }

    /**
     * The page that shows everything about the release; the list of plugins while nothing is loaded.
     */
    private static function hrefOf(ProposalStanding $standing): string
    {
        foreach ($standing->release as $release) {
            $releasePage = route('plugins.releases.show', [$release->plugin_id, $release->id]);

            return $standing->inUse()
                ->filter(static fn (): bool => $standing->proposal->isWaiting())
                ->map(PluginSwitches::updateAddress(?, $release))
                ->getOrElse($releasePage);
        }

        return route('plugins.index');
    }

    /**
     * What stands at the end of the card.
     */
    private static function valueOf(PluginProposal $proposal): RecordCardValueData
    {
        if ($proposal->isWaiting()) {
            return RecordCardValueData::waitsForViewer();
        }

        return RecordCardValueData::text($proposal->status->label());
    }
}

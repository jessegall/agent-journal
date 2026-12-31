<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Plugins\Http\Support\ProposalStanding;
use Domain\Plugins\Models\PluginProposal;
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
        $badge = ReaderStateData::of($proposal->statusLabel(), $status->tone());
        $href = $standing->href();
        $cardStatus = $proposal->isWaiting() ? RecordCardStatus::Waiting : RecordCardStatus::Ended;

        $card = new self(
            $standing->cardLabel(),
            $standing->cardTitle(),
            $badge,
            $cardStatus,
            $href,
            new Some($proposal->actor_id),
            PluginProposalData::ofStanding($standing, $href),
        );

        return $card->withValue(self::valueOf($proposal))->withIconStatus($status->iconStatus());
    }

    /**
     * What stands at the end of the card.
     */
    private static function valueOf(PluginProposal $proposal): RecordCardValueData
    {
        if ($proposal->isWaiting()) {
            return RecordCardValueData::waitsForViewer();
        }

        return RecordCardValueData::text($proposal->statusLabel());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a proposed tool: which image it is for, how it stands, and what a user needs to decide.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ImageProposalCardData extends RecordCardData
{
    /**
     * The component that draws the lines and the buttons under the title.
     */
    private const string BODY = 'exports/ImageProposalCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  string  $authorActorId
     * @param  ImageProposalData  $proposal
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        string $authorActorId,
        public readonly ImageProposalData $proposal,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);
        $author = new Some($authorActorId);

        parent::__construct($label, $title, Icon::Toolbox, $badge, $status, $href, $body, authorActorId: $author);
    }

    /**
     * The card of the proposal: that it waits for a user, or what was decided.
     */
    public static function ofProposal(ToolkitImageProposal $proposal, ImageProposalData $data): self
    {
        $status = $proposal->status;
        $label = $proposal->toolkit_key->isDefined() ? 'change_label' : 'label';
        $cardStatus = $proposal->isWaiting() ? RecordCardStatus::Waiting : RecordCardStatus::Ended;
        $value = self::valueOf($proposal);

        $names = [
            'tool' => $proposal->name,
            'image' => $proposal->image->name,
        ];

        $card = new self(
            __("toolkits.proposal.{$label}"),
            __('toolkits.proposal.title', $names),
            ReaderStateData::of($status->label(), $status->tone()),
            $cardStatus,
            route('toolkits.images.show', $proposal->image_id),
            $proposal->actor_id,
            $data,
        );

        return $card->withValue($value)->withIconStatus($status->iconStatus());
    }

    /**
     * What stands at the end of the card.
     */
    private static function valueOf(ToolkitImageProposal $proposal): RecordCardValueData
    {
        if ($proposal->isWaiting()) {
            return RecordCardValueData::waitsForViewer();
        }

        return RecordCardValueData::text($proposal->status->label());
    }
}

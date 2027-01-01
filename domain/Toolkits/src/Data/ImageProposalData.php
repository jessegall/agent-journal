<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a user reads before deciding about a proposed tool, and the buttons of one who may.
 */
#[TypeScript]
final class ImageProposalData extends JournalData
{
    /**
     * @param  string  $title  what is proposed, and its name
     * @param  ProposedCodeData  $lines
     * @param  string  $checkLine
     * @param  string  $askedLine
     * @param  string  $imagesLine  every image the tool is on once approved
     * @param  string  $availability  that every image may use the tool afterwards
     * @param  string  $downloadsLine  that what the lines download is fetched anew at each build
     * @param  string  $reason
     * @param  Option<string>  $signsNote  none unless the lines hold signs that are no plain ASCII
     * @param  Option<string>  $note  none unless the proposal can no longer be approved
     * @param  Option<PageActionData>  $approve
     * @param  Option<PageActionData>  $decline
     */
    public function __construct(
        public readonly string $title,
        public readonly ProposedCodeData $lines,
        public readonly string $checkLine,
        public readonly string $askedLine,
        public readonly string $imagesLine,
        public readonly string $availability,
        public readonly string $downloadsLine,
        public readonly string $reason,
        public readonly Option $signsNote,
        public readonly Option $note,
        public readonly Option $approve,
        public readonly Option $decline,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * The one safe summary of a mark, which its line, its details and its Copy all show: a known tool's words, a filtered
 * title, and only the details that are safe to show.
 */
final readonly class MarkSummary
{
    public function __construct(
        private MarkPreviewFilter $previews,
        private ToolLabelReader $labels,
        private ToolMarkRegistry $toolMarks,
    ) {}

    /**
     * The title the mark's line shows and Copy gives: a used tool's words when the tool is known, a plain line for an
     * unknown tool, and otherwise the mark's own words, filtered; an activity line is written by the journal itself.
     *
     * @param  string  $text  the mark's own words
     * @param  Option<string>  $usedTool  the tool the mark shows the use of
     * @return string
     */
    public function title(string $text, Option $usedTool = new None()): string
    {
        if ($usedTool->isDefined()) {
            return $this->toolTitle($usedTool->get());
        }

        return $this->previews->title($text);
    }

    /**
     * The details the mark's line and dialog show: the safe words its action wrote beside it, the few
     * words of a request that are no secret, what a tool answered in its own few words, and a refusal as a plain line; any
     * other detail is left out. That the tool failed comes first, as a line has room for one detail.
     *
     * @param  ChatMarkResource  $mark
     * @return list<ChatMarkDetailData>
     */
    public function publicDetails(ChatMarkResource $mark): array
    {
        $details = [];

        foreach ($mark->preview as $preview) {
            $details[] = ChatMarkDetailData::from([
                'label' => __('chat.mark_summary.preview_label'),
                'value' => $this->previews->subject($preview),
            ]);
        }

        foreach ($mark->details as $detail) {
            foreach (Option::fromValue(MarkDetailType::tryFrom($detail->label)) as $type) {
                $shown = ChatMarkDetailData::from([
                    'label' => $type->label(),
                    'value' => $this->publicValueOf($mark, $type, $detail->value),
                ]);

                if ($type->is(MarkDetailType::Failure)) {
                    array_unshift($details, $shown);
                } else {
                    $details[] = $shown;
                }
            }
        }

        return $details;
    }

    /**
     * What anyone in the chat reads of the detail: what a tool was given or gave back in a few words, that it failed, or
     * which tool was refused.
     */
    private function publicValueOf(ChatMarkResource $mark, MarkDetailType $type, string $value): string
    {
        return match ($type) {
            MarkDetailType::Refusal => $this->refusedToolOf($mark),
            MarkDetailType::Failure => $this->labels->failedWord(),
            default => $this->previews->title($value),
        };
    }

    /**
     * The words of the tool that was refused, never those of the refusal, which are for the agent.
     */
    private function refusedToolOf(ChatMarkResource $mark): string
    {
        return $mark->subject->map($this->toolTitle(...))->getOrElse(__('chat.mark_summary.request_refused'));
    }

    /**
     * The words of a request of a tool: those of the domain that provides a journal tool, a driver's words for its
     * own tool, and a plain line that names no tool for any other.
     */
    private function toolTitle(string $toolName): string
    {
        return $this->toolMarks->markOf($toolName)
            ->map(self::titleOf(...))
            ->orElse($this->labels->knownLabelOf($toolName))
            ->getOrCall(self::unknownToolLine(...));
    }

    /**
     * The words the action's line shows.
     */
    private static function titleOf(ToolMark $action): string
    {
        return $action->line();
    }

    /**
     * The plain line a mark of a tool nothing names shows.
     */
    private static function unknownToolLine(): string
    {
        return __('chat.mark_summary.unknown_tool');
    }
}

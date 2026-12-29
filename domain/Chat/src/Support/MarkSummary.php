<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Resources\ChatMarkResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * The one safe summary of a mark, which its line, its details and its Copy all show: a known tool's words, a filtered
 * title, and only the details that are safe to show.
 */
#[Scoped]
final readonly class MarkSummary
{
    public function __construct(
        private MarkPreviewFilter $previews,
        private ToolLabelReader $labels,
        private ToolMarkRegistry $toolMarks,
    ) {}

    /**
     * The title the mark's line shows and Copy gives: a called tool's words when the tool is known, a plain line for an
     * unknown tool, and otherwise the mark's own words, filtered; an activity line is written by the journal itself.
     *
     * @param  string  $text  the mark's own words
     * @param  Option<string>  $calledTool  the tool the mark shows a call of
     * @return string
     */
    public function title(string $text, Option $calledTool = new None()): string
    {
        if ($calledTool->isDefined()) {
            return $this->toolTitle($calledTool->get());
        }

        return $this->previews->title($text);
    }

    /**
     * The details the mark's line and dialog show: the safe words its action wrote beside it, the few
     * words of a request that are no secret, what a tool answered in its own few words, and a refusal as a plain line; any
     * other detail is left out. That the tool failed comes first, as a line has room for one detail; a refused tool did
     * not fail.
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

        $isRefused = array_any($mark->details, self::isRefusal(...));

        foreach ($mark->details as $detail) {
            foreach (Option::fromValue(MarkDetailType::tryFrom($detail->label)) as $type) {
                if ($isRefused && $type->is(MarkDetailType::Failure)) {
                    continue;
                }

                if ($type->is(MarkDetailType::Given) && $this->isKeptOut($mark, $detail->value)) {
                    continue;
                }

                $shown = ChatMarkDetailData::from([
                    'label' => $type->label(),
                    'value' => $this->publicValueOf($type, $detail->value),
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
     * Whether what the mark's tool was given stays out of the chat, such as the query a driver finds its tools with.
     */
    private function isKeptOut(ChatMarkResource $mark, string $given): bool
    {
        return $mark->subject
            ->map(fn (string $tool): bool => $this->labels->publicDetailOf($tool, new Some($given))->isEmpty())
            ->getOrElse(false);
    }

    /**
     * Whether the detail says that the journal refused the tool.
     */
    private static function isRefusal(ChatMarkDetailData $detail): bool
    {
        return $detail->label === MarkDetailType::Refusal->value;
    }

    /**
     * What anyone in the chat reads of the detail: what a tool was given or gave back in a few words, that it failed, or
     * that it was refused, never with the words of the refusal, which are for the agent.
     */
    private function publicValueOf(MarkDetailType $type, string $value): string
    {
        return match ($type) {
            MarkDetailType::Refusal => __('chat.mark_summary.request_refused'),
            MarkDetailType::Failure => $this->labels->failedWord(),
            default => $this->previews->title($value),
        };
    }

    /**
     * The words of a request of a tool: those of the domain that provides a journal tool, a driver's words for its
     * own tool, and a plain line that names no tool for any other. A tool whose line shows only what it did, such as
     * Memory saved, says what it was to do.
     */
    private function toolTitle(string $toolName): string
    {
        $action = $this->toolMarks->markOf($toolName);
        $shownAtRequest = $action->filter(static fn (ToolMark $mark): bool => $mark->step()->is(MarkStep::Request));
        $asked = $action->flatMap(static fn (): Option => JournalToolWords::ofRequest(JournalTool::nameOf($toolName)));

        return $shownAtRequest
            ->map(self::titleOf(...))
            ->orElse($asked)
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

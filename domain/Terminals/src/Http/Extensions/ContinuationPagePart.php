<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Http\Data\ReaderLineData;
use App\Http\Enums\StateTone;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Terminals\Events\TerminalChatEvent;
use Override;

/**
 * The terminals that wait to go on with a chat of a project, each a notice on the project's page with its code and Allow.
 */
final readonly class ContinuationPagePart implements ProjectPagePart
{
    public function __construct(private ContinuationReaderExtension $continuations) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $shown = $page;

        foreach ($this->continuations->linesIn($projectId) as $line) {
            $shown = $shown->withNotice(self::noticeOf($line));
        }

        return $shown;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [TerminalChatEvent::class];
    }

    /**
     * One waiting terminal, with the chat it goes on with, its code and Allow.
     */
    private static function noticeOf(ReaderLineData $line): ProjectNoticeData
    {
        $words = array_filter([$line->text, $line->note], is_string(...));

        return ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('terminals.continuation.notice_title'),
            'text' => implode(' · ', $words),
            'actions' => [$line->action],
        ]);
    }
}

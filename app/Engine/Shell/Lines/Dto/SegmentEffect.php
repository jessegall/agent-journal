<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\Shell\Lines\Enums\UnresolvedReason;

/**
 * What one segment of a shell line does.
 */
final class SegmentEffect extends JournalDto
{
    /**
     * @param  list<Action>  $actions
     * @param  list<UnresolvedReason>  $unresolved  why it is not known; empty for one that is
     * @param  list<string>  $tools  the tools it is, such as a test runner
     * @param  bool  $isReadOnly  whether it is proven that it leaves every file as it is
     */
    public function __construct(
        public readonly array $actions,
        public readonly array $unresolved,
        public readonly array $tools,
        public readonly bool $isReadOnly,
    ) {}

    /**
     * Whether the segment writes, edits or deletes files.
     */
    public function changesFiles(): bool
    {
        return array_any($this->actions, self::isChange(...));
    }

    /**
     * Whether no rule covers the segment, so an agent can say what it does.
     */
    public function isUnknownToRules(): bool
    {
        return $this->unresolved !== [] && array_all($this->unresolved, self::isReasonUnknownToRules(...));
    }

    /**
     * Whether the action leaves a file another than it was.
     */
    private static function isChange(Action $action): bool
    {
        return in_array($action, [Action::Write, Action::Edit, Action::Delete], true);
    }

    /**
     * Whether the reason is that no rule covers the segment.
     */
    private static function isReasonUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}

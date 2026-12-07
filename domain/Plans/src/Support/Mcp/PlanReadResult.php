<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArgumentSet;
use App\Shell\Enums\ReadView;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\PlanDetail;

/**
 * Presents the same plan details for the tool and resource.
 */
final readonly class PlanReadResult
{
    public const string TOOL = 'plans_read';

    public const string ID_ARGUMENT = 'plan_id';

    private const int PHASES_PER_RESULT = 2;

    private const int INLINE_TEXT_BYTES = 600;

    public function __construct(
        private PlanRepository $plans,
        private ContinuationCodecContract $continuations,
        private TextFieldPagerContract $fields,
    ) {}

    public function read(string $planId, ToolArgumentSet $arguments): ToolResult
    {
        $cursor = $arguments->continuation();

        $position = $this->position($cursor, $planId, $arguments);

        return $this->readFrom($planId, $position);
    }

    private function first(string $planId, ReadView $view): McpReadContinuation
    {
        return new McpReadContinuation(self::TOOL, $planId, ['view' => $view->value, 'phase_offset' => 0], 0);
    }

    /**
     * @param  array<string, string>  $text
     */
    private function phases(PlanDetail $plan, McpReadContinuation $position, array $text): ToolResult
    {
        $phases = $this->shownPhases($position, $plan);

        $phaseOffset = (int) $position->filters['phase_offset'];
        $page = array_slice($phases, $phaseOffset, self::PHASES_PER_RESULT);
        $next = $this->nextPhases($plan, $position, $phaseOffset + count($page), count($phases));
        $inline = strlen(json_encode($text, JSON_THROW_ON_ERROR)) <= self::INLINE_TEXT_BYTES;

        if ($this->hasNoSeparatePage($next, $inline)) {
            $next = $this->fields->start(new McpReadContinuation(
                self::TOOL,
                $plan->id,
                ['view' => ReadView::Context->value],
                1,
                revision: $plan->revision,
            ), $text);
        }

        $fields = [
            ...$this->summary($plan),
            'phases' => array_map($this->phase(...), $page),
        ];

        if ($this->isFirstInlinePage($inline, $position, $phaseOffset)) {
            $fields = [
                ...$fields,
                ...$text,
            ];
        }

        return ToolResult::succeeded($fields, $this->nextActions($next));
    }

    private function nextPhases(
        PlanDetail $plan,
        McpReadContinuation $position,
        int $phase,
        int $count,
    ): McpReadContinuation|null {
        $hasMorePhases = $phase < $count;
        $taskOffset = $hasMorePhases ? $position->offset : $plan->nextTaskOffset;

        if ($taskOffset === null) {
            return null;
        }

        return new McpReadContinuation(
            self::TOOL,
            $plan->id,
            [...$position->filters, 'phase_offset' => $hasMorePhases ? $phase : 0],
            $taskOffset,
            revision: $plan->revision,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(PlanDetail $plan): array
    {
        return [
            'plan_id' => $plan->id,
            'number' => $plan->number,
            'title' => $plan->title,
            'type' => $plan->type->value,
            'state' => $plan->status->value,
            'revision' => $plan->revision,
            'creator' => [
                'type' => $plan->creatorType,
                'id' => $plan->creatorId,
            ],
            'progress' => [
                'finished' => $plan->progress->finished,
                'cancelled' => $plan->progress->cancelled,
                'started' => $plan->progress->started,
                'blocked' => $plan->progress->blocked,
                'total' => $plan->progress->total,
            ],
            'current_phase' => $plan->currentPhase,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function phase(PhaseDetail $phase): array
    {
        return [
            'phase_id' => $phase->id,
            'number' => $phase->number,
            'title' => $phase->title,
            'revision' => $phase->revision,
            'task_ids' => $phase->taskIds,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function text(PlanDetail $plan): array
    {
        return array_filter([
            'brief' => $plan->brief,
            'finish_note' => $plan->finishNote,
            'cancel_reason' => $plan->cancelReason,
        ], is_string(...));
    }

    /**
     * @return list<PhaseDetail>
     */
    private static function phasesWithTasks(PlanDetail $plan): array
    {
        return array_values(array_filter($plan->phases, fn (PhaseDetail $phase) => $phase->taskIds !== []));
    }

    /**
     * @return list<PhaseDetail>
     */
    private function shownPhases(McpReadContinuation $position, PlanDetail $plan): array
    {
        if ($this->isFirstPage($position)) {
            return $plan->phases;
        }

        return self::phasesWithTasks($plan);
    }

    /**
     * @return array{}|array{NextAction}
     */
    private function nextActions(McpReadContinuation|null $next = null): array
    {
        if ($next === null) {
            return [];
        }

        return [$this->continuations->link($next, 'plan_id')];
    }

    private function position(string|null $cursor, string $planId, ToolArgumentSet $arguments): McpReadContinuation
    {
        if ($cursor === null) {
            return $this->first($planId, $arguments->enumOr('view', ReadView::Summary));
        }

        return $this->continuations->open($cursor, self::TOOL, $planId);
    }

    private function readFrom(string $planId, McpReadContinuation $position): ToolResult
    {
        $view = ReadView::from($position->filters['view']);
        $isTextContinuation = isset($position->filters['text_digest']);
        $plan = $this->plans->plan($planId, $view, $isTextContinuation ? 0 : $position->offset);
        $position->assertCurrentRevision($plan->revision);

        $text = $this->text($plan);

        if ($isTextContinuation) {
            return $this->fields->page($this->summary($plan), $text, $position, 'plan_id');
        }

        return $this->phases($plan, $position, $text);
    }

    /** @phpstan-assert-if-true =null $next */
    private function hasNoSeparatePage(\App\Mcp\Support\McpReadContinuation|null $next, bool $inline): bool
    {
        return $next === null && ! $inline;
    }

    private function isFirstInlinePage(
        bool $inline,
        \App\Mcp\Support\McpReadContinuation $position,
        int $phaseOffset,
    ): bool
    {
        return $inline && $position->offset === 0 && $phaseOffset === 0;
    }

    private function isFirstPage(\App\Mcp\Support\McpReadContinuation $position): bool
    {
        return $position->offset === 0;
    }
}

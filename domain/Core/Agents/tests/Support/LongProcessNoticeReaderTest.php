<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\Some;
use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Events\ProcessReviewRequested;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Support\LongProcessNoticeReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LongProcessNoticeReader::class)]
final class LongProcessNoticeReaderTest extends EngineTestCase
{
    use SeedsAssignments;

    #[TestWith([5, false, false], 'the first review of a short one')]
    #[TestWith([10, true, true], 'the second review')]
    #[TestWith([15, false, true], 'the first review of one that runs long')]
    public function test_the_agent_above_hears_of_a_process_from_its_second_review_on(int $minutes, bool $isRepeated, bool $isNoticed): void
    {
        [$parent, $child] = $this->assignedFamily();

        $notices = $this->app->make(LongProcessNoticeReader::class);

        $notice = $notices->noticeOf($this->reviewOf($child->actorId, $minutes, $isRepeated));
        $ofParent = $notices->noticeOf($this->reviewOf($parent->actorId, $minutes, $isRepeated));

        $this->assertSame($isNoticed, $notice->isDefined());
        $this->assertTrue($ofParent->isEmpty());

        foreach ($notice as $job) {
            $this->assertSame($parent->actorId, $job->actorId);
            $this->assertStringContainsString($child->name, $job->notice);
            $this->assertStringContainsString('page suite', $job->notice);
        }
    }

    /**
     * The request to review a process of the agent that runs for the minutes.
     */
    private function reviewOf(string $actorId, int $minutes, bool $isRepeated): ProcessReviewRequested
    {
        return new ProcessReviewRequested(
            '01JBBBBBBBBBBBBBBBBBBBBBBB',
            $actorId,
            InboxSubject::of('01JBBBBBBBBBBBBBBBBBBBBBBC'),
            'page suite',
            ProcessActivityData::from([
                'minutesRunning' => $minutes,
                'isOutputKnown' => false,
                'processorUse' => ProcessorUse::Working,
            ]),
            60,
            false,
            $isRepeated,
            new Some(8312),
        );
    }
}

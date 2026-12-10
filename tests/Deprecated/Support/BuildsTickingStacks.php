<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Sessions\States\ProfileState;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\Support\Storage\FrameRecord;
use App\Deprecated\Support\Storage\FrameRecordList;
use Carbon\CarbonImmutable;

/**
 * Stacks of running sessions written straight to the database, with a bottom frame, a frame of a type that does not
 * tick, and frames of a ticking type named after a prefix.
 */
trait BuildsTickingStacks
{
    use ResolvesTargetStacks;

    /**
     * @param  list<string>  $subjects  one ticking frame per subject, its frame id the subject itself, saved as the
     *                                  ticking state's value of the name given
     */
    private function tickingStack(
        string $tickingType,
        array $subjects,
        CarbonImmutable $enteredAt,
        string $plainType = 'test.plain',
        string $subjectValue = 'subject',
    ): AgentStackRecord {
        $session = $this->journal->idleAgent('Ticking agent')
            ->startSession('Ticking agent', 'Ticking agent')
            ->sessionCalled('Ticking agent');
        $agent = $this->journal->agentCalled('Ticking agent');
        $records = [
            // The profile state is saved with its agent and session, as a session's opening writes them.
            new FrameRecord(
                "{$session->id}-profile",
                StateTypeCatalogue::keyOf(ProfileState::class),
                NoSubject::None,
                true,
                1,
                $enteredAt,
                ['agentId' => $agent->id, 'sessionId' => $session->id],
            ),
            new FrameRecord(
                "{$session->id}-plain",
                $plainType,
                NoSubject::None,
                false,
                1,
                $enteredAt,
            ),
        ];

        foreach ($subjects as $subject) {
            $records[] = new FrameRecord(
                $subject,
                $tickingType,
                new SubjectReference($subject, 1),
                false,
                1,
                $enteredAt,
                [$subjectValue => $subject],
            );
        }

        $stackRecord = self::lockedActiveStackOf($session->target)->get();
        $ticking = $this->app->make(StateTypeCatalogue::class)->ticking();
        $stackRecord->saveFrames(new FrameRecordList($records), $ticking);

        return $stackRecord;
    }
}

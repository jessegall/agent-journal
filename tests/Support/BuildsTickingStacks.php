<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Agents\AgentCreation;
use App\Engine\Enums\NoSubject;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStackRow;
use App\Sessions\AgentSessions;
use App\Sessions\States\ReadyState;
use App\States\References\SubjectReference;
use App\States\StateTypes;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Agents\TestSelections;

/**
 * Stacks of running sessions written straight to the database, with a bottom frame, a frame of a type that does not
 * tick, and frames of a ticking type named after a prefix.
 */
trait BuildsTickingStacks
{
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
    ): AgentStackRow {
        $agent = AgentCreation::create('Ticking agent', 'main-agent', $this->localWorkspace());
        $session = $this->app->make(AgentSessions::class)->start(
            $agent,
            TestSelections::of(),
            TestSelections::requestId(),
        );
        $records = [
            // The ready state is saved with its agent and session, as a session's opening writes them.
            new FrameRecord(
                "{$session->id}-ready",
                StateTypes::keyOf(ReadyState::class),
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

        $row = new AgentStackRow();
        $row->startFor(
            new StackTarget($agent->id, $session->id),
            new FrameRecords($records),
            $this->app->make(StateTypes::class)->ticking(),
        );

        return $row;
    }
}

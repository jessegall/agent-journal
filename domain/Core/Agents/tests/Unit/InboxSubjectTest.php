<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InboxSubject::class)]
final class InboxSubjectTest extends EngineTestCase
{
    public function test_a_subject_gives_back_the_inbox_it_was_made_of(): void
    {
        $this->assertSame(
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            InboxSubject::inboxIdOf(InboxSubject::of('01JAAAAAAAAAAAAAAAAAAAAAAA'))->get(),
        );

        $this->assertTrue(InboxSubject::inboxIdOf('script:01JAAAAAAAAAAAAAAAAAAAAAAA')->isEmpty());
    }

    public function test_a_subject_without_an_inbox_is_refused(): void
    {
        $this->assertThrows(static fn () => InboxSubject::of(''), AgentRefused::class);
    }
}

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Drivers\Enums\HookDecision;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\States\QuestionNoteState;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Tests\Support\NotesAssertableJournal;
use Override;
use PHPUnit\Framework\Assert;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\ActingAs;
use Tests\Support\Journal\TurnEnds;

#[TestSubject(QuestionNoteState::class)]
final class QuestionNoteStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_that_asked_a_question_may_stop_once_it_wrote_the_answer(): void
    {
        $agent = $this->agentActor();
        $question = new CreateTestNoteCommand(CreateNoteData::new('Where do the boxes go?'));
        $reply = new CreateTestNoteCommand(CreateNoteData::new('To the attic.'));

        $this->journal->dispatched([
            new ActingAs($agent, $question),
            'held' => TurnEnds::of($agent),
            new ActingAs($agent, $reply),
            'free' => TurnEnds::of($agent),
            static function (array $turns): void {
                Assert::assertSame(HookDecision::Deny, $turns['held']->decision);
                Assert::assertNotSame(HookDecision::Deny, $turns['free']->decision);
            },
        ], function (NotesAssertableJournal $journal): void {
            $journal->assertNotesAre(['Where do the boxes go?', 'To the attic.']);
        });
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Scripts;

use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptValidator::class)]
final class ScriptWordsOfDomainsTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }

    /**
     * The line a script is refused at.
     */
    public function test_a_line_that_cannot_work_for_an_actor_of_the_block_is_refused(): void
    {
        $redirectForAgents = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REDIRECT Chat event.inboxId\nEND\n";
        $stopForUsers = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  STOP\nEND\n";
        $redirectForAny = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  REDIRECT Chat event.inboxId\nEND\n";

        $this->assertSame(7, $this->refusedLineOf($redirectForAgents));
        $this->assertSame(6, $this->refusedLineOf($stopForUsers));
        $this->assertSame(7, $this->refusedLineOf($redirectForAny));
    }

    public function test_an_if_on_the_actor_type_narrows_its_branch_and_its_else_to_the_rest(): void
    {
        $inIf = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\"\n    REDIRECT Chat event.inboxId\n  END\nEND\n";
        $inElse = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.Agent\" AND event.number IS 1\n    SEND \"First\"\n  ELSE\n    REDIRECT Chat event.inboxId\n  END\nEND\n";
        $throughOr = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\" OR event.number IS 1\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

        $plainElse = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.Agent\"\n    SEND \"First\"\n  ELSE\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($inIf)));
        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($plainElse)));
        $this->assertSame(10, $this->refusedLineOf($inElse));
        $this->assertSame(8, $this->refusedLineOf($throughOr));
    }

    public function test_a_value_of_a_fixed_set_that_does_not_exist_is_refused(): void
    {
        $known = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Open\n    SEND \"Open\"\n  END\nEND\n";
        $unknown = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Done\n    SEND \"Done\"\n  END\nEND\n";

        $this->assertSame([], ScriptValidator::problemsOf(ScriptParser::parse($known)));
        $this->assertSame(6, $this->refusedLineOf($unknown));
    }

    /**
     * @param  string  $source
     * @return int
     */
    private function refusedLineOf(string $source): int
    {
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($source));

        if ($problems === []) {
            $this->fail($source);
        }

        return $problems[0]->scriptLine;
    }
}

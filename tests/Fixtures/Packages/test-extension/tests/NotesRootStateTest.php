<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\ToolRuleType;
use Domain\TestExtension\States\NotesRootState;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotesRootState::class)]
final class NotesRootStateTest extends EngineTestCase
{
    public function test_the_state_declares_which_written_commands_to_refuse(): void
    {
        $rules = new NotesRootState()->toolRules(ToolCaller::ofRun('run-1'));

        $this->assertSame(ToolRuleType::RefusedCommands, $rules[0]->type);
        $this->assertSame('git', $rules[0]->refusedCommands[0]->program);
        $this->assertSame(['push', '*', 'main'], $rules[0]->refusedCommands[0]->words);
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}

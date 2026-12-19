<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\InstructionPreviewData;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;

#[EngineTest(DialogReferenceData::class)]
final class DialogReferenceDataTest extends EngineTestCase
{
    public function test_a_dialog_is_named_by_its_class_and_the_domain_of_it(): void
    {
        $this->assertSame('tasks.create-task-command', DialogReferenceData::to(CreateTaskCommand::class)->key);
        $this->assertSame('agents.update-agent-command', DialogReferenceData::to(UpdateAgentCommand::class)->key);
        $this->assertSame('core.instruction-preview-data', DialogReferenceData::to(InstructionPreviewData::class)->key);
    }

    public function test_a_dialog_for_one_subject_differs_from_that_for_another(): void
    {
        $dialog = DialogReferenceData::to(CreateTaskCommand::class);

        $this->assertSame("{$dialog->key}.first", $dialog->for('first')->key);
        $this->assertNotSame($dialog->for('first')->key, $dialog->for('second')->key);
    }
}

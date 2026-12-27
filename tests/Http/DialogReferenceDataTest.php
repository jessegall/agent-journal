<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\UpdateLogDialog;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DialogReferenceData::class)]
final class DialogReferenceDataTest extends EngineTestCase
{
    public function test_a_dialog_is_named_by_its_class_and_the_domain_of_it(): void
    {
        $this->assertSame('tasks.create-task-command', DialogReferenceData::to(CreateTaskCommand::class)->key);
        $this->assertSame('agents.update-agent-command', DialogReferenceData::to(UpdateAgentCommand::class)->key);
        $this->assertSame('core.update-log-dialog', DialogReferenceData::to(UpdateLogDialog::class)->key);
    }

    public function test_a_dialog_for_one_subject_differs_from_that_for_another(): void
    {
        $dialog = DialogReferenceData::to(CreateTaskCommand::class);

        $this->assertSame("{$dialog->key}.first", $dialog->for('first')->key);
        $this->assertNotSame($dialog->for('first')->key, $dialog->for('second')->key);
    }

    public function test_a_dialog_that_reads_names_its_record_and_the_component_that_draws_it_and_a_form_names_none(): void
    {
        $dialog = DialogReferenceData::forRecord(UpdateLogDialog::class, '01ARZ3NDEKTSV4RRFFQ69G5FAV');

        $this->assertSame('01ARZ3NDEKTSV4RRFFQ69G5FAV', $dialog->recordId->get());
        $this->assertSame('pages/settings/partials/UpdateLogDialog', $dialog->component->get()->path);
        $this->assertTrue(DialogReferenceData::to(CreateTaskCommand::class)->component->isEmpty());
    }
}

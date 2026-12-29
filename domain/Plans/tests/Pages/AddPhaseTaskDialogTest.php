<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Http\Dialogs\AddPhaseTaskDialog;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddPhaseTaskDialog::class)]
final class AddPhaseTaskDialogTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_it_offers_the_first_20_open_tasks_and_finds_another_by_its_title(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        for ($number = 1; $number <= 21; $number++) {
            $this->task();
        }

        $needle = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Needle', brief: '')));
        $dialog = DialogReferenceData::forRecord(AddPhaseTaskDialog::class, $phase->id);

        $this->assertDialog("/plans/{$plan->id}", $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.groups.0.choices', 20));

        $this->assertDialog("/plans/{$plan->id}", $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.groups.0.choices', 1)
            ->where('dialog.groups.0.choices.0.value', $needle->id)
            ->where('dialog.groups.0.choices.0.isChosen', true), ['words' => 'needle']);
    }

    public function test_it_leaves_out_what_the_plan_holds_and_its_choice_adds_the_task(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $planned = $this->task();
        $free = $this->task();
        $address = ReaderActionAddress::of(AddPhaseTaskCommand::class, $plan->id, ['phase' => $phase->id]);
        $dialog = DialogReferenceData::forRecord(AddPhaseTaskDialog::class, $phase->id);

        $this->post($address, ['task' => $planned->id]);

        $this->assertDialog("/plans/{$plan->id}", $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.action', $address)
            ->has('dialog.groups.0.choices', 1)
            ->where('dialog.groups.0.choices.0.value', $free->id));
    }
}

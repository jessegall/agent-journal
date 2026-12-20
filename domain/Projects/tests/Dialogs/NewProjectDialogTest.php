<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NewProjectDialog::class)]
final class NewProjectDialogTest extends EngineTestCase
{
    public function test_the_dialog_step_asks_a_name_and_posts_it_to_create_the_project(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            NewProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.layout.title', __('projects.pages.setups.new.title'))
            ->where('dialog.layout.primary.label', __('projects.pages.setups.new.create_label'))
            ->where('dialog.form.nameLabel', __('projects.pages.setups.new.name_label'))
            ->where('dialog.createHref', route('projects.new.store'))
            ->where(
                'dialog.createdStep.dialog.key', DialogReferenceData::to(ProjectAddedDialog::class)->key,
            )
            ->where('dialog.step.path', 'components/setups/NewProjectStep')
            ->etc());
    }

    public function test_the_add_project_dialog_and_new_chat_offer_a_new_project(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ),
            )
            ->etc());

        $this->get(route('chats.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'form.projects',
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ),
            )
            ->etc());
    }
}

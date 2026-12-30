<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewProjectDialog::class)]
final class NewProjectInNewChatTest extends EngineTestCase
{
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
                'projectOptions.projects',
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ),
            )
            ->etc());
    }
}

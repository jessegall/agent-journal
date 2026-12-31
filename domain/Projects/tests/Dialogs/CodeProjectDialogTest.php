<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\CodeProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CodeProjectDialog::class)]
final class CodeProjectDialogTest extends EngineTestCase
{
    public function test_it_offers_an_empty_project_made_at_a_press_and_a_clone_from_any_git_address(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            CodeProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.step.path', 'components/setups/CodeProjectStep')
            ->where('dialog.layout.title', __('projects.pages.setups.connect.title'))
            ->where('dialog.layout.options.0.choice', 'new')
            ->where('dialog.layout.options.0.dialog', null)
            ->where('dialog.createHref', route('projects.new.store', ['opensChat' => 1]))
            ->where('dialog.cloneStep.dialog.key', DialogReferenceData::to(NewProjectDialog::class)->key));
    }
}

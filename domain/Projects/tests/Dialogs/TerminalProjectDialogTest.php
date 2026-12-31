<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\ChatDomain;
use Domain\Projects\Http\Dialogs\TerminalProjectDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalProjectDialog::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class TerminalProjectDialogTest extends EngineTestCase
{
    public function test_the_step_gives_the_command_and_comes_back_to_the_page_it_is_open_over(): void
    {
        $this->actor();

        $dialog = DialogReferenceData::to(TerminalProjectDialog::class);

        $this->assertDialog(route('projects.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.step.path', 'components/setups/TerminalStep')
            ->where('dialog.startSection.command', null)
            ->where('dialog.startSection.connectingHref', '/projects'));

        $this->post('/setup/local', ['next' => '/projects']);

        $this->assertDialog(route('projects.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.startSection.command', str_contains(?, 'opens=1')));
    }
}

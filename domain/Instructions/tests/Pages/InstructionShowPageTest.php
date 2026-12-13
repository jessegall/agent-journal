<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\SafeMarkdown;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;

#[Tests(InstructionShowPage::class)]
final class InstructionShowPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_piece_shows_beside_the_list_with_its_edit_form_and_switch(): void
    {
        $instruction = $this->instruction();

        $this->get("/instructions/{$instruction->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $instruction->id)
            ->where('reader.title', self::NAME)
            ->where('reader.subtitle', __('instructions.state.enabled'))
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf(self::BODY))
            ->where('reader.menu.forms.0.fields.1.type', 'markdown')
            ->where('reader.menu.groups.1.items.0.label', __('instructions.actions.disable')));
    }

    public function test_switching_the_piece_off_shows_it_switched_off(): void
    {
        $instruction = $this->instruction();

        $this->post(ReaderActionAddress::of(UpdateUserInstructionCommand::class, $instruction->id, ['enabled' => '0']));

        $this->get("/instructions/{$instruction->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', __('instructions.state.disabled')));
    }

    public function test_an_unknown_piece_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/instructions/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}

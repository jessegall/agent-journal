<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\SafeMarkdown;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;

#[PageTest(InstructionShowPage::class)]
final class InstructionShowPageTest extends EngineTestCase
{
    use SeedsInstructions;

    private const string EDITED = 'Plain.';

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
            ->where('reader.menu.groups.0.items.0.label', __('instructions.actions.disable'))
            ->where('reader.menu.groups.0.items.1.label', __('instructions.actions.edit'))
            ->where('reader.menu.groups.1.items.0.label', __('instructions.actions.download')));
    }

    public function test_the_edit_form_gives_the_piece_the_text_it_sends(): void
    {
        $instruction = $this->instruction();
        $forms = $this->get("/instructions/{$instruction->id}")->inertiaProps('reader.menu.forms');
        $edit = array_find($forms, static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(UpdateUserInstructionCommand::class)->key);
        $values = array_column($edit['fields'], 'value', 'name');

        $this->from("/instructions/{$instruction->id}")->post($edit['url'], [
            ...$values,
            'body' => self::EDITED,
        ])->assertRedirect("/instructions/{$instruction->id}");

        $this->get("/instructions/{$instruction->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf(self::EDITED)));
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

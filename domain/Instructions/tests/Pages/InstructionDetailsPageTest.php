<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Http\Pages\InstructionDetailsPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(InstructionDetailsPage::class)]
final class InstructionDetailsPageTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProfiles;

    public function test_whether_agents_read_it_is_saved_there(): void
    {
        $instruction = $this->instruction();
        $href = route('instructions.details', $instruction->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.0.name', 'enabled')
            ->where('details.0.value', '1'));

        $this->from($href)->post($page->inertiaProps('text.saveHref'), ['enabled' => '0']);

        $this->assertDatabaseHas('user_instructions', [
            'id' => $instruction->id,
            'is_enabled' => false,
        ]);
    }

    public function test_its_place_and_whom_it_is_for_are_saved_there(): void
    {
        $first = $this->instruction('First text.');
        $second = $this->instruction('Second text.');

        $this->profile();

        $href = route('instructions.details', $second->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.1.name', 'previousId')
            ->where('details.1.value', $first->id)
            ->where('details.2.type', 'heading')
            ->where('details.3.value', '1'));

        $this->from($href)->post($page->inertiaProps('details.1.saveHref'), ['previousId' => '0']);
        $this->from($href)->post($page->inertiaProps('details.3.saveHref'), ['isGiven' => '0']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.1.value', '0')
            ->where('details.3.value', '0'));
    }

    public function test_a_draft_already_says_whom_it_is_for(): void
    {
        $this->actor();

        $this->profile();

        $draft = $this->dispatch(new DraftUserInstructionCommand());

        $this->get(route('instructions.details', $draft->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.2.type', 'heading')
            ->where('details.3.value', '1'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\InstructionDetailsPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionDetailsPage::class)]
final class InstructionDetailsPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_whether_agents_read_it_is_saved_there(): void
    {
        $instruction = $this->instruction();
        $href = route('instructions.details', $instruction->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.0.name', 'enabled')
            ->where('details.0.value', '1'));

        $this->from($href)->post($page->inertiaProps('textAddress.saveHref'), ['enabled' => '0']);

        $this->assertDatabaseHas('user_instructions', [
            'id' => $instruction->id,
            'is_enabled' => false,
        ]);
    }

    public function test_its_place_is_saved_there(): void
    {
        $first = $this->instruction('First text.');
        $second = $this->instruction('Second text.');

        $href = route('instructions.details', $second->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.1.name', 'previousId')
            ->where('details.1.value', $first->id));

        $this->from($href)->post($page->inertiaProps('details.1.saveHref'), ['previousId' => '0']);
        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.1.value', '0'));
    }
}

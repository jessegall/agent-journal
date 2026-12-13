<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[Tests(InstructionsIndexPage::class)]
final class InstructionsIndexPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_list_shows_the_pieces_and_offers_a_new_one_with_the_placeholders(): void
    {
        $instruction = $this->instruction();

        $this->get('/instructions')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.key', $instruction->id)
            ->where('frame.forms.0.fields.1.type', 'markdown')
            ->where('frame.forms.0.fields.1.options', fn (Collection $options): bool => $options->contains('value', 'agent.name'))
            ->where('reader.title', __('instructions.shipped.title'))
            ->where('reader.sections.0.lines.0.text', 'access'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\ShippedInstructionDetailsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedInstructionDetailsPage::class)]
final class ShippedInstructionDetailsPageTest extends EngineTestCase
{
    public function test_the_built_in_instruction_shows_its_author_and_has_no_text_save_action(): void
    {
        $this->actor();

        $href = route('instructions.built-in.details', 'access');

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('textAddress.saveHref', null)
            ->where('details.0.name', 'author')
            ->where('details.0.type', 'fact'));
    }
}

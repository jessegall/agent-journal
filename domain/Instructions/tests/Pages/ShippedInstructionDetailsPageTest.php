<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\ShippedInstructionDetailsPage;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ShippedInstructionDetailsPage::class)]
final class ShippedInstructionDetailsPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_built_in_instruction_is_left_out_for_one_profile(): void
    {
        $this->actor();

        $this->profile();

        $href = route('instructions.built-in.details', 'access');

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.saveHref', null)
            ->where('details.1.type', 'heading')
            ->where('details.2.value', '1'));

        $this->from($href)->post($page->inertiaProps('details.2.saveHref'), ['isGiven' => '0']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page->where('details.2.value', '0'));
    }
}

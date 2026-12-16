<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ShippedInstructionShowPage::class)]
final class ShippedInstructionShowPageTest extends EngineTestCase
{
    public function test_a_shipped_piece_shows_its_text_beside_the_list(): void
    {
        $this->actor();

        $this->get(route('instructions.built-in', 'access'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('reader.title', 'Access')
            ->where('reader.meta', __('core.instructions.section.journal'))
            ->where('reader.bodyHtml', fn (string $html): bool => ! str_contains($html, '<h1') && str_contains($html, '<h2'))
            ->where('filters.listHref', route('instructions.index')));
    }

    public function test_a_piece_nothing_ships_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('instructions.built-in', 'unknown'))->assertNotFound();
    }
}

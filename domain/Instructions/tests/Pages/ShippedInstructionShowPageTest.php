<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedInstructionShowPage::class)]
final class ShippedInstructionShowPageTest extends EngineTestCase
{
    public function test_a_shipped_piece_is_only_read_on_its_full_page(): void
    {
        $this->actor();

        $this->get(route('instructions.built-in', 'access'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('editor/Editor')
            ->where('text.title', 'Access')
            ->where('text.saveHref', null)
            ->where('text.body', fn (string $body): bool => str_starts_with(trim($body), '- Use your own account'))
            ->has('panels', 1)
            ->where('breadcrumbs.0.href', route('instructions.index')));
    }

    public function test_a_piece_nothing_ships_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('instructions.built-in', 'unknown'))->assertNotFound();
    }
}

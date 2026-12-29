<?php

declare(strict_types=1);

namespace Tests\Instructions;

use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Domain\Projects\Tests\Support\SeedsProjects;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedInstructionShowPage::class)]
final class ShippedInstructionShowPageTest extends EngineTestCase
{
    use SeedsProjects;

    public function test_every_piece_the_list_links_to_opens(): void
    {
        $this->actor();

        $this->assertEveryLinkedPieceOpens();
    }

    public function test_every_piece_the_list_links_to_opens_in_a_journal_with_a_project(): void
    {
        $this->project();

        $this->assertEveryLinkedPieceOpens();
    }

    /**
     * Opens the page of every shipped piece the list of instructions links to.
     */
    private function assertEveryLinkedPieceOpens(): void
    {
        $lines = [];

        $this->get(route('instructions.index'))->assertInertia(
            static function (AssertableInertia $page) use (&$lines): void {
                $lines = $page->toArray()['props']['landing']['sections'][0]['lines'];
            },
        );

        $links = array_column($lines, 'href');

        $this->assertContains(route('instructions.built-in', 'comments'), $links);

        foreach ($links as $link) {
            $this->get($link)->assertInertia(static fn (AssertableInertia $page) => $page->component('editor/Editor'));
        }
    }
}

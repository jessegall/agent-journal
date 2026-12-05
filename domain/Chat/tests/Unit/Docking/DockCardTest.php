<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Docking;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\DisclosureStatus;
use App\Processes\Enums\OutputStream;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Data\TerminalSelectorData;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Exceptions\DockCardInvalid;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\CountedProgress;
use Domain\Chat\Support\Cards\Disclosure;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\Subtitle;
use PHPUnit\Framework\TestCase;

/**
 * A dock card is built from typed elements: sibling keys are unique, progress stays in range, a disclosure shows
 * something, console text is plain, and a card past its budget is marked to show only its summary.
 */
final class DockCardTest extends TestCase
{
    private const string RUN_ID = '01JC0000000000000000000000';

    public function test_a_card_of_a_header_and_two_lines_is_built_within_its_budget(): void
    {
        $header = new DockHeader('Release review', Icon::Plan);
        $card = DockCard::named(
            $header,
            Stack::of('root', new Subtitle('holder', 'x'), new Subtitle('state', 'y')),
        );

        $this->assertSame($header->title, $card->header->title);
        $this->assertSame(['holder', 'state'], array_map(fn (DockElement $element) => $element->key(), $card->root->children()));
        $this->assertFalse($card->isOverBudget);
    }

    public function test_a_header_without_a_title_is_refused(): void
    {
        $this->expectExceptionObject(DockCardInvalid::blankName());

        new DockHeader(' ', Icon::Plan);
    }

    public function test_two_siblings_with_one_key_are_refused(): void
    {
        $this->expectExceptionObject(DockCardInvalid::repeatedKey('title'));

        DockCard::named(new DockHeader('Twice', Icon::Plan), Stack::of('root', new Subtitle('title', 'x'), new Subtitle('title', 'y')));
    }

    public function test_progress_past_its_total_is_refused(): void
    {
        $this->expectExceptionObject(DockCardInvalid::progressOutOfRange('checks', 9, 8));

        new CountedProgress('checks', 9, 8);
    }

    public function test_a_disclosure_with_an_empty_body_is_refused(): void
    {
        $this->expectExceptionObject(DockCardInvalid::emptyDisclosure('checks'));

        new Disclosure('checks', 'Checks', DisclosureStatus::Closed, Stack::of('body'));
    }

    public function test_a_card_of_more_than_128_elements_is_over_its_budget(): void
    {
        $lines = array_map(fn (int $index) => new Subtitle("line-{$index}", 'x'), range(1, DockCard::NODE_LIMIT));

        $this->assertTrue(DockCard::named(new DockHeader('Many', Icon::Plan), Stack::of('root', ...$lines))->isOverBudget);
    }

    public function test_console_output_names_the_stream_and_subject(): void
    {
        $selector = TerminalSelectorData::from(['runId' => self::RUN_ID, 'piece' => 3, 'stream' => OutputStream::Stderr]);
        $output = new ConsoleOutput('stderr', $selector);

        $this->assertSame(ConsoleStream::Stderr, $output->stream);
        $this->assertSame(self::RUN_ID, $output->selector->runId);
        $this->assertSame(3, $output->selector->piece);
    }
}

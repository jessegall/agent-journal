<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Domains\ShippedText;
use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedInstructionShowPage::class)]
final class ShippedInstructionShowPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ShipsInstructions;

    public function test_a_piece_without_a_record_is_only_read_on_its_full_page(): void
    {
        $this->actor();

        $this->get(route('instructions.built-in', 'access'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('editor/Editor')
            ->where('text.title', 'Access')
            ->where('textAddress.saveHref', null)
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

    public function test_a_changed_piece_shows_the_original_and_its_actions_when_asked(): void
    {
        $this->actingOwner();

        $this->rewrite($this->access(), "# Access\n\nMine.");

        $this->get(route('instructions.built-in', 'access'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.body', fn (string $body): bool => trim($body) === 'Mine.')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read->has('originals', 1))
            ->reloadOnly('shippedActions', static fn (AssertableInertia $read) => $read->has('shippedActions', 1)));
    }

    public function test_a_visit_looks_the_record_of_the_piece_up_once(): void
    {
        $this->actingOwner();

        $this->rewrite($this->access(), 'Mine.');

        $queries = $this->queriesOn('shipped_instructions', $this->openAccess(...));
        $ofPiece = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"shipped_key" = ?'));

        $this->assertCount(1, $ofPiece);
    }

    public function test_a_shipped_piece_shows_no_mark_while_it_stands_as_shipped(): void
    {
        $this->actingOwner();

        $this->access();

        $this->get(route('instructions.built-in', 'access'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped', null)
            ->missing('originals')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read->where('originals', [])));
    }

    public function test_a_changed_piece_offers_its_original_and_a_reset(): void
    {
        $this->actingOwner();

        $this->rewrite($this->access(), 'Mine.');

        $this->get(route('instructions.built-in', 'access'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped.isNewVersion', false)
            ->has('shipped.reset')
            ->where('shipped.take', null)
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->where('originals.0.mine.0.lines.0.text', 'Mine.')
                ->where('originals.0.mine.0.lines.0.isDifferent', true)
                ->where('originals.0.hasNewVersion', false)));
    }

    public function test_one_changed_word_marks_one_line_of_a_text_the_original_wraps(): void
    {
        $this->actingOwner();

        $this->access();

        $shell = ShippedInstruction::query()->shippedAs('shell')->sole();
        $unwrapped = (string) preg_replace('/\n  +/', ' ', $shell->body);

        $this->assertNotSame($shell->body, $unwrapped);

        $this->rewrite($shell, str_replace('before you try again', 'before you go on', $unwrapped));

        $isOne = static fn (Collection $runs): bool => $runs->flatMap(static fn (array $run): array => $run['lines'])
            ->where('isDifferent', true)
            ->count() === 1;

        $this->get(route('instructions.built-in', 'shell'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->where('originals.0.mine', $isOne)
                ->where('originals.0.original', $isOne)));
    }

    public function test_a_placeholder_reads_as_words_and_stays_a_placeholder_when_saved(): void
    {
        $this->actingOwner();

        $this->access();

        $shell = ShippedInstruction::query()->shippedAs('shell')->sole();
        $href = route('instructions.built-in', 'shell');

        $page = $this->get($href)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('text.body', static fn (string $body): bool => ! str_contains($body, '{{')
                && str_contains($body, '‹'.__('core.instructions.placeholders.container').'›')));

        $body = $page->inertiaProps('text.body')."\n- Ask first.";

        $this->from($href)->post($page->inertiaProps('textAddress.saveHref'), [
            'name' => 'Shell',
            'body' => $body,
        ]);

        $this->assertStringContainsString('- {{ agent.container }}', $shell->refresh()->body);
    }

    #[WritesRecords('A newer text of a piece comes only with another version of the journal.')]
    public function test_a_new_version_of_a_changed_piece_can_be_taken_or_kept(): void
    {
        $this->actingOwner();

        $instruction = $this->access();

        $this->rewrite($instruction, 'Mine.');

        $older = ['text' => ShippedText::digestOf('Older.')];

        ShippedInstruction::query()->whereKey($instruction->id)->update(['shipped_digests' => $older]);

        $this->get(route('instructions.built-in', 'access'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped.isNewVersion', true)
            ->where('shipped.reset', null)
            ->has('shipped.take')
            ->has('shipped.keep')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->where('originals.0.hasNewVersion', true)
                ->has('originals.0.take')
                ->has('originals.0.keep')));
    }

    public function test_a_user_writes_their_own_text_of_a_piece_under_its_title(): void
    {
        $this->actingOwner();

        $instruction = $this->access();
        $href = route('instructions.built-in', 'access');

        $page = $this->get($href)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('textFields.isTitleFixed', true));

        $this->from($href)->post($page->inertiaProps('textAddress.saveHref'), [
            'name' => 'Access',
            'body' => 'Ask first.',
        ]);

        $this->assertSame("# Access\n\nAsk first.", ShippedInstruction::query()->findOrFail($instruction->id)->body);

        $this->get($href)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('text.body', 'Ask first.')
            ->where('shipped.isNewVersion', false));
    }

    private function openAccess(): void
    {
        $this->get(route('instructions.built-in', 'access'))->assertOk();
    }
}

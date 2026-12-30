<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notes\Http\Pages\NotesIndexPage;
use Domain\Notes\Tests\Support\SeedsNotes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(NotesIndexPage::class)]
final class NotesIndexPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotes;

    public function test_the_notes_come_by_title_with_their_project_and_first_line(): void
    {
        $this->actor();

        $shop = $this->project();
        $stock = $this->project('Stock');

        $this->note($shop->id, 'Test server', "**203.0.113.7**\n\nOnly for tests.");
        $this->note($stock->id, 'mail settings', 'smtp.shop.example');

        $this->get('/notes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.total', 2)
            ->where('results.items.0.label', 'mail settings')
            ->where('results.items.0.line', 'You · Stock · smtp.shop.example')
            ->where('results.items.1.line', 'You · Webshop · 203.0.113.7'));
    }

    public function test_the_filter_chooses_a_project_which_a_new_note_starts_with(): void
    {
        $this->actor();

        $shop = $this->project();

        $this->note($shop->id);
        $this->note($this->project('Stock')->id, 'Staging database');

        $this->get("/notes?project={$shop->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', 1)
            ->where('results.items.0.label', 'Test server')
            ->has('filters.groups.0.choices', 3)
            ->where('frame.forms.0.fields.2.value', $shop->id));
    }

    public function test_the_search_finds_a_note_by_its_title(): void
    {
        $this->actor();

        $shop = $this->project();

        $this->note($shop->id);
        $this->note($shop->id, 'Release days', 'Tuesday');

        $this->get('/notes?search=server')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', 1)
            ->where('results.items.0.label', 'Test server'));
    }

    public function test_the_list_opens_with_the_notes_of_more_writers_than_one_query_gives(): void
    {
        $this->actor();

        $this->fillWithWriters(QueryLimit::RECORD_LIMIT + 1);

        $this->get('/notes')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', QueryLimit::RECORD_LIMIT + 1));
    }

    /**
     * Has so many agents write one note each.
     */
    #[WritesRecords('more agents with a note than a command makes in the time of a test')]
    private function fillWithWriters(int $count): void
    {
        $accountId = $this->codexAccount('Agent');

        $agents = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => strtolower((string) Str::ulid()),
            'number' => $number + 1000,
            'name' => "Writer {$number}",
            'driver' => 'claude.stream-json',
            'model' => 'opus',
            'effort' => 'medium',
            'account_id' => $accountId,
        ], range(1, $count));

        $notes = array_map(static fn (array $agent): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $agent['actor_id'],
            'number' => $agent['number'],
            'title' => "Note of {$agent['name']}",
            'text' => '203.0.113.7',
        ], $agents);

        DB::table('agents')->insert($agents);
        DB::table('notes')->insert($notes);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\LeaveOutShownItems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notes\Tests\Support\SeedsNotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(LeaveOutShownItems::class)]
final class LeaveOutShownItemsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotes;
    use SwitchesPages;

    public function test_an_item_the_browser_shows_comes_as_its_digest_and_one_that_changed_comes_whole(): void
    {
        $shown = self::row('a', 'Één / twee "drie" …');
        $changed = self::row('b', 'Changed');

        $props = $this->answer(['rows' => [
            'items' => [$shown, $changed],
            'total' => 2,
        ]], 'rows', [$shown]);

        $this->assertSame([[LeaveOutShownItems::LEFT_OUT => self::digest($shown)], $changed], $props['rows']['items']);
        $this->assertSame(2, $props['rows']['total']);
    }

    public function test_the_digest_is_the_one_a_browser_takes(): void
    {
        $text = '{"id":"a","text":"Één / twee \"drie\" … '.str_repeat('x', 60).'"}';

        $this->assertSame('3acd1be6be2df8f0', LeaveOutShownItems::digestOf($text));
    }

    public function test_the_lists_in_an_item_that_changed_are_looked_into(): void
    {
        $tool = self::row('php', 'PHP');

        $group = [
            'label' => 'Languages',
            'tools' => [$tool, self::row('ruby', 'Ruby')],
        ];

        $props = $this->answer(['groups' => [$group]], 'groups', [$tool]);

        $this->assertSame([LeaveOutShownItems::LEFT_OUT => self::digest($tool)], $props['groups'][0]['tools'][0]);
        $this->assertSame('ruby', $props['groups'][0]['tools'][1]['id']);
    }

    public function test_only_the_values_that_were_asked_for_are_shortened(): void
    {
        $row = self::row('a', 'One');

        $given = [
            'rows' => [$row],
            'windows' => ['one' => ['rows' => [$row]]],
            'others' => [$row],
        ];

        $props = $this->answer($given, 'windows.one.rows,missing', [$row]);

        $this->assertSame([$row], $props['rows']);
        $this->assertSame([$row], $props['others']);
        $this->assertSame([[LeaveOutShownItems::LEFT_OUT => self::digest($row)]], $props['windows']['one']['rows']);
    }

    public function test_an_item_smaller_than_its_digest_comes_whole(): void
    {
        $small = ['id' => 'a'];

        $this->assertSame([$small], $this->answer(['rows' => [$small]], 'rows', [$small])['rows']);
    }

    public function test_a_digest_of_something_else_leaves_nothing_out(): void
    {
        $row = self::row('a', 'One');
        $older = self::row('a', 'Another name');

        $props = $this->answer(['rows' => [$row]], 'rows', [$older, self::row('gone', 'No longer there')]);

        $this->assertSame([$row], $props['rows']);
        $this->assertSame([$row], $this->answerTo(['rows' => [$row]], 'rows', 'a,,0,ffffffffffffffff')['rows']);
    }

    public function test_a_list_that_is_joined_with_the_one_shown_comes_whole(): void
    {
        $row = self::row('a', 'One');

        $given = [
            'rows' => ['items' => [$row]],
            'others' => [$row],
        ];

        $props = $this->answerTo($given, 'rows,others', self::digest($row), ['mergeProps' => ['rows.items']]);

        $this->assertSame([$row], $props['rows']['items']);
        $this->assertSame([[LeaveOutShownItems::LEFT_OUT => self::digest($row)]], $props['others']);
    }

    /**
     * Asks a real list for another choice while the browser shows all its notes, and puts back what was left out: the
     * same as without digests.
     */
    public function test_a_search_a_filter_and_another_page_give_the_list_as_the_server_has_it(): void
    {
        $this->actor();

        $shop = $this->project();

        $this->fillWithNotes($shop->id, 55);

        $this->note($this->project('Stock')->id, 'A staging database');

        $page = $this->get('/notes', [Header::INERTIA => 'true'])->json();
        $items = $page['props']['results']['items'];
        $digests = implode(',', array_map(self::digest(...), $items));
        $held = array_combine(array_map(self::digest(...), $items), $items);

        $this->withHeader(LeaveOutShownItems::SHOWN_ITEMS_HEADER, $digests);

        $again = $this->reload($page, 'results', '/notes')->json('props.results.items');

        $this->assertSame(array_keys($held), array_column($again, LeaveOutShownItems::LEFT_OUT));

        foreach (['/notes', '/notes?search=Note+1', "/notes?project={$shop->id}", '/notes?page=2'] as $address) {
            $whole = $this->reload($page, 'results', $address)->json('props.results');

            $this->withHeader(LeaveOutShownItems::SHOWN_ITEMS_HEADER, $digests);

            $short = $this->reload($page, 'results', $address)->json('props.results');

            $restored = array_map(
                static fn (array $item): array => $held[$item[LeaveOutShownItems::LEFT_OUT] ?? ''] ?? $item,
                $short['items'],
            );

            $this->assertNotSame([], $whole['items'], $address);

            $this->assertSame($whole, [
                ...$short,
                'items' => $restored,
            ], $address);
        }
    }

    public function test_an_answer_is_left_as_it_is_without_digests(): void
    {
        $row = self::row('a', 'One');

        $this->assertSame([$row], $this->answer(['rows' => [$row]], 'rows', [])['rows']);
    }

    /**
     * Puts so many notes in the project, which is more than one page shows.
     */
    #[WritesRecords('more notes than a command makes in the time of a test')]
    private function fillWithNotes(string $projectId, int $count): void
    {
        $note = $this->note($projectId, 'Note 1');

        DB::table('notes')->insert(array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $note->actorId,
            'project_id' => $projectId,
            'number' => $number + 1000,
            'title' => "Note {$number}",
            'text' => '203.0.113.7',
        ], range(2, $count)));
    }

    /**
     * What a browser that shows these items gets of the page.
     *
     * @param  array<string, mixed>  $props
     * @param  string  $asked
     * @param  list<array<string, mixed>>  $shown
     * @return array<string, mixed>
     */
    private function answer(array $props, string $asked, array $shown): array
    {
        return $this->answerTo($props, $asked, implode(',', array_map(self::digest(...), $shown)));
    }

    /**
     * What a browser that sends these digests gets of the page.
     *
     * @param  array<string, mixed>  $props
     * @param  string  $asked
     * @param  string  $digests
     * @param  array<string, mixed>  $beside  what Inertia says of the props
     * @return array<string, mixed>
     */
    private function answerTo(array $props, string $asked, string $digests, array $beside = []): array
    {
        $request = Request::create('/rows');

        $request->headers->set(Header::PARTIAL_ONLY, $asked);
        $request->headers->set(LeaveOutShownItems::SHOWN_ITEMS_HEADER, $digests);

        $page = [
            'component' => 'Rows',
            'props' => $props,
            ...$beside,
        ];

        $answer = new JsonResponse($page, headers: [Header::INERTIA => 'true']);
        $response = new LeaveOutShownItems()->handle($request, static fn (): JsonResponse => $answer);

        return json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR)['props'];
    }

    /**
     * The digest a browser takes of the item.
     *
     * @param  array<string, mixed>  $item
     * @return string
     */
    private static function digest(array $item): string
    {
        $text = json_encode($item, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return LeaveOutShownItems::digestOf($text);
    }

    /**
     * An item of a list.
     *
     * @param  string  $id
     * @param  string  $name
     * @return array<string, string>
     */
    private static function row(string $id, string $name): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'text' => str_repeat('x', 60),
        ];
    }
}

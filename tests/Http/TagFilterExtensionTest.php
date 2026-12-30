<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Tags\Http\TagFilterExtension;
use Domain\Tags\Tests\Support\CountsQueries;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Tags\SeedsTagExamples;

#[TestSubject(TagFilterExtension::class)]
final class TagFilterExtensionTest extends EngineTestCase
{
    use CountsQueries;
    use SeedsTagExamples;

    public function test_the_list_and_picker_show_more_tags_than_one_query_can_return(): void
    {
        $this->actor();
        $this->manyTags($this->task(), QueryLimit::RECORD_LIMIT + 1);
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.groups', fn (Collection $groups): bool => count($this->choicesOf($groups)) === 502)
            ->reloadOnly('tagChoices', fn (AssertableInertia $reload) => $reload->has('tagChoices', 501)));
    }

    public function test_the_tags_to_choose_from_are_read_when_the_list_opens(): void
    {
        $this->actor();

        $tag = $this->tag('stock', $this->task());

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('tagChoices')
            ->reloadOnly('tagChoices', fn (AssertableInertia $reload) => $reload
                ->where('tagChoices.0.id', $tag->id)
                ->where('tagChoices.0.count', 1)));
    }

    public function test_each_list_offers_the_tags_of_its_records_and_is_limited_to_one(): void
    {
        $this->actor();

        $note = $this->note();
        $document = $this->document();
        $task = $this->task();

        $this->task('Something else');

        $stock = $this->tag('stock', $note, $document, $task);
        $prices = $this->tag('prices', $task);

        foreach ([
            'tasks' => $task,
            'notes' => $note,
            'documents' => $document,
        ] as $list => $record) {
            $this->get("/{$list}?tag={$stock->id}")->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filters.groups', fn (Collection $groups): bool => $this->isOn($groups, 'stock'))
                ->where('results.items', fn ($items): bool => $items->pluck('key')->all() === [
                    Str::after($record, ':'),
                ]));
        }

        $this->get("/tasks?tag={$stock->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.groups', fn (Collection $groups): bool => $this->choicesOf($groups)[0]['count'] === 2));

        $this->get("/notes?tag={$prices->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }

    public function test_a_list_of_tasks_reads_as_often_with_many_tags_as_with_one(): void
    {
        $this->actor();
        $this->tag('stock', $this->task());

        $this->get('/tasks');

        $before = $this->queryCountOf(fn () => $this->get('/tasks')->assertOk());

        foreach (range(1, 5) as $number) {
            $this->tag("subject {$number}", $this->task("Task {$number}"));
        }

        $this->assertSame($before, $this->queryCountOf(fn () => $this->get('/tasks')->assertOk()));
    }

    /**
     * Whether the tag is chosen among the filters, with the one record that has it.
     *
     * @param  Collection<int, array{title: string, choices: list<array<string, mixed>>}>  $groups
     * @param  string  $name
     * @return bool
     */
    private function isOn(Collection $groups, string $name): bool
    {
        $choice = array_find($this->choicesOf($groups), static fn (array $choice): bool => $choice['label'] === $name);

        return $choice['count'] === 1 && $choice['isCurrent'];
    }

    /**
     * The choices of the filter by tag, the one that leaves nothing out first.
     *
     * @param  Collection<int, array{title: string, choices: list<array<string, mixed>>}>  $groups
     * @return list<array<string, mixed>>
     */
    private function choicesOf(Collection $groups): array
    {
        return $groups->firstWhere('title', __('tags.filter.title'))['choices'];
    }
}

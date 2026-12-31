<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Closure;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageMemory::class)]
final class PageMemoryTest extends EngineTestCase
{
    /**
     * What was read, in its order: a name, or the ids that were read together.
     *
     * @var list<string>
     */
    private array $reads = [];

    public function test_a_value_is_read_once_for_a_page_and_each_time_apart_from_one(): void
    {
        $page = $this->app->make(PageMemory::class);

        $page->during(function () use ($page): void {
            $this->assertSame('agent', $page->remember('agent', $this->reading('agent')));
            $this->assertSame('agent', $page->remember('agent', $this->reading('agent')));
            $this->assertSame('account', $page->remember('account', $this->reading('account')));
        });

        $this->assertSame(['agent', 'account'], $this->reads);

        $page->remember('agent', $this->reading('agent'));
        $page->remember('agent', $this->reading('agent'));

        $this->assertCount(4, $this->reads);
    }

    public function test_only_the_ids_no_part_of_the_page_read_before_are_read_and_together(): void
    {
        $page = $this->app->make(PageMemory::class);

        $page->during(function () use ($page): void {
            $first = $page->rememberEach('names', ['a', 'b', 'gone'], $this->namesOf(...));
            $second = $page->rememberEach('names', ['b', 'gone', 'c'], $this->namesOf(...));

            $this->assertSame(['a' => 'Name a', 'b' => 'Name b'], $first);
            $this->assertEquals(['b' => 'Name b', 'c' => 'Name c'], $second);
            $this->assertSame([], $page->rememberEach('names', [], $this->namesOf(...)));
        });

        $this->assertSame(['a b gone', 'c'], $this->reads);
    }

    public function test_a_change_in_the_database_has_everything_read_again(): void
    {
        $this->actor();

        $page = $this->app->make(PageMemory::class);

        $page->during(function () use ($page): void {
            $page->remember('agent', $this->reading('agent'));
            $page->rememberEach('names', ['a'], $this->namesOf(...));

            $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

            $page->remember('agent', $this->reading('agent'));
            $page->rememberEach('names', ['a'], $this->namesOf(...));
        });

        $this->assertSame(['agent', 'a', 'agent', 'a'], $this->reads);
    }

    public function test_shared_work_uses_what_the_work_around_it_read(): void
    {
        $page = $this->app->make(PageMemory::class);

        $page->during(function () use ($page): void {
            $page->remember('agent', $this->reading('agent'));
            $page->shared(fn (): string => $page->remember('agent', $this->reading('agent')));
            $page->remember('agent', $this->reading('agent'));
        });

        $this->assertSame(['agent'], $this->reads);
    }

    /**
     * Reads a value, and notes that it was read.
     *
     * @param  string  $name
     * @return Closure(): string
     */
    private function reading(string $name): Closure
    {
        return function () use ($name): string {
            $this->reads[] = $name;

            return $name;
        };
    }

    /**
     * Reads a name for each id but the one that is gone, and notes which were read.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private function namesOf(array $ids): array
    {
        $this->reads[] = implode(' ', $ids);

        $found = array_diff($ids, ['gone']);

        return array_combine($found, array_map(static fn (string $id): string => "Name {$id}", $found));
    }
}

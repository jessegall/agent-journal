<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StatementSpacing;

use Generator;

final class Workshop
{
    public function create(object $actor, object $data): object
    {
        $task = new Task();

        $task->setFromData($data);

        $task->actor_id = $actor->getKey();
        $task->number = 1;

        $task->save();

        $task->raise(new TaskCreated($task->id));

        return $task;
    }

    public function updateWith(object $data): void
    {
        $this->setFromData($data);
        $this->save();
        $this->raise(new TaskUpdated($this->id));
    }

    public function register(): void
    {
        $this->app->singleton(First::class);
        $this->app->singleton(Second::class);

        $this->app->scoped(Third::class);
    }

    public function compare(array $items): int
    {
        $count = count($items);
        $names = array_column($items, 'name');

        $this->assertSame(2, $count);
        $this->assertContains('a', $names);

        foreach ($items as $item) {
            $count += $item->count;

            $item->close();
        }

        $total = array_sum([
            $count,
            1,
        ]);

        return $total;
    }

    public function steps(): Generator
    {
        $first = 1;

        yield $first;
        yield 2;

        $this->close();
    }
}

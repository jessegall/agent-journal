<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Domain\TestExtension\Support\SharedTask;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedTask::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
final class SharedTaskTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_a_new_title_goes_to_every_part_and_one_part_can_be_taken_off(): void
    {
        $finance = $this->task();
        $shop = $this->task();
        $shared = $this->app->make(SharedTask::class);

        $shared->rename([$finance->id, $shop->id], 'Agree the price');
        $shared->cancel($shop->id, 'The shop is closed.');

        $tasks = $this->domain(TasksApi::class);
        $left = $tasks->findOrFailById($finance->id);
        $gone = $tasks->findOrFailById($shop->id);

        $this->assertSame(['Agree the price', TaskStatus::Open], [$left->title, $left->status]);
        $this->assertSame(['Agree the price', TaskStatus::Cancelled], [$gone->title, $gone->status]);
    }

    public function test_a_part_that_is_met_is_completed(): void
    {
        $finance = $this->task();

        $this->app->make(SharedTask::class)->complete($finance->id, 'The price is agreed.');

        $done = $this->domain(TasksApi::class)->findOrFailById($finance->id);

        $this->assertSame(TaskStatus::Completed, $done->status);
    }
}

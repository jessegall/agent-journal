<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Events\Tasks;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Boundary\Events\Tasks\Events\TaskClaimed;
use Tests\Fixtures\Boundary\Events\Tasks\Events\TaskClosed;

final class TasksDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that raises TaskClosed.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->events(TaskClosed::class, TaskClaimed::class)
            ->build();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\PageTests;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final readonly class NativeReload
{
    public function partialReload(TestCase $test): void
    {
        $test->get('/chats/1')->assertInertia(fn (Assert $page) => $page
            ->missing('history')
            ->reloadOnly('history', fn (Assert $reload) => $reload->has('history')));
    }
}

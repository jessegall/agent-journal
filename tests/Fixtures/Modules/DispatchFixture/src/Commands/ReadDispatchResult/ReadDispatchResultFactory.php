<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult;

final readonly class ReadDispatchResultFactory
{
    public function __invoke(): ReadDispatchResultHandler
    {
        return new ReadDispatchResultHandler();
    }
}

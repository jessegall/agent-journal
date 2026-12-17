<?php

declare(strict_types=1);

namespace Tests\Fixtures\CheckedRecordsValidator;

use App\Engine\Bus\CommandHandler;

final readonly class LockHandler extends CommandHandler
{
    /**
     * @param  list<Lock>  $named
     */
    public function handle(array $named, LockData $data): void
    {
        $others = Lock::query()->get()->all();

        Lock::create($others, $data);

        Lock::createFor($named, $data);
    }
}

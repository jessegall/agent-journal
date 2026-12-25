<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\LockTimeoutException;
use Illuminate\Filesystem\LockableFile;

/**
 * Lets only so many requests of this app wait for Redis at a time, so it goes on answering the others. Each holds the
 * lock of a file, which ends with its process too.
 */
final readonly class WaitingRequestLimit
{
    public function __construct(
        #[Config('journal.updates.waiting_folder')]
        private string $folder,
        #[Config('journal.updates.waiting_limit')]
        private int $limit,
    ) {}

    /**
     * The lock of a request that may wait, which it closes once it is done; none while as many wait as may.
     *
     * @return Option<LockableFile>
     */
    public function take(): Option
    {
        for ($number = 1; $number <= $this->limit; $number++) {
            $file = new LockableFile("{$this->folder}/{$number}", 'c');

            try {
                return new Some($file->getExclusiveLock());
            } catch (LockTimeoutException) {
                $file->close();
            }
        }

        return new None();
    }
}

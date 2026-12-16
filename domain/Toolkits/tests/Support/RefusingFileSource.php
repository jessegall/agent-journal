<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use Override;
use Throwable;

/**
 * Stops every download with the same fault.
 */
final readonly class RefusingFileSource implements LockedFileSource
{
    public function __construct(private Throwable $fault) {}

    #[Override]
    public function fetch(LockedFile $file, string $path): void
    {
        throw $this->fault;
    }
}

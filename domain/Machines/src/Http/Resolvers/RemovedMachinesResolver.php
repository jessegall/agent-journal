<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Support\RemovedUncleanReader;
use Override;

/**
 * The machines removed while off, which keep their program.
 *
 * @implements PageResolver<list<string>>
 */
final readonly class RemovedMachinesResolver implements PageResolver
{
    public function __construct(
        private RemovedUncleanReader $removed,
    ) {}

    /**
     * A line for each of the last days.
     */
    #[Override]
    public function resolve(): array
    {
        return $this->removed->read();
    }
}

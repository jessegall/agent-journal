<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryCaller;
use App\Engine\Domains\QueryPlans\Contracts\SendingFile;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;

/**
 * Reads the file that sent the query from the call stack.
 */
final readonly class SendingFileReader implements SendingFile
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function current(): Option
    {
        return QueryCaller::place()->map(static fn (string $place): string => Str::beforeLast($place, ':'));
    }
}

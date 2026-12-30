<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryCaller;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;

/**
 * Names the file of the journal's own code that sent the query that runs now, read from the call stack.
 */
final readonly class SendingFile implements Contracts\SendingFile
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

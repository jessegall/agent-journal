<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Data\Contracts\StagedData;
use Closure;
use Illuminate\Support\Arr;
use Override;

/**
 * Stages the data of a command before its records are read, and removes afterwards what it did not take.
 */
final readonly class StageDataMiddleware implements Contracts\CommandMiddleware
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $staged = self::stagedIn($call->command);

        foreach ($staged as $data) {
            $data->stage();
        }

        try {
            return $next($call);
        } finally {
            foreach ($staged as $data) {
                $data->dropStaged();
            }
        }
    }

    /**
     * The data in the command that is staged before its records are read.
     *
     * @param  Command  $command
     * @return list<StagedData>
     */
    private static function stagedIn(Command $command): array
    {
        $found = [];

        foreach (get_object_vars($command) as $value) {
            foreach (Arr::wrap($value) as $item) {
                if ($item instanceof StagedData) {
                    $found[] = $item;
                }
            }
        }

        return $found;
    }
}

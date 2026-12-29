<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Data\CommandData;
use App\Engine\Data\Validation\DataValidator;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Override;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;

/**
 * Checks every Data in the command by its own rules, wherever it was made, before the command's records are read.
 */
#[Scoped]
final readonly class ValidateDataMiddleware implements Contracts\CommandMiddleware
{
    public function __construct(private DataValidator $validator) {}

    /**
     * Passes the command on when each Data in it is right; one that is a CommandData was checked where it was made.
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        foreach (self::dataIn($call->command) as $data) {
            $this->validator->validate($data);
        }

        return $next($call);
    }

    /**
     * Each Data the command holds, alone or in a list.
     *
     * @param  Command  $command
     * @return list<Data|Dto>
     */
    private static function dataIn(Command $command): array
    {
        $found = [];

        foreach (get_object_vars($command) as $value) {
            foreach (Arr::wrap($value) as $item) {
                $isData = $item instanceof Data || $item instanceof Dto;

                if ($isData && ! $item instanceof CommandData) {
                    $found[] = $item;
                }
            }
        }

        return $found;
    }
}

<?php

declare(strict_types=1);

namespace App\Asks\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

final class SupervisorRouteRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * @param  list<string>  $path
     */
    public static function cycle(string $route, array $path): self
    {
        return new self("The {$route} supervisor route has a cycle: ".implode(' → ', $path).'.');
    }

    /**
     * @param  list<string>  $path
     */
    public static function tooDeep(string $route, array $path): self
    {
        return new self("The {$route} supervisor route exceeds 32 levels: ".implode(' → ', $path).'.');
    }

    public static function stale(int $expected, int $current): self
    {
        return new self("The supervisor route is at version {$current}; the change expected {$expected}.");
    }

    public static function actorUnavailable(): self
    {
        return new self('The actor has no supervisor route to change.');
    }

    public static function historyEdited(): self
    {
        return new self('A recorded supervisor change is immutable.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}

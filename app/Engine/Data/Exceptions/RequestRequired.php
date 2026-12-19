<?php

declare(strict_types=1);

namespace App\Engine\Data\Exceptions;

use App\Engine\Data\CommandData;
use InvalidArgumentException;

/**
 * Thrown when a command's values are made with from() out of something else than a request.
 */
final class RequestRequired extends InvalidArgumentException
{
    /**
     * The values of the class are made with its own new(...).
     *
     * @param  class-string<CommandData>  $data
     * @return self
     */
    public static function toMake(string $data): self
    {
        return new self("Make {$data} with new(...).");
    }
}

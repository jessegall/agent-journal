<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Exceptions\RequestRequired;
use Illuminate\Http\Request;
use Laravel\Mcp;
use Override;

/**
 * What a command is sent with, checked where it comes in: made from a web or a tool request, or with its own new(...).
 */
abstract class CommandData extends JournalData
{
    /**
     * The Data made from a request, checked by its rules; refused for anything else, which new(...) takes.
     */
    #[Override]
    final public static function from(mixed ...$payloads): static
    {
        $request = $payloads[0] ?? null;

        return match (true) {
            count($payloads) === 1 && $request instanceof Request => parent::from($request),
            count($payloads) === 1 && $request instanceof Mcp\Request => static::fromTool($request),
            default => throw RequestRequired::toMake(static::class),
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Data;

use Laravel\Mcp\Request;

/**
 * Lets ::from() build the value class from an MCP tool request: Laravel Data finds fromTool() by the request's type
 * and builds the class from the tool's arguments, checked by the class's own rules.
 */
trait ConstructsFromTools
{
    /**
     * The value class built from the tool's arguments, checked by its rules.
     */
    public static function fromTool(Request $request): static
    {
        return static::validateAndCreate($request->all());
    }
}

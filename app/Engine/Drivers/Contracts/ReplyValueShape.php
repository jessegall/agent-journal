<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use Illuminate\JsonSchema\Types\Type;

/**
 * What one value of a disposable agent's reply has to be.
 */
interface ReplyValueShape
{
    /**
     * The JSON schema of the value.
     */
    public function schema(): Type;

    /**
     * Whether the value is what the schema asks for.
     */
    public function accepts(mixed $value): bool;
}

<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Drivers\Contracts\ReplyValueShape;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Override;

/**
 * A yes or no.
 */
final readonly class SwitchShape implements ReplyValueShape
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(): Type
    {
        return JsonSchema::boolean();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(mixed $value): bool
    {
        return is_bool($value);
    }
}

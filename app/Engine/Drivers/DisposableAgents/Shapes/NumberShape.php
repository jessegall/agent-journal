<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Drivers\Contracts\ReplyValueShape;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Override;

/**
 * A whole number.
 */
final readonly class NumberShape implements ReplyValueShape
{
    public function __construct(private Range $size) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(): Type
    {
        return $this->size->applyTo(JsonSchema::integer());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(mixed $value): bool
    {
        return is_int($value) && $this->size->holds($value);
    }
}

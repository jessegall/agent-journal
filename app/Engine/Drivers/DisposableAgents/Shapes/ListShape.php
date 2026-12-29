<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Drivers\Contracts\ReplyValueShape;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Override;

/**
 * A list of values of one shape.
 */
final readonly class ListShape implements ReplyValueShape
{
    public function __construct(private ReplyValueShape $item, private Range $count) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(): Type
    {
        $items = $this->item->schema();

        return $this->count->applyTo(JsonSchema::array()->items($items));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return false;
        }

        return $this->count->holds(count($value)) && array_all($value, $this->item->accepts(...));
    }
}

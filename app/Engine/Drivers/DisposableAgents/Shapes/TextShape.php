<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Drivers\Contracts\ReplyValueShape;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Override;

/**
 * A text, with words unless it may be empty.
 */
final readonly class TextShape implements ReplyValueShape
{
    private function __construct(private Range $length, private bool $mayBeEmpty) {}

    /**
     * A text that has words.
     */
    public static function withWords(Range $length): self
    {
        return new self($length->from(1), false);
    }

    /**
     * A text that may be empty.
     */
    public static function mayBeEmpty(Range $length): self
    {
        return new self($length, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(): Type
    {
        $schema = $this->length->applyTo(JsonSchema::string());

        if (! $this->mayBeEmpty) {
            $schema->pattern('\S');
        }

        return $schema;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $hasWords = Str::of($value)->trim()->isNotEmpty();

        return ($this->mayBeEmpty || $hasWords) && $this->length->holds(mb_strlen($value));
    }
}

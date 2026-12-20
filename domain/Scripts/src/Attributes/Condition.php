<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The words a condition of a script is written with, such as STARTS and WITH; the first is the one others may share.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Condition
{
    /**
     * @var non-empty-list<string>
     */
    public array $words;

    /**
     * The words as a script writes them, such as STARTS WITH.
     */
    public string $phrase;

    public function __construct(string $first, string ...$others)
    {
        $this->words = [$first, ...array_values($others)];
        $this->phrase = implode(' ', $this->words);
    }

    /**
     * The words of the condition.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}

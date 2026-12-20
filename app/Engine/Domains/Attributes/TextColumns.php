<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The columns of a model that hold its text: the title, the body and what else belongs to it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TextColumns
{
    /**
     * @var list<string>
     */
    private array $others;

    public function __construct(public string $title, public string $body, string ...$others)
    {
        $this->others = array_values($others);
    }

    /**
     * The columns of the text's class.
     *
     * @param  WrittenText|class-string<WrittenText>  $text
     * @return self
     */
    public static function of(WrittenText|string $text): self
    {
        return Reflector::of($text)->attribute(self::class);
    }

    /**
     * Every column of the text, the title first.
     *
     * @return non-empty-list<string>
     */
    public function all(): array
    {
        return [$this->title, $this->body, ...$this->others];
    }
}

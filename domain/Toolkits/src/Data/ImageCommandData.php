<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A command a toolkit gives in an image: whether the image left it out as its tool did not pass its check, and whether
 * another toolkit on the image gives a different program under that name.
 */
#[TypeScript]
final class ImageCommandData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly bool $isLeftOut,
        public readonly bool $isClashing,
    ) {}

    /**
     * The command, with the names the image left out and those that clash.
     *
     * @param  string  $name
     * @param  list<string>  $leftOut
     * @param  list<string>  $clashing
     * @return self
     */
    public static function fromName(string $name, array $leftOut = [], array $clashing = []): self
    {
        return new self($name, in_array($name, $leftOut, true), in_array($name, $clashing, true));
    }
}

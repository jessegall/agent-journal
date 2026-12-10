<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Unparsed;

/**
 * The commands of a shell pipeline to read, with where its ! stood when it is negated.
 *
 * @deprecated
 */
final readonly class UnparsedPipedCommandList
{
    public function __construct(public UnparsedNode $toParse, public int|null $negationStart = null) {}

    public function withFirst(int $command): PipedCommandList
    {
        return new PipedCommandList($this, [$command]);
    }
}

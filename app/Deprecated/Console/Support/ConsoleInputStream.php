<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Support;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;

/**
 * @deprecated
 */
final readonly class ConsoleInputStream
{
    private StreamableInputInterface|null $input;

    public function __construct(InputInterface $input)
    {
        $this->input = $input instanceof StreamableInputInterface ? $input : null;
    }

    /** @return resource */
    public function stream()
    {
        return $this->input?->getStream() ?? STDIN;
    }
}

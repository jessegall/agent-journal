<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the event groups classes name in their #[ReloadSignal].
 */
#[Scoped]
#[Bind(Records\ReloadSignalReader::class)]
interface ReloadSignalReader
{
    /**
     * The event groups the classes name, each once; none for a class without the attribute.
     *
     * @param  class-string  ...$classes
     * @return list<class-string>
     */
    public function signalsOf(string ...$classes): array;
}

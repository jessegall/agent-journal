<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

/**
 * Reads the event groups classes name in their #[ReloadSignal].
 */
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

<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Reflection\Contracts\ReflectorFactory;

/**
 * Reads the event groups classes name in their #[ReloadSignal].
 */
final readonly class ReloadSignalReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The event groups the classes name, each once; none for a class without the attribute.
     *
     * @param  class-string  ...$classes
     * @return list<class-string>
     */
    public function signalsOf(string ...$classes): array
    {
        $groups = [];

        foreach ($classes as $class) {
            foreach ($this->reflectors->make($class)->findAttribute(ReloadSignal::class) as $signal) {
                array_push($groups, ...$signal->groups);
            }
        }

        return array_values(array_unique($groups));
    }
}

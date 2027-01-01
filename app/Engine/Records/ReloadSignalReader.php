<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads the event groups classes name in their #[ReloadSignal].
 */
#[Scoped]
final readonly class ReloadSignalReader implements Contracts\ReloadSignalReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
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

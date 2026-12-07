<?php

declare(strict_types=1);

namespace App\Domains;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use Illuminate\Container\Attributes\Singleton;

/** Commands and events that their owners expose for use in scripts. */
#[Singleton]
final class ScriptClassRegistry
{
    /** @var array<class-string, true> */
    private array $classes = [];

    /** @param class-string<Command<mixed>|Event> ...$classes */
    public function register(string ...$classes): void
    {
        foreach ($classes as $class) {
            $this->classes[$class] = true;
        }
    }

    public function has(string $class): bool
    {
        return isset($this->classes[$class]);
    }
}

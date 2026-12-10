<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Bus\Contracts\Command;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Events\MessageRead;
use App\Deprecated\Processes\Events\ProcessOutputNumbered;
use App\Deprecated\Projects\Events\ProjectFolderPrepared;
use App\Deprecated\States\Contracts\Events\Event;
use Illuminate\Container\Attributes\Singleton;

/** Commands and events that their owners expose for use in scripts. 
 * @deprecated
 */
#[Singleton]
final class ScriptClassRegistry
{
    /** @var array<class-string, true> */
    private array $classes = [];

    private bool $isEnabled = false;

    public function exposeCoreClasses(): void
    {
        $this->isEnabled = true;

        $this->register(
            SendMessageCommand::class,
            MessageRead::class,
            ProcessOutputNumbered::class,
            ProjectFolderPrepared::class,
        );
    }

    /** @param class-string<Command<mixed>|Event> ...$classes */
    public function register(string ...$classes): void
    {
        foreach ($classes as $class) {
            $this->classes[$class] = true;
        }
    }

    public function has(string $class): bool
    {
        return $this->isEnabled && isset($this->classes[$class]);
    }
}

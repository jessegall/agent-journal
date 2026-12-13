<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Bus\Command;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * A trigger with the group its domain gives it, such as Journal.Inboxes.Events.
 */
final readonly class RegisteredTrigger implements RegisteredName
{
    public function __construct(private string $group, public ScriptTrigger $trigger) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function group(): string
    {
        return $this->group;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->trigger::key();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
    }

    /**
     * Whether it stands for a hook, which a script reads as hook, rather than an event, read as event.
     */
    public function isHook(): bool
    {
        return self::isHookSource($this->trigger->source());
    }

    /**
     * The name its values have in a script: hook or event.
     */
    public function valuesName(): string
    {
        if ($this->isHook()) {
            return 'hook';
        }

        return 'event';
    }

    /**
     * Whether a source is a hook: a type of hook, or a command before it runs.
     */
    public static function isHookSource(string|HookType $source): bool
    {
        return $source instanceof HookType || Reflector::isStrictSubtype($source, Command::class);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;

/**
 * A trigger with its group, such as Journal.Inboxes.Events.
 */
final readonly class RegisteredTrigger extends GroupedName
{
    /**
     * @param  ScriptTrigger  $trigger
     * @param  class-string<BusMessage>|HookType  $source  the event, command or hook it waits for
     * @param  list<string>  $recipients  the keys of the types of actor it happens for
     */
    public function __construct(
        public ScriptTrigger $trigger,
        public string|HookType $source,
        public array $recipients,
    ) {
        parent::__construct(WordOf::of($trigger));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function section(): string
    {
        if ($this->isHook()) {
            return 'Hooks';
        }

        return 'Events';
    }

    /**
     * Whether it stands for a hook, which a script reads as hook, rather than an event, read as event.
     */
    public function isHook(): bool
    {
        return self::isHookSource($this->source);
    }

    /**
     * Whether it happens for actors of the type, such as Agent.
     */
    public function happensFor(string $actorType): bool
    {
        return in_array($actorType, $this->recipients, true);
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

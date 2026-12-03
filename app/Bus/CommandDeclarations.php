<?php

declare(strict_types=1);

namespace App\Bus;

/**
 * What the registry's checks have read so far of every owner's declarations: the owners in order, each command with
 * its handler and the checked middleware. Each pipe of the registry's pipeline adds its part.
 */
final readonly class CommandDeclarations
{
    /**
     * @param  list<CommandOwner>  $owners  Core first, then the domains in bootstrap/domains.php order
     * @param  list<DeclaredCommand>  $commands
     * @param  list<RegisteredMiddleware>  $middleware
     */
    public function __construct(
        public array $owners,
        public array $commands = [],
        public array $middleware = [],
    ) {}

    /**
     * @param  list<DeclaredCommand>  $commands
     */
    public function withCommands(array $commands): self
    {
        return clone ($this, ['commands' => $commands]);
    }

    /**
     * @param  list<RegisteredMiddleware>  $middleware
     */
    public function withMiddleware(array $middleware): self
    {
        return clone ($this, ['middleware' => $middleware]);
    }

    /**
     * Each command's owner by its class name.
     *
     * @return array<string, CommandOwner>
     */
    public function commandOwners(): array
    {
        $owners = [];

        foreach ($this->commands as $declared) {
            $owners[$declared->command] = $declared->owner;
        }

        return $owners;
    }

    /**
     * The grammar an owner's commands are checked against: a property type may name the owner's own classes and the
     * classes exported by Core and by the owners it requires.
     */
    public function grammarFor(CommandOwner $owner): CommandGrammar
    {
        return new CommandGrammar(fn (string $class) => $this->mayName($owner, $class));
    }

    /**
     * Whether the owner's commands may name the class: one of the owner's own, or one another owner exports to it.
     */
    private function mayName(CommandOwner $owner, string $class): bool
    {
        return $owner->owns($class) || $this->isExportedTo($owner, $class);
    }

    /**
     * Whether any other owner exports the class to the owner.
     */
    private function isExportedTo(CommandOwner $owner, string $class): bool
    {
        return array_any($this->owners, fn (CommandOwner $other) => $this->exportsTo($other, $owner, $class));
    }

    /**
     * Whether the other owner exports the class and the owner requires it; Core is required by every owner.
     */
    private function exportsTo(CommandOwner $other, CommandOwner $owner, string $class): bool
    {
        return $other->exportsClass($class) && $owner->requiresOwner($other->name);
    }
}

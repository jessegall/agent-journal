<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

/**
 * A class or a component of one version, with what it lets other code use.
 */
final readonly class Declaration
{
    /**
     * @param  string  $name  the full name of a class, or the import of a component
     * @param  string  $type  class, interface, trait, enum, component or module
     * @param  list<string>  $supertypes  what it extends, implements and uses
     * @param  array<string, Member>  $members  by name
     * @param  string  $owner  the domain or package that declares it
     * @param  bool  $isFinal
     * @param  list<string>  $reloadSignals
     */
    public function __construct(
        public string $name,
        public string $type,
        public array $supertypes,
        public array $members,
        public string $owner,
        public bool $isFinal = false,
        public array $reloadSignals = [],
    ) {}

    /**
     * The name without its namespace or folder.
     */
    public function shortName(): string
    {
        $slashed = str_replace('\\', '/', $this->name);

        return basename($slashed);
    }
}

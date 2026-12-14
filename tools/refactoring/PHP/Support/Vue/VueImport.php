<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * One import statement of a Vue file: the names it gives, where they come from and where the statement stands.
 */
final readonly class VueImport
{
    /**
     * @param  string|null  $default  the name of the file's own export, none when only named ones are imported
     * @param  list<string>  $named
     * @param  string  $specifier
     * @param  bool  $isType
     * @param  int  $start
     * @param  int  $end
     */
    public function __construct(
        public string|null $default,
        public array $named,
        public string $specifier,
        public bool $isType,
        public int $start,
        public int $end,
    ) {}

    /**
     * Whether the statement gives the name.
     */
    public function gives(string $name): bool
    {
        return $this->default === $name || in_array($name, $this->named, true);
    }

    /**
     * The statement that imports only that name, from the place given.
     */
    public function statementOf(string $name, string $specifier): string
    {
        $written = $this->default === $name ? $name : "{ {$name} }";

        return "import {$written} from \"{$specifier}\";";
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Which domains use each name of the core in the end: a name one class of the core reads counts for every domain that
 * uses that class. What nothing names, such as a route's controller or a page, counts for the core itself.
 */
final class DomainReach
{
    /**
     * The owner of what the framework reaches on its own.
     */
    public const string CORE = 'core';

    /**
     * The owners found so far, by name.
     *
     * @var array<string, array<string, true>>
     */
    private array $owners = [];

    /**
     * @param  list<array{owner: string, declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}>  $files
     */
    public function __construct(private readonly array $files) {}

    /**
     * The owners of each name that the core declares, by name.
     *
     * @return array<string, list<string>>
     */
    public function ownersByName(): array
    {
        $this->owners = [];

        $named = array_fill_keys(array_merge(...array_column($this->files, 'reads')), true);

        do {
            $before = $this->owners;

            foreach ($this->files as $file) {
                $this->addReads($file, $named);
            }
        } while ($before !== $this->owners);

        return array_map(array_keys(...), $this->owners);
    }

    /**
     * Gives every name the file reads the owners of the file.
     *
     * @param  array{owner: string, declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}  $file
     * @param  array<string, true>  $named
     */
    private function addReads(array $file, array $named): void
    {
        $owners = $file['owner'] === self::CORE ? $this->ownersOfCoreFile(array_column($file['declares'], 'name'), $named) : [
            $file['owner'] => true,
        ];

        foreach ($file['reads'] as $name) {
            $this->owners[$name] = ($this->owners[$name] ?? []) + $owners;
        }
    }

    /**
     * The owners of a file of the core: those of everything it declares, or the core when nothing names any of it.
     *
     * @param  list<string>  $declared
     * @param  array<string, true>  $named
     * @return array<string, true>
     */
    private function ownersOfCoreFile(array $declared, array $named): array
    {
        $isNamed = array_any($declared, static fn (string $name): bool => isset($named[$name]));

        if (! $isNamed) {
            return [self::CORE => true];
        }

        $owners = [];

        foreach ($declared as $name) {
            $owners += $this->owners[$name] ?? [];
        }

        return $owners;
    }
}

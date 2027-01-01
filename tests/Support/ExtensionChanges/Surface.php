<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Tests\Architecture\Support\DomainClass;
use Tests\Architecture\Support\OfferedSurface;

/**
 * Everything one version of the journal declares, and which part of it an extension can use.
 */
final readonly class Surface
{
    /**
     * Folders of the base that hold what others fill in, mark or listen to.
     */
    private const array BASE_FOLDERS = ['Contracts', 'Attributes', 'Events'];

    /**
     * @param  array<string, Declaration>  $declarations  by name
     * @param  array<string, array<string, true>>  $users  the domains and packages that use each name, by the name
     * @param  list<Declaration>  $implementations  classes in example packages
     * @param  list<string>  $extensionContracts  contracts read from extensions
     */
    public function __construct(
        public array $declarations,
        private array $users,
        private array $implementations = [],
        public array $extensionContracts = [],
    ) {}

    /**
     * The declarations an extension can use, each with the members it can use.
     *
     * @param  Surface  $other  the other version, as what either version uses counts
     * @return array<string, Declaration>
     */
    public function offered(self $other): array
    {
        $offered = [];

        foreach ($this->declarations as $name => $declaration) {
            if ($this->isOffered($declaration, $other)) {
                $offered[$name] = $this->limited($declaration);
            }
        }

        return $offered;
    }

    /**
     * Whether code of another domain or package extends, implements or uses it.
     */
    public function isFilledElsewhere(Declaration $declaration): bool
    {
        if ($declaration->type === 'component') {
            return true;
        }

        return array_any(
            [...$this->declarations, ...$this->implementations],
            fn (Declaration $other): bool => $other->owner !== $declaration->owner
                && in_array($declaration->name, $this->supertypesOf($other), true),
        );
    }

    /**
     * Every class the declaration extends, implements or uses, however far up.
     *
     * @return list<string>
     */
    public function supertypesOf(Declaration $declaration): array
    {
        $found = [];
        $next = $declaration->supertypes;

        while ($next !== []) {
            $name = array_pop($next);

            if (! isset($found[$name])) {
                $found[$name] = true;
                $next = [...$next, ...($this->declarations[$name]->supertypes ?? [])];
            }
        }

        return array_keys($found);
    }

    private function isOffered(Declaration $declaration, self $other): bool
    {
        if ($declaration->type === 'component' || $declaration->type === 'module') {
            return str_contains($declaration->name, '/exports/') || $this->isUsed($declaration, $other);
        }

        return DomainClass::of($declaration->name)->map(
            static function (DomainClass $domain) use ($declaration): bool {
                if (OfferedSurface::isOffered($domain->rest)) {
                    return true;
                }

                if (! OfferedSurface::isAddressed($domain->rest)) {
                    return false;
                }

                return ! str_starts_with($domain->rest, 'Commands\\') || str_ends_with($declaration->shortName(), 'Command');
            },
        )->getOrElse(
            array_intersect(explode('\\', $declaration->name), self::BASE_FOLDERS) !== []
                || $this->isUsed($declaration, $other),
        );
    }

    /**
     * Whether a domain or a package other than its owner names it, in either version.
     */
    private function isUsed(Declaration $declaration, self $other): bool
    {
        $users = ($this->users[$declaration->name] ?? []) + ($other->users[$declaration->name] ?? []);

        return array_diff_key($users, [$declaration->owner => true, 'app' => true, 'tests' => true]) !== [];
    }

    /**
     * The declaration with only the members another domain can use.
     */
    private function limited(Declaration $declaration): Declaration
    {
        $rest = DomainClass::of($declaration->name)->map(static fn (DomainClass $domain): string => $domain->rest)->getOrElse('');
        $members = array_filter(
            $this->effectiveMembers($declaration),
            fn (Member $member): bool => ! ($member->isProtected && $declaration->isFinal)
                && $this->canUse($declaration, $rest, $member),
        );

        return new Declaration(
            $declaration->name,
            $declaration->type,
            $declaration->supertypes,
            $members,
            $declaration->owner,
            $declaration->isFinal,
        );
    }

    private function canUse(Declaration $declaration, string $rest, Member $member): bool
    {
        if ($rest === '') {
            return true;
        }

        $name = $declaration->shortName();
        $isRoot = ! str_contains($rest, '\\');
        $isNamedOnly = str_starts_with($rest, 'Models\\') || str_starts_with($rest, 'Exceptions\\')
            || str_starts_with($rest, OfferedSurface::MENU) || str_starts_with($rest, 'Mcp\\')
            || str_starts_with($rest, 'Data\\Builders\\') || ($isRoot && str_ends_with($name, 'Domain'))
            || ($isRoot && str_ends_with($name, 'Policy'))
            || ($isRoot && str_ends_with($name, 'Api'));

        if ($isNamedOnly) {
            return false;
        }

        if (str_starts_with($rest, 'Http\\Requests\\')) {
            return $member->isProtected || in_array($member->name, OfferedSurface::ADDRESS_READS, true);
        }

        $isMade = str_starts_with($rest, 'Resources\\') || $isRoot;

        return ! ($isMade && $member->name === '__construct');
    }

    /**
     * Its own members and those it gets from what it extends, implements and uses.
     *
     * @return array<string, Member>
     */
    private function effectiveMembers(Declaration $declaration): array
    {
        $members = $declaration->members;

        foreach ($declaration->supertypes as $name) {
            $supertype = $this->declarations[$name] ?? null;

            foreach ($supertype === null ? [] : $this->effectiveMembers($supertype) as $key => $inherited) {
                $own = $members[$key] ?? $inherited;
                $isOverride = str_contains($own->full, '(') && ! $own->isDocumented && $inherited->isDocumented;
                $members[$key] = $isOverride ? $inherited : $own;
            }
        }

        return $members;
    }
}

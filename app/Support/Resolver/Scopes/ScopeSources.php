<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;

/**
 * Checks where scopes take their values from, before anything reads: each entry value path names properties its entry
 * declares, and each resolver source reads a model its scope can take a value from, with its own scopes checked the
 * same way.
 */
final class ScopeSources
{
    /**
     * @param  list<Scope>  $scopes
     * @param  array<string, class-string>  $entries  the classes of the entry's values by name, such as command or event
     * @return list<string> the entry value paths checked, in the order the scopes name them
     *
     * @throws EntryValueRefused at the first path word or source that does not fit
     */
    public static function check(array $scopes, array $entries): array
    {
        $paths = [];

        foreach ($scopes as $scope) {
            if ($scope instanceof SourcedScope) {
                array_push($paths, ...self::checkSource($scope, $entries));
            }
        }

        return $paths;
    }

    /**
     * @param  array<string, class-string>  $entries
     * @return list<string>
     */
    private static function checkSource(SourcedScope $scope, array $entries): array
    {
        $source = $scope->source;

        if ($source instanceof EntryValue) {
            self::assertPathDeclared($source->path, $entries);

            return [$source->path];
        }

        if (! $source instanceof ModelResolver || ! $scope->acceptsSourceOf($source::modelClass())) {
            throw EntryValueRefused::sourceOfOtherSubject($scope::class, $source::class);
        }

        $sourceScopes = ScopeCatalogue::checked($source::class, $source->scopes);

        return self::check($sourceScopes, $entries);
    }

    /**
     * @param  array<string, class-string>  $entries
     */
    private static function assertPathDeclared(string $path, array $entries): void
    {
        $words = explode('.', $path);
        $entry = array_shift($words);

        if (! array_key_exists($entry, $entries)) {
            throw EntryValueRefused::unknownWord($path, $entry);
        }

        $holder = $entries[$entry];

        foreach ($words as $word) {
            $holder = self::declaredTypeOf($holder, $word, $path);
        }
    }

    /**
     * The type name of the public property the word names on the holder, the holder of the next word.
     */
    private static function declaredTypeOf(string $holder, string $word, string $path): string
    {
        $reflector = Reflector::find($holder);
        $declares = $reflector->isDefined() && $reflector->get()->hasProperty($word);

        if (! $declares || ! $reflector->get()->property($word)->isPublic()) {
            throw EntryValueRefused::unknownWord($path, $word);
        }

        $type = $reflector->get()->property($word)->type();

        return $type->map(self::nameOf(...))->getOrElse('mixed');
    }

    private static function nameOf(DeclaredType $type): string
    {
        return $type->isNamed() ? $type->name() : 'mixed';
    }
}

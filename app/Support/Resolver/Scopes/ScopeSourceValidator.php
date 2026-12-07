<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\ScopeValidator;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\ValidatesScopes;

/**
 * Validates where each scope takes its value from: an entry value path names properties its entry declares, and a
 * resolver source reads a model its scope can take a value from, with its own scopes validated the same way.
 */
final readonly class ScopeSourceValidator implements ScopeValidator
{
    use ValidatesScopes;

    /**
     * @param  array<string, class-string>  $entries  the classes of the entry's values by name, such as command or event
     */
    public function __construct(private array $entries) {}

    /**
     * @throws EntryValueRefused at the first path word or source that does not fit
     */
    protected function validateScope(Scope $scope): void
    {
        if (! $this->isSourcedScope($scope)) {
            return;
        }

        $source = $scope->source;

        if ($this->isBind($source)) {
            self::assertPathDeclared($source, $this->entries);

            return;
        }

        if ($this->hasIncompatibleSource($source, $scope)) {
            throw EntryValueRefused::sourceOfOtherTarget($scope::class, $source::class);
        }

        $sourceScopes = new ScopeTargetValidator($source::class)->validate($source->scopes);
        $this->validate($sourceScopes);
    }

    /**
     * @param  array<string, class-string>  $entries
     */
    private static function assertPathDeclared(Bind $bind, array $entries): void
    {
        $path = $bind->path;
        $words = explode('.', $path);
        $entry = self::entryOf($bind, $entries);

        if (! self::hasSourceEntry($entry, $entries)) {
            throw EntryValueRefused::unknownWord($path, $entry);
        }

        $holder = $entries[$entry];

        foreach ($words as $word) {
            $holder = self::declaredTypeOf($holder, $word, $path);
        }
    }

    /**
     * The type name of the public property or getter the word names on the holder, the holder of the next word.
     */
    private static function declaredTypeOf(string $holder, string $word, string $path): string
    {
        $reflector = Reflector::find($holder)->getOrThrow(EntryValueRefused::unknownWord($path, $word));

        if (ResolverContext::hasGetter($reflector, $word)) {
            return $reflector->method($word)->returnType()->map(self::nameOf(...))->getOrElse('mixed');
        }

        if (! self::hasPublicProperty($reflector, $word)) {
            throw EntryValueRefused::unknownWord($path, $word);
        }

        return $reflector->property($word)->type()->map(self::nameOf(...))->getOrElse('mixed');
    }

    /** @param Reflector<object> $reflector */
    private static function hasPublicProperty(Reflector $reflector, string $word): bool
    {
        return $reflector->hasProperty($word) && $reflector->property($word)->isPublic();
    }

    private static function nameOf(DeclaredType $type): string
    {
        if ($type->isNamed()) {
            return $type->name();
        }

        return 'mixed';
    }

    /**
     * The entry the bound value is read from: the one it names, else the subject among the entries.
     *
     * @param  array<string, class-string>  $entries
     */
    private static function entryOf(Bind $bind, array $entries): string
    {
        if (self::hasEntry($bind)) {
            return $bind->entry;
        }

        return ResolverContext::subjectAmong(array_keys($entries));
    }

    /** @phpstan-assert-if-true SourcedScope $scope */
    private function isSourcedScope(Scope $scope): bool
    {
        return $scope instanceof SourcedScope;
    }

    /** @phpstan-assert-if-true Bind $source */
    private function isBind(mixed $source): bool
    {
        return $source instanceof Bind;
    }

    private static function hasEntry(Bind $bind): bool
    {
        return $bind->entry !== '';
    }

    /** @param  array<array-key, mixed>  $entries */
    private static function hasSourceEntry(string $entry, array $entries): bool
    {
        return array_key_exists($entry, $entries);
    }

    /** @phpstan-assert-if-false =\App\Support\Resolver\ModelResolver<*, *> $source */
    private function hasIncompatibleSource(
        \App\Support\Resolver\Contracts\ScopeSource $source,
        \App\Support\Resolver\Contracts\SourcedScope $scope,
    ): bool
    {
        return ! $source instanceof ModelResolver || ! $scope->acceptsSourceOf($source::modelClass());
    }
}

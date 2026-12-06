<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\ScopeValidator;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\ValidatesScopes;
use Illuminate\Database\Eloquent\Model;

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
        if (! $scope instanceof SourcedScope) {
            return;
        }

        $source = $scope->source;

        if ($source instanceof EntryValue) {
            self::assertPathDeclared($source->path, $this->entries);

            return;
        }

        if (! $source instanceof ModelResolver || ! $scope->acceptsSourceOf($source::modelClass())) {
            throw EntryValueRefused::sourceOfOtherTarget($scope::class, $source::class);
        }

        $sourceScopes = new ScopeTargetValidator($source::class)->validate($source->scopes);
        $this->validate($sourceScopes);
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
     * The type name of the public property or getter the word names on the holder, the holder of the next word.
     */
    private static function declaredTypeOf(string $holder, string $word, string $path): string
    {
        $reflector = Reflector::find($holder)->getOrThrow(EntryValueRefused::unknownWord($path, $word));

        if (Reflector::extendsType($holder, Model::class)) {
            return self::columnTypeOf($reflector, $word, $path);
        }

        if (ResolverContext::hasGetter($reflector, $word)) {
            return $reflector->method($word)->returnType()->map(self::nameOf(...))->getOrElse('mixed');
        }

        if (! $reflector->hasProperty($word) || ! $reflector->property($word)->isPublic()) {
            throw EntryValueRefused::unknownWord($path, $word);
        }

        return $reflector->property($word)->type()->map(self::nameOf(...))->getOrElse('mixed');
    }

    /**
     * The type of a model's column, which the model documents as a property; a word it does not document is refused.
     *
     * @param  Reflector<object>  $model
     */
    private static function columnTypeOf(Reflector $model, string $word, string $path): string
    {
        $documented = '/@property(?:-read)?\s+\S+\s+\$'.preg_quote($word, '/').'\b/';

        if (preg_match($documented, $model->documentationComment()->getOrElse('')) !== 1) {
            throw EntryValueRefused::unknownWord($path, $word);
        }

        return 'mixed';
    }

    private static function nameOf(DeclaredType $type): string
    {
        return $type->isNamed() ? $type->name() : 'mixed';
    }
}

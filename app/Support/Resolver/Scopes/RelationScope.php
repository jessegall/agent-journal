<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use ReflectionProperty;

/**
 * Keeps the records that belong to the record its source names, through the model's predicate for that record, such
 * as ofSession for a sessionId.
 */
final readonly class RelationScope implements SourcedScope
{
    use RestrictsBySourceValue;

    private const string ID_SUFFIX = 'Id';

    public function __construct(private string $predicate, public ScopeSource $source) {}

    /**
     * One scope for each id the entry's class carries that the model has a predicate for: sessionId with ofSession.
     *
     * @param  class-string  $class
     * @param  class-string<Model>  $model
     * @return list<self>
     */
    public static function ofEntry(string $entry, string $class, string $model): array
    {
        $scopes = [];

        foreach (new ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $predicate = self::predicateOf($property->getName());

            if ($predicate !== '' && ScopeTargetValidator::declaresScope($model, $predicate)) {
                $scopes[] = new self($predicate, new EntryValue("{$entry}.{$property->getName()}"));
            }
        }

        return $scopes;
    }

    public function predicate(): string
    {
        return $this->predicate;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }

    /**
     * The predicate an id property names, ofSession for sessionId; empty for a property that is no id.
     */
    private static function predicateOf(string $property): string
    {
        if (! str_ends_with($property, self::ID_SUFFIX) || $property === self::ID_SUFFIX) {
            return '';
        }

        $subject = substr($property, 0, -strlen(self::ID_SUFFIX));

        return 'of'.ucfirst($subject);
    }
}

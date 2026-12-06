<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorIdentity;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Support\Resolver\Authentication;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ResolverContext;
use Illuminate\Database\Eloquent\Model;

/**
 * The value a scope's source gives in the running entry, in the form the scope applies: a value of the entry read by its
 * path, or the one record a resolver source reads.
 */
final class SourceValues
{
    /**
     * @throws EntryValueRefused when the source gives no project, a Global key or a project record
     */
    public static function projectOwnerOf(ScopeSource $source, ResolverContext $context): ProjectOwner
    {
        $value = self::valueOf($source, $context);

        return match (true) {
            $value instanceof ProjectOwner => $value,
            $value instanceof Project => ProjectOwner::ofProject($value->id),
            is_string($value) => ProjectOwner::fromKey($value),
            default => throw EntryValueRefused::unusableValue('a project', get_debug_type($value)),
        };
    }

    /**
     * @throws EntryValueRefused when the source gives no actor
     */
    public static function actorOf(ScopeSource $source, ResolverContext $context): ActorReference
    {
        $value = self::valueOf($source, $context);

        return match (true) {
            $value instanceof ActorReference => $value,
            $value instanceof Authentication => $value->actor,
            $value instanceof ActorIdentity => ActorReference::of($value),
            default => throw EntryValueRefused::unusableValue('an actor', get_debug_type($value)),
        };
    }

    /**
     * @throws EntryValueRefused when the source gives neither an id nor a record
     */
    public static function recordIdOf(ScopeSource $source, ResolverContext $context): string
    {
        $value = self::valueOf($source, $context);

        return match (true) {
            is_string($value) => $value,
            $value instanceof Model => (string) $value->getKey(),
            default => throw EntryValueRefused::unusableValue('a record id', get_debug_type($value)),
        };
    }

    /**
     * @throws EntryValueRefused when the source gives no whole number
     */
    public static function numberOf(ScopeSource $source, ResolverContext $context): int
    {
        $value = self::valueOf($source, $context);

        if (! is_int($value)) {
            throw EntryValueRefused::unusableValue('a number', get_debug_type($value));
        }

        return $value;
    }

    private static function valueOf(ScopeSource $source, ResolverContext $context): mixed
    {
        if ($source instanceof ModelResolver) {
            return $source->recordIn($context);
        }

        if ($source instanceof EntryValue) {
            return $context->value($source);
        }

        throw EntryValueRefused::unusableValue('a value', $source::class);
    }
}

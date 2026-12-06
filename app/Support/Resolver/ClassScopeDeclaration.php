<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\ReflectedParameter;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Resolver\Scopes\RelationScope;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The scopes a class declares for the resolvers it is built with: each model's scopes on the class, replaced for one
 * parameter by the scopes that parameter declares, and the lock a parameter is marked with.
 */
final readonly class ClassScopeDeclaration
{
    private const array SINGLE_RECORD_DELEGATES = [ModelResolver::ONE, ModelResolver::OPTION];

    /**
     * @param  list<Scoped>  $declarations  the class's own, each naming its model
     */
    public function __construct(private array $declarations) {}

    /**
     * What the reader of the parameter carries: its scopes, checked against the target, and its lock.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     */
    public function optionsFor(ReflectedParameter $parameter, string $target, ResolverContext $context): ModelResolverConfiguration
    {
        $locked = $parameter->attributes(Locked::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ModelResolverConfiguration::unlocked());
        $declared = $this->scopesFor($parameter, $target, $context->classOf('command'));
        $scopes = new ScopeTargetValidator($target)->validate($declared);

        return $options->withScopes($scopes, $context);
    }

    /**
     * The parameter's own scopes when it declares them, else every scope the class declares for the target's model;
     * with neither, a parameter that resolves as one record or an option reads the record the command targets, or
     * the records that belong to the one record the command names.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @param  Option<class-string>  $command  the class of the running command, none outside one
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesFor(ReflectedParameter $parameter, string $target, Option $command): array
    {
        $parameterScopes = $parameter->attributes(Scoped::class)->first();

        if ($parameterScopes->isDefined()) {
            return $parameterScopes->get()->scopes();
        }

        $scopes = [];

        foreach ($this->declarations as $declaration) {
            if ($declaration->model()->getOrElse('') === $target::modelClass()) {
                array_push($scopes, ...$declaration->scopes());
            }
        }

        return $scopes === [] && self::resolvesAsSingleRecord($parameter) ? [self::targetScopeOf($target, $command)] : $scopes;
    }

    /**
     * Whether the parameter resolves as a single record, one or an option, which with no scope of its own reads the
     * command's target.
     */
    private static function resolvesAsSingleRecord(ReflectedParameter $parameter): bool
    {
        $resolved = $parameter->attributes(ResolvesAs::class)->first();

        return $resolved->isDefined() && in_array($resolved->get()->delegate, self::SINGLE_RECORD_DELEGATES, true);
    }

    /**
     * The scope of the record the command targets: the id the command carries for the target's model, such as taskId
     * for a task. A command that carries none gives the records that belong to the one record it does name.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @param  Option<class-string>  $command
     */
    private static function targetScopeOf(string $target, Option $command): Scope
    {
        $model = $target::modelClass();
        $property = lcfirst(class_basename($model)).'Id';
        $targetId = new IdScope(new EntryValue("command.{$property}"));

        if ($command->isEmpty() || property_exists($command->get(), $property)) {
            return $targetId;
        }

        $relations = RelationScope::ofEntry('command', $command->get(), $model);

        return count($relations) === 1 ? $relations[0] : $targetId;
    }

    private static function lockedAs(Locked $locked): ModelResolverConfiguration
    {
        return ModelResolverConfiguration::lockedAs($locked->mode);
    }
}

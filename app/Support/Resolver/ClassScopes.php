<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\ScopeCatalogue;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a class declares for the resolvers it is built with, in the running entry: each model's scopes on the
 * class, replaced for one parameter by that parameter's own, and the lock a parameter is marked with.
 */
final readonly class ClassScopes
{
    /**
     * @param  list<Scoped>  $declarations  the class's own, each naming its model
     */
    public function __construct(private array $declarations, private ResolverContext $context) {}

    /**
     * What the reader of the parameter carries: its scopes, checked against the subject, and its lock.
     *
     * @param  class-string<SubjectResolver<Model>>  $subject
     */
    public function optionsFor(ReflectedParameter $parameter, string $subject): ResolverOptions
    {
        $locked = $parameter->attributes(Locked::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ResolverOptions::unlocked());
        $scopes = ScopeCatalogue::checked($subject, $this->scopesFor($parameter, $subject));

        return $options->withScopes($scopes, $this->context);
    }

    /**
     * The parameter's own scopes when it declares them, else every scope the class declares for the subject's model.
     *
     * @param  class-string<SubjectResolver<Model>>  $subject
     * @return list<Scope | class-string<Scope>>
     */
    private function scopesFor(ReflectedParameter $parameter, string $subject): array
    {
        $parameterScopes = $parameter->attributes(Scoped::class)->first();

        if ($parameterScopes->isDefined()) {
            return $parameterScopes->get()->scopes();
        }

        $scopes = [];

        foreach ($this->declarations as $declaration) {
            if ($declaration->model()->getOrElse('') === $subject::modelClass()) {
                array_push($scopes, ...$declaration->scopes());
            }
        }

        return $scopes;
    }

    private static function lockedAs(Locked $locked): ResolverOptions
    {
        return ResolverOptions::lockedAs($locked->mode);
    }
}

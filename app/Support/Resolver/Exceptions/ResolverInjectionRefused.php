<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use LogicException;

/**
 * A constructor parameter marked #[Resolver] cannot be given a resolver: its type, its inputs or its subject's methods
 * do not fit.
 */
final class ResolverInjectionRefused extends LogicException
{
    public static function notBound(): self
    {
        return new self('A #[Resolver] attribute resolves only for the parameter it marks.');
    }

    public static function notSubjectAndShape(string $parameter): self
    {
        return new self("Parameter \${$parameter} must be typed as a resolver, or as a record subject and a result shape.");
    }

    public static function conflictingInputs(string $parameter): self
    {
        return new self("Parameter \${$parameter} names more than one of current, route and scope.");
    }

    public static function shapeNotOffered(string $subject, string $shape): self
    {
        return new self(class_basename($subject).' cannot be read as a '.class_basename($shape).'.');
    }

    public static function routeValueMissing(string $key): self
    {
        return new self("The route has no record id under {{$key}}.");
    }

    public static function chainEndsWithoutResolver(): self
    {
        return new self('A chain of resolver factories ends with a resolver class.');
    }

    public static function noParameterTakes(string $class, string $valueType): self
    {
        return new self(class_basename($class)." has no constructor parameter that takes a {$valueType}.");
    }
}

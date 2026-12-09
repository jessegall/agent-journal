<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Bus\Contracts\Command;
use App\Support\ProjectCode;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the record a command's policy decides on when its handler reads none: the model's own resolver reads it by
 * the command's id of that model, such as inboxId for an inbox.
 */
final class PolicyRecordReader
{
    /**
     * Whether a command of the class names a record of the model that its model's resolver can read.
     *
     * @param  class-string  $command
     * @param  class-string<Model>  $model
     */
    public static function canRead(string $command, string $model): bool
    {
        $namesRecord = Reflector::of($command)->hasProperty(self::idNameOf($model));

        return $namesRecord && self::resolverOf($model)->isDefined();
    }

    /**
     * The record of the model the command names, read by the model's resolver.
     *
     * @param  Command<mixed>  $command
     * @param  class-string<Model>  $model
     */
    public static function recordOf(Command $command, string $model): Model
    {
        $resolver = self::resolverOf($model)->get();
        $id = (string) $command->{self::idNameOf($model)};

        return $resolver::one($id)->resolve();
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function idNameOf(string $model): string
    {
        return lcfirst(class_basename($model)).'Id';
    }

    /**
     * The one resolver of the model, from the core and domain resolver folders.
     *
     * @param  class-string<Model>  $model
     * @return Option<class-string<ModelResolver<mixed, Model>>>
     */
    private static function resolverOf(string $model): Option
    {
        $core = ProjectCode::in(app_path('Resolvers/*'), ModelResolver::class);
        $domains = ProjectCode::in(base_path('domain/*/src/Resolvers'), ModelResolver::class);

        /**
         * @var list<class-string<ModelResolver<mixed, Model>>> $resolvers every model resolver reads with these types
         */
        $resolvers = [...$core, ...$domains];

        foreach ($resolvers as $resolver) {
            if (self::reads($resolver, $model)) {
                return Some::create($resolver);
            }
        }

        return None::create();
    }

    /**
     * @param  class-string<ModelResolver<mixed, Model>>  $resolver
     * @param  class-string<Model>  $model
     */
    private static function reads(string $resolver, string $model): bool
    {
        return ! Reflector::of($resolver)->isAbstract() && $resolver::modelClass() === $model;
    }
}

<?php

declare(strict_types=1);

namespace App\Bus\Resolver;

use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Models\Support\JournalBuilder;
use App\Support\ProjectCode;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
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
    public static function canRead(string $command, string $model, Authorize $authorize): bool
    {
        $namesRecord = Reflector::of($command)->hasProperty(self::idNameOf($model, $authorize));

        return $namesRecord && self::resolverOf($model)->isDefined();
    }

    /**
     * The record of the model the command names, read by the model's resolver.
     *
     * @param  Command<mixed>  $command
     * @param  class-string<Model>  $model
     */
    public static function recordOf(Command $command, string $model, Authorize $authorize): Model
    {
        $resolver = self::resolverOf($model)->get();
        $id = (string) $command->{self::idNameOf($model, $authorize)};
        $through = $authorize->through;

        if ($through !== null) {
            return $resolver::oneInScope(static fn (JournalBuilder $query) => $query->{$through}($id))->resolve();
        }

        $reader = $resolver::one(strtolower($id));

        foreach ($authorize->across as $narrowing) {
            $reader = $reader->{$narrowing}();
        }

        return $reader->resolve();
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function idNameOf(string $model, Authorize $authorize): string
    {
        return $authorize->record ?? lcfirst(class_basename($model)).'Id';
    }

    /**
     * The one resolver of the model, from the resolver folder of the model's owner: its domain, or core.
     *
     * @param  class-string<Model>  $model
     * @return Option<class-string<ModelResolver<mixed, Model>>>
     */
    private static function resolverOf(string $model): Option
    {
        $folder = self::resolverFolderOf($model);

        /**
         * @var list<class-string<ModelResolver<mixed, Model>>> $resolvers every model resolver reads with these types
         */
        $resolvers = ProjectCode::in($folder, ModelResolver::class);

        foreach ($resolvers as $resolver) {
            if (self::reads($resolver, $model)) {
                return Some::create($resolver);
            }
        }

        return None::create();
    }

    /**
     * The resolver folder of the model's owner, so a read never reaches a domain the model does not belong to.
     *
     * @param  class-string<Model>  $model
     */
    private static function resolverFolderOf(string $model): string
    {
        $isDomainModel = preg_match('/^Domain\\\\([^\\\\]+)\\\\/', $model, $match) === 1;

        if ($isDomainModel) {
            return base_path("domain/{$match[1]}/src/Resolvers");
        }

        return app_path('Resolvers/*');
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

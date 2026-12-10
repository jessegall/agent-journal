<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether a static call ModelQueryOwnershipScan found starts a model query where none may start: outside a resolver,
 * its makers, the query builder and the models. ModelQueryOwnershipTest and ServicesTouchNoRecordsTest judge by it.
 */
final class QueryStartValidator
{
    private const array STARTERS = ['query', 'locked', 'newQuery', 'newModelQuery', 'all', 'with', 'on'];

    private const array BASE_FILES = [JournalBuilder::class, BuildsJournalQueries::class];

    /**
     * @param  array{kind: string, line: int, receiver: string, operation: string, location: string}  $finding
     */
    public static function signatureOf(array $finding): string|null
    {
        if (! Reflector::extendsType($finding['receiver'], Model::class)) {
            return null;
        }

        $short = Reflector::of($finding['receiver'])->shortName();

        if ($finding['kind'] === 'declares') {
            return "declares {$finding['location']}";
        }

        if (! self::startsAQuery($finding['receiver'], $finding['operation']) || self::isAdmitted($finding['location'])) {
            return null;
        }

        return "{$finding['location']} starts {$short}::{$finding['operation']}";
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function startsAQuery(string $model, string $operation): bool
    {
        if (in_array($operation, self::STARTERS, true) || str_starts_with($operation, 'find')) {
            return true;
        }

        $declared = Reflector::of($model);

        return ! $declared->hasMethod($operation) || ! $declared->method($operation)->isStatic();
    }

    /**
     * A resolver may start a query, and so may its generated makers, the builder and the trait that make every model's
     * query, and a list page's query(), which names every record the page may list for the base to search and page.
     */
    private static function isAdmitted(string $location): bool
    {
        $class = explode('::', $location)[0];

        return in_array($class, self::BASE_FILES, true)
            || Reflector::extendsType($class, Resolver::class)
            || self::isResolverMakers($class)
            || self::isModelCode($class)
            || self::isListPageQuery($location);
    }

    /**
     * Whether the place is the query() of a list page.
     */
    private static function isListPageQuery(string $location): bool
    {
        [$class, $method] = explode('::', $location) + [1 => ''];

        if ($method !== 'query') {
            return false;
        }

        return Reflector::extendsType($class, ListPageLayout::class);
    }

    /**
     * Whether the class is a model or a trait of the models, which may query their own tables and others'.
     */
    private static function isModelCode(string $class): bool
    {
        return Reflector::extendsType($class, Model::class) || str_contains($class, '\\Models\\');
    }

    /**
     * Whether the class is a trait only a target resolver may use.
     */
    private static function isResolverMakers(string $class): bool
    {
        if (! Reflector::exists($class) || ! Reflector::of($class)->isTrait()) {
            return false;
        }

        $comment = Reflector::of($class)->documentationComment()->getOrElse('');

        return str_contains($comment, '@phpstan-require-implements TargetResolver');
    }
}

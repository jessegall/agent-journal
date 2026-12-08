<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of QuestionResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait QuestionResolverIdeSupport
{
    /**
     * @return class-string<Question>
     */
    public static function modelClass(): string
    {
        return Question::class;
    }

    /**
     * The Question of the id; a missing one is refused by name.
     *
     * @return QuestionResolver<Question>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Question of the id, or none.
     *
     * @return QuestionResolver<Option<Question>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Question of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return QuestionResolver<Collection<int, Question>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}

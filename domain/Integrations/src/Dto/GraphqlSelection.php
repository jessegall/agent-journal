<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * One line of a GraphQL request: a field with its arguments and the fields below it, or the fields of records of one type
 * alone. Variables and fragments are filled in.
 */
final class GraphqlSelection extends JournalDto
{
    /**
     * What stands in the place of a name for the fields of one type.
     */
    public const string OF_TYPE = '...';

    /**
     * @param  string  $name  the field, or OF_TYPE for the fields of one type
     * @param  Option<string>  $onType
     * @param  array<string, mixed>  $arguments
     * @param  list<GraphqlSelection>  $selections
     * @param  int  $position  the token that is the name of the field
     * @param  int  $opening  the token that opens the fields below it
     * @param  bool  $isRenamed  whether the request gives the field another name
     * @param  string  $shownAs  the name it has in the response
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $onType,
        #[RawData('the arguments of a query as the agent wrote them')]
        public readonly array $arguments,
        public readonly array $selections,
        public readonly int $position = 0,
        public readonly int $opening = 0,
        public readonly bool $isRenamed = false,
        public readonly string $shownAs = self::OF_TYPE,
    ) {}

    /**
     * Whether it holds the fields of one type, and is no field.
     */
    public function isFragment(): bool
    {
        return $this->name === self::OF_TYPE;
    }

    /**
     * The value given to the argument; null when the field is given none.
     */
    public function argument(string $name): mixed
    {
        return $this->arguments[$name] ?? null;
    }

    /**
     * The arguments given a value, without those of the names.
     *
     * @param  list<string>  $names
     * @return array<string, mixed>
     */
    public function argumentsBeside(array $names): array
    {
        return array_filter(
            array_diff_key($this->arguments, array_flip($names)),
            static fn (mixed $value): bool => $value !== null,
        );
    }
}

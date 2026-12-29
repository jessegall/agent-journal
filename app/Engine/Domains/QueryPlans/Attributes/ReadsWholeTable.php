<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans\Attributes;

use Attribute;

/**
 * Says why the queries of a class may read a whole table: of the tables named, or of any when none is.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ReadsWholeTable
{
    /**
     * @param  string  $reason  why no index is wanted here
     * @param  list<string>  $tables  the tables it holds for; all of them when empty
     */
    public function __construct(
        public string $reason,
        public array $tables = [],
    ) {}

    /**
     * Whether the reason holds for reading the table whole.
     */
    public function holdsFor(string $table): bool
    {
        return $this->tables === [] || in_array($table, $this->tables, true);
    }
}

<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use Attribute;

/**
 * How many queries one call of a tool may send where it needs more than the most of every other, with the reason. The
 * tests hold it, and a number here only goes down.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class MostQueries
{
    /**
     * How often a call may send the same query: more than this reads its records one at a time.
     */
    public const int ALIKE = 4;

    /**
     * @param  int  $queries
     * @param  string  $reason
     * @param  int  $alike  how often it may send the same one
     */
    public function __construct(public int $queries, public string $reason, public int $alike = self::ALIKE) {}
}

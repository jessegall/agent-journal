<?php

declare(strict_types=1);

namespace App\Http\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One more property a list is narrowed by beside its own filter, such as who has a task: a title and its choices, of
 * which one is on at a time.
 */
final readonly class ListFilterGroup
{
    /**
     * @param  string  $name  the value of the address that holds the choice
     * @param  string  $title
     * @param  array<string, string>  $choices  what each choice is called, by its value
     * @param  Closure(Builder<covariant Model>, string): void  $narrow  narrows the list to the choice with the value
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $choices,
        public Closure $narrow,
    ) {}
}

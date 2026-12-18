<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * The methods that return an Option of a text in place of a text that may be blank, and what changes in them and at
 * their calls: their returned values first, then the places that read them.
 */
final readonly class BlankReturnPlan
{
    /**
     * @param  list<TreeMethod>  $methods
     * @param  list<FileReplacement>  $returns  the returned values of the methods, each with the Option it becomes
     * @param  list<FileReplacement>  $reads  the places that read what the methods return
     */
    public function __construct(
        public array $methods,
        public array $returns,
        public array $reads,
    ) {}
}

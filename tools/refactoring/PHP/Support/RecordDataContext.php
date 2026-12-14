<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Stmt\ClassMethod;

/**
 * What the record-data tool knows while it moves one builder: the model, the variable its body reaches it through, the
 * Data class and its base, and the methods and constants that move with it.
 */
final readonly class RecordDataContext
{
    /**
     * @param  string  $model
     * @param  string  $variable
     * @param  string  $data
     * @param  string  $base
     * @param  list<string>  $methods  the moved methods, by name
     * @param  list<string>  $constants  the moved constants, by name
     * @param  array<string, ClassMethod>  $instanceMethods  the moved methods that are not static, copied, by name
     */
    public function __construct(
        public string $model,
        public string $variable,
        public string $data,
        public string $base,
        public array $methods,
        public array $constants,
        public array $instanceMethods,
    ) {}
}

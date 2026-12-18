<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;

/**
 * A value class built from an array of one value whose class can choose a maker: the call, the class built, the key,
 * the value and the class of the value.
 */
final readonly class OneValueBuild
{
    /**
     * @param  StaticCall  $call
     * @param  class-string|string  $builtClass  the value class the call builds
     * @param  string  $key
     * @param  Expr  $value
     * @param  class-string|string  $valueClass  the class of the one value, which names the maker
     */
    public function __construct(
        public StaticCall $call,
        public string $builtClass,
        public string $key,
        public Expr $value,
        public string $valueClass,
    ) {}

    /**
     * The name of the maker the value's class chooses, such as fromFolderMode.
     */
    public function methodName(): string
    {
        $short = substr($this->valueClass, (int) strrpos($this->valueClass, '\\') + 1);

        return 'from'.ltrim($short, '\\');
    }
}

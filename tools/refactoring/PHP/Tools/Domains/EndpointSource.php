<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use PhpParser\Node\Stmt\Class_;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * An endpoint's declaration and its address in the project.
 */
final readonly class EndpointSource
{
    public function __construct(
        public TreeFile $file,
        public Class_ $class,
        public string $path,
        public string $name,
        public string $method = '',
        public string $verb = 'get',
        public bool $card = false,
    ) {}
}

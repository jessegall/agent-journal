<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Names the shell script a test proves, by its path from the project's root, such as resources/terminal/project-tools.sh.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ScriptTest
{
    public function __construct(public string $path) {}
}

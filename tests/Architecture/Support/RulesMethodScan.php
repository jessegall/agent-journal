<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each static rules() method a class declares, as Class|path:line; which of those classes are value classes is asked
 * of the running code afterwards.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RulesMethodScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'rules-methods-1';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $class = $declared->namespacedName?->toString() ?? '';

            foreach ($declared->getMethods() as $method) {
                if (self::isRulesMethod($method)) {
                    $findings[] = "{$class}|{$path}:{$method->getStartLine()}";
                }
            }
        }

        return $findings;
    }

    private static function isRulesMethod(ClassMethod $method): bool
    {
        return $method->isStatic() && $method->name->toLowerString() === 'rules';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}

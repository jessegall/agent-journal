<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each static rules() method a class declares, as Class|path:line; which of those classes are value classes is asked
 * of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class RulesMethodScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'rules-methods-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isRulesMethod(ClassMethod $method): bool
    {
        return $method->isStatic() && $method->name->toLowerString() === 'rules';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}

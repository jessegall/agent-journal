<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each place a file builds an object of a class by name: a new, or a static from, collect or factory call, and
 * whether it stands in an asResource() method.
 *
 * @extends CodeValidator<array{class: string, inAsResource: bool, place: string}>
 */
final readonly class ResourceBuildScan extends CodeValidator
{
    private const array BUILDING_METHODS = ['from', 'collect', 'factory'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'resource-build-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $builds = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);
        $asResourceBuilds = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if ($method->name->toString() === 'asResource') {
                array_push($asResourceBuilds, ...NodeIndex::findOfTypes(
                    $method->stmts ?? [],
                    [Node\Expr\New_::class, Node\Expr\StaticCall::class],
                    self::isBuild(...),
                ));
            }
        }

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\New_::class, Node\Expr\StaticCall::class],
            self::isBuild(...),
        ) as $build) {
            $builds[] = [
                'class' => self::builtClassOf($build),
                'inAsResource' => in_array($build, $asResourceBuilds, true),
                'place' => "{$path}:{$build->getStartLine()}",
            ];
        }

        return $builds;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isBuild(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name;
        }

        return $node instanceof StaticCall
            && $node->class instanceof Name
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::BUILDING_METHODS, true);
    }

    /**
     * @param  Node  $build
     * @return string
     */
    private static function builtClassOf(Node $build): string
    {
        $class = $build instanceof New_ || $build instanceof StaticCall ? $build->class : null;

        if ($class instanceof Name) {
            return $class->toString();
        }

        return '';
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

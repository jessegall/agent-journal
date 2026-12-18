<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each date formatted into text inside the arguments of a new or a from() call, as Class|path:line; which of those
 * classes are value classes is asked of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class FormattedDateArgumentScan extends CodeValidator
{
    /**
     * The formatters.
     */
    private const array FORMATTERS = [
        'toIso8601String',
        'toAtomString',
        'toDateTimeString',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'formatted-date-arguments-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $className = $declared->namespacedName?->toString() ?? '';

            /** @var list<New_|StaticCall> $builds */
            $builds = NodeIndex::find($declared->stmts, self::isBuild(...));

            foreach ($builds as $build) {
                $class = self::classOf($build, $className);
                $formatted = NodeIndex::find($build->getArgs(), self::isFormatting(...));

                foreach ($formatted as $call) {
                    $line = $call->getStartLine();
                    $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

                    $findings[] = "{$class}|{$path}:{$line}";
                }
            }
        }

        return array_values(array_unique($findings));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isBuild(Node $node): bool
    {
        $isFrom = $node instanceof StaticCall && $node->name instanceof Identifier && $node->name->toString() === 'from';

        return ($node instanceof New_ || $isFrom) && $node->class instanceof Name && ! $node->isPartialFunctionApplication();
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isFormatting(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall;

        return $isCall && $node->name instanceof Identifier && in_array($node->name->toString(), self::FORMATTERS, true);
    }

    /**
     * The class built, self and static read as the class the call is written in.
     */
    private static function classOf(New_|StaticCall $build, string $className): string
    {
        $name = $build->class instanceof Name ? $build->class->toString() : '';

        if (in_array($name, ['self', 'static'], true)) {
            return $className;
        }

        return $name;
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

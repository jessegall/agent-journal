<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<string> */
final readonly class HandlerStepSpacing extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-step-spacing-1';
    }

    /** @return list<string> */
    public function collect(ParsedFile $file): array
    {
        return self::formatted($file) === $file->code ? [] : ['the handler steps are not spaced'];
    }

    public static function formatted(ParsedFile $file): string
    {
        $code = $file->code;

        if (! str_contains($code, 'handle')) {
            return $code;
        }

        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);

        foreach (array_reverse($classes) as $class) {
            $method = $class->getMethod('handle');
            $name = $class->namespacedName?->toString() ?? '';

            if ($method === null || $method->stmts === null || ! ParsedFile::matchesType($name, CommandHandler::class)) {
                continue;
            }

            $parameter = $method->params[0]->var ?? null;

            if ($parameter instanceof Variable && is_string($parameter->name)) {
                $statements = array_values($method->stmts);
                $code = self::spaceBlock($code, $statements, $parameter->name);
            }
        }

        return $code;
    }

    /** @param list<Stmt> $statements */
    private static function spaceBlock(string $code, array $statements, string $command): string
    {
        foreach (array_reverse($statements, true) as $index => $statement) {
            $code = self::spaceChildren($code, $statement, $command);

            if (isset($statements[$index - 1])) {
                $code = self::spaceGap($code, $statements[$index - 1], $statement, $command);
            }
        }

        return $code;
    }

    private static function spaceChildren(string $code, Stmt $statement, string $command): string
    {
        if ($statement instanceof Expression
            || $statement instanceof Stmt\Function_
            || $statement instanceof Stmt\ClassLike) {
            return $code;
        }

        foreach (array_reverse($statement->getSubNodeNames()) as $name) {
            $child = $statement->$name;

            if ($child instanceof Stmt) {
                $code = self::spaceChildren($code, $child, $command);

                continue;
            }

            if (! is_array($child)) {
                continue;
            }

            $statements = array_values(array_filter($child, static fn (mixed $node) => $node instanceof Stmt));
            $code = self::spaceBlock($code, $statements, $command);
        }

        return $code;
    }

    private static function spaceGap(string $code, Stmt $previous, Stmt $next, string $command): string
    {
        $before = HandlerStepType::of($previous, $command);
        $after = HandlerStepType::of($next, $command);

        if ($before === HandlerStepType::Boundary || $after === HandlerStepType::Boundary) {
            return $code;
        }

        $start = $previous->getEndFilePos() + 1;
        $end = $next->getStartFilePos();

        foreach ($next->getComments() as $comment) {
            if ($comment->getStartLine() > $previous->getEndLine()) {
                $end = $comment->getStartFilePos();

                break;
            }

            $start = $comment->getEndFilePos() + 1;
        }

        $gap = substr($code, $start, $end - $start);

        if (trim($gap) !== '') {
            return $code;
        }

        $lineBreak = str_contains($code, "\r\n") ? "\r\n" : "\n";
        $indent = self::indentAt($code, $end);
        $breaks = $before === $after ? 1 : 2;
        $spacing = str_repeat($lineBreak, $breaks).$indent;

        return substr_replace($code, $spacing, $start, $end - $start);
    }

    private static function indentAt(string $code, int $offset): string
    {
        $prefix = substr($code, 0, $offset);
        $lineStart = strrpos($prefix, "\n");
        $line = $lineStart === false ? $prefix : substr($prefix, $lineStart + 1);

        return substr($line, 0, strspn($line, " \t"));
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('the formatter groups steps and preserves control statement spacing', ['tests/Deprecated/Fixtures/HandlerSteps'], ['the handler steps are not spaced']), new FixtureCase('every handler groups its steps', ['tests/Deprecated/Fixtures/HandlerSteps'], ['the handler steps are not spaced'])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/HandlerSteps';

            public function test_the_formatter_groups_steps_and_preserves_control_statement_spacing(): void
            {
                $folder = base_path(self::FIXTURES);
                $findings = ArchitectureTester::findingsInFolders(HandlerStepSpacing::class, [$folder]);
                $files = array_map(basename(...), array_keys(array_filter($findings)));

                $this->assertSame(['UnformattedHandler.php'], $files);

                $unformatted = ParsedFile::fromPath($folder.'/UnformattedHandler.php');
                $formatted = ParsedFile::fromPath($folder.'/FormattedHandler.php');
                $expected = str_replace('FormattedHandler', 'UnformattedHandler', $formatted->code);

                $this->assertSame($expected, HandlerStepSpacing::formatted($unformatted));
                $this->assertSame($formatted->code, HandlerStepSpacing::formatted($formatted));
            }

            public function test_every_handler_groups_its_steps(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];
                $findings = ArchitectureTester::findingsInFolders(HandlerStepSpacing::class, $folders);
                $root = base_path().'/';
                $files = array_map(static fn (string $path) => substr($path, strlen($root)), array_keys(array_filter($findings)));

                $this->assertNoResults($files, 'Run composer lint to group handler steps.');
            }
        };
    }
}

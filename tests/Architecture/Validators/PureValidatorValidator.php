<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A validator works only from the parsed file it is handed, and a refactor tool or step only from the shared tree it is
 * handed: no regular expression of its own, no file read, write or listing, no parsing, reflection, tree walk or process
 * of its own; it searches through NodeIndex or the tree and asks what it was handed.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PureValidatorValidator extends ArchitectureValidator
{
    /**
     * PHP functions that match text by a regular expression, read, write, list or state files.
     */
    private const array FORBIDDEN_FUNCTIONS = [
        'preg_match', 'preg_match_all', 'preg_replace', 'preg_replace_callback', 'preg_split', 'preg_grep',
        'preg_quote', 'file_get_contents', 'file', 'fopen', 'fread', 'fgets', 'glob', 'scandir', 'opendir',
        'readdir', 'is_file', 'is_dir', 'file_exists', 'filemtime', 'filesize', 'sha1_file', 'md5_file',
        'file_put_contents', 'fwrite', 'unlink', 'mkdir', 'rename', 'copy',
        'token_get_all', 'class_exists', 'interface_exists', 'method_exists', 'is_a', 'is_subclass_of',
        'call_user_func', 'call_user_func_array', 'shell_exec', 'exec', 'system', 'passthru', 'proc_open',
    ];

    /**
     * Classes a validator may not call statically: each reads files, parses or reflects on its own.
     */
    private const array FORBIDDEN_STATIC_CLASSES = [
        'App\\Support\\Reflection\\Reflector',
        'Tests\\Support\\ScanCache\\DomainFileReader',
        'Tests\\Support\\ScanCache\\ScanCache',
        'Tests\\Support\\ScanCache\\ParsedTreeCache',
        'Illuminate\\Support\\Facades\\File',
    ];

    /**
     * Classes a validator may not make: each reads files, parses, reflects or runs a process.
     */
    private const array FORBIDDEN_NEW_CLASSES = [
        'ReflectionClass', 'ReflectionMethod', 'ReflectionProperty', 'ReflectionFunction', 'ReflectionEnum',
        'ReflectionObject', 'ReflectionNamedType', 'ReflectionParameter', 'SplFileObject', 'SplFileInfo',
        'RecursiveDirectoryIterator', 'DirectoryIterator', 'FilesystemIterator',
        'Symfony\\Component\\Process\\Process', 'Symfony\\Component\\Finder\\Finder',
        'PhpParser\\ParserFactory', 'PhpParser\\NodeFinder', 'PhpParser\\NodeTraverser',
    ];

    public function key(): string
    {
        return 'pure-validator:3';
    }

    public function paths(): array
    {
        return [base_path('tests/Architecture'), base_path('tools/refactoring/PHP/Tools'), base_path('tools/refactoring/PHP/Steps')];
    }

    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $validators = array_filter($classes, self::isPureCode(...));
        $findings = [];

        foreach ($validators as $validator) {
            $faults = NodeIndex::find($validator->stmts, self::isForbidden(...));

            foreach ($faults as $fault) {
                $location = substr($file->path, strlen(base_path()) + 1).':'.$fault->getStartLine();
                $findings[] = $location.' '.self::nameOf($fault);
            }
        }

        return $findings;
    }

    public function message(): string
    {
        return 'A validator works only from the parsed file, a refactor tool or step only from the shared tree: read what '
            .'it is handed instead.';
    }

    /**
     * Whether the class must stay pure: an architecture validator, a refactor tool or a refactor step.
     */
    private static function isPureCode(Class_ $class): bool
    {
        $parent = $class->extends?->toString();
        $contracts = array_map(self::contractNameOf(...), $class->implements);

        return in_array($parent, [ArchitectureValidator::class, RefactorTool::class], true)
            || in_array(RefactorStep::class, $contracts, true);
    }

    private static function contractNameOf(Name $contract): string
    {
        return $contract->toString();
    }

    private static function isForbidden(Node $node): bool
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => in_array(
                self::functionNameOf($node->name),
                self::FORBIDDEN_FUNCTIONS,
                true,
            ),
            $node instanceof FuncCall => self::callsAFunctionByName($node),
            $node instanceof StaticCall => $node->class instanceof Name
                && self::isForbiddenStatic($node->class->toString(), $node->name),
            $node instanceof New_ => $node->class instanceof Name
                && in_array(ltrim($node->class->toString(), '\\'), self::FORBIDDEN_NEW_CLASSES, true),
            default => false,
        };
    }

    /**
     * Whether a dynamic call runs a function named by a string, the way round the list of refused functions; calling
     * a closure the rule was handed is no such call.
     */
    private static function callsAFunctionByName(FuncCall $call): bool
    {
        if (! $call->name instanceof Variable || ! is_string($call->name->name)) {
            return ! $call->name instanceof Variable;
        }

        $function = self::enclosingFunctionOf($call);
        $assignments = $function === null ? [] : NodeIndex::findInstanceOf($function, Assign::class);
        $name = $call->name->name;

        foreach ($assignments as $assignment) {
            $isSameVariable = $assignment->var instanceof Variable && $assignment->var->name === $name;

            if ($isSameVariable && $assignment->expr instanceof Scalar\String_) {
                return true;
            }
        }

        return false;
    }

    private static function enclosingFunctionOf(Node $node): FunctionLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof FunctionLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * The function a call names, lowercase and without its namespace, read through an imported alias.
     */
    private static function functionNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName') ?? $name->getAttribute('namespacedName') ?? $name;
        $segments = explode('\\', $resolved->toString());

        return strtolower(end($segments));
    }

    private static function isForbiddenStatic(string $class, Node $method): bool
    {
        $isParsedFileReader = $class === ParsedFile::class
            && $method instanceof Node\Identifier
            && in_array($method->toString(), ['fromPath', 'fromCode'], true);

        return $isParsedFileReader || in_array(ltrim($class, '\\'), self::FORBIDDEN_STATIC_CLASSES, true);
    }

    private static function nameOf(Node $node): string
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => self::functionNameOf($node->name).'()',
            $node instanceof FuncCall => 'a dynamic function call',
            $node instanceof StaticCall && $node->class instanceof Name => $node->class->toString().'::',
            $node instanceof New_ && $node->class instanceof Name => 'new '.$node->class->toString(),
            default => $node->getType(),
        };
    }
}

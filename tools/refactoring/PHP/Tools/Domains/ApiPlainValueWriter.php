<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Options\Option;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Validators\Domains\ForeignCreationValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\LocalWriter;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;

/**
 * Fixes the API findings of ForeignCreationValidator: a domain API method that takes a Data of its own domain takes one
 * plain parameter per property of the Data in its place, those with a default last, and builds the Data itself as its
 * first statement. Every call that handed it `XData::from([...])` hands the values as named arguments. A call that
 * hands anything else, or names a key the Data does not have, is listed on the error output. Takes no arguments.
 */
final class ApiPlainValueWriter extends RefactorTool
{
    /**
     * The nodes the call index reads.
     */
    private const array INDEXED_NODES = [
        ClassLike::class,
        ...MethodCallIndex::CALL_SITES,
    ];

    /**
     * The doc comment read when a method or constructor has none.
     */
    private const string EMPTY_COMMENT = '/** */';

    /**
     * The name read for a parameter whose name is worked out at run time.
     */
    private const string UNNAMED = 'unnamed';

    /**
     * The class of a value that may be missing.
     */
    private const string OPTION_CLASS = 'App\\Engine\\Options\\Option';

    /**
     * The class of a value that is there.
     */
    private const string SOME_CLASS = 'App\\Engine\\Options\\Some';

    /**
     * The class Spatie's Data reads as a value not given.
     */
    private const string OPTIONAL_CLASS = 'Spatie\\LaravelData\\Optional';

    /**
     * The tree of the run.
     */
    private CodebaseTree $tree;

    /**
     * The API file whose doc names are being imported.
     */
    private TreeFile $apiFile;

    /**
     * The file of the Data whose doc names are being imported.
     */
    private TreeFile $dataFile;

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writePlainValues(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Rewrites every API method that takes its own Data, and each of its calls.
     */
    private function writePlainValues(CodebaseTree $tree): void
    {
        $this->tree = $tree;

        $found = [];

        foreach ($tree->files('Api') as $file) {
            foreach ($file->nodesOf(ClassLike::class) as $class) {
                array_push($found, ...self::dataMethodsOf($tree, $file, $class));
            }
        }

        $methods = array_column($found, 'method');
        $nodes = TreeNodeIndex::of($tree, self::INDEXED_NODES);
        $calls = MethodCallIndex::of($tree, $methods, $nodes);

        foreach ($found as $entry) {
            $this->writePlainValuesOf($calls, $entry['method'], $entry['position'], $entry['data']);
        }
    }

    /**
     * The methods of an API class that take a Data of the API's own domain, with the place of that parameter and the
     * Data class's declaration.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @return list<array{method: TreeMethod, position: int, data: ClassLike}>
     */
    private static function dataMethodsOf(CodebaseTree $tree, TreeFile $file, ClassLike $class): array
    {
        $className = (string) $class->namespacedName;
        $domain = ForeignCreationValidator::domainOf($className);

        if (Option::fromValue($domain)->isEmpty() || ! str_ends_with($className, 'Api')) {
            return [];
        }

        $found = [];

        foreach ($class->getMethods() as $method) {
            foreach (ForeignCreationValidator::domainDataParametersOf($method, $domain) as $type) {
                $position = self::positionOf($method, $type);
                $data = $tree->classDeclaration($type);

                if ($data === null || $position === null) {
                    fwrite(STDERR, "{$file->path}:{$method->getStartLine()}\t{$type} is not in the tree: fix by hand\n");

                    continue;
                }

                $found[] = [
                    'method' => new TreeMethod($file, $class, $className, $method),
                    'position' => $position,
                    'data' => $data,
                ];
            }
        }

        return $found;
    }

    /**
     * The place of the parameter of the type in the method, none when it has none.
     */
    private static function positionOf(ClassMethod $method, string $type): int|null
    {
        foreach ($method->params as $position => $parameter) {
            $isType = $parameter->type instanceof Name && DomainDependencyReader::fullNameOf($parameter->type) === $type;

            if ($isType) {
                return $position;
            }
        }

        return null;
    }

    /**
     * Has one API method take the Data's values and build it, and rewrites its calls.
     */
    private function writePlainValuesOf(MethodCallIndex $calls, TreeMethod $method, int $position, ClassLike $data): void
    {
        $values = self::valueParametersOf($data);
        $dataParameter = $method->method->params[$position];
        $callsOfMethod = $calls->callsOf($method->target());
        $reason = $calls->untiedReasonOf($method->target());

        if ($values === []) {
            fwrite(STDERR, "{$method->file->path}:{$method->method->getStartLine()}\tthe Data has no values: fix by hand\n");

            return;
        }

        if ($reason !== null) {
            fwrite(STDERR, "{$method->file->path}:{$method->method->getStartLine()}\t{$reason}: the tied calls are rewritten, check the rest\n");
        }

        foreach ($callsOfMethod as [$file, $call]) {
            if ($this->rewriteCall($file, $call, $method->method, $position, $values)) {
                $file->markChanged();
            }
        }

        $method->method->setAttribute('origNode', null);

        $documented = self::documentedTypesOf($method->method, $data, $values);

        self::replaceParameter($method->method, $position, $values);

        self::writeParameterTags($method->method, $documented);

        $this->importDocumentedNames($method, $data);

        self::buildDataFirst($method->method, $dataParameter, $data, $values);

        $method->file->markChanged();
    }

    /**
     * The promoted constructor parameters of the Data class, as the plain parameters the method takes, by name.
     *
     * @param  ClassLike  $data
     * @return array<string, Param>
     */
    private static function valueParametersOf(ClassLike $data): array
    {
        $constructor = $data->getMethod('__construct');
        $values = [];

        foreach ($constructor->params ?? [] as $parameter) {
            if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $type = $parameter->type === null ? null : NodeCopier::copyOf($parameter->type);
                $default = $parameter->default === null ? self::absentDefaultOf($type) : NodeCopier::copyOf($parameter->default);

                $values[$parameter->var->name] = new Param(new Variable($parameter->var->name), $default, $type);
            }
        }

        return $values;
    }

    /**
     * The doc type of each parameter the method will take, by name: its own @param type or written type, and for a
     * value the Data constructor's @param type or written type.
     *
     * @param  ClassMethod  $method
     * @param  ClassLike  $data
     * @param  array<string, Param>  $values
     * @return array<string, string>
     */
    private static function documentedTypesOf(ClassMethod $method, ClassLike $data, array $values): array
    {
        $methodComment = $method->getDocComment()?->getText() ?? self::EMPTY_COMMENT;
        $dataComment = $data->getMethod('__construct')?->getDocComment()?->getText() ?? self::EMPTY_COMMENT;
        $methodTags = DocumentationComment::parameterTypesOf($methodComment);
        $dataTags = DocumentationComment::parameterTypesOf($dataComment);
        $types = [];

        foreach ($method->params as $parameter) {
            $name = self::nameOf($parameter);

            $types[$name] = $methodTags[$name] ?? self::typeTextOf($parameter->type);
        }

        foreach ($values as $name => $value) {
            $types[$name] = $dataTags[$name] ?? self::typeTextOf($value->type);
        }

        return $types;
    }

    /**
     * Writes one @param line per parameter, in order, when the method's doc comment already holds @param lines or a
     * parameter's doc type says more than its written type.
     *
     * @param  ClassMethod  $method
     * @param  array<string, string>  $documented
     * @return void
     */
    private static function writeParameterTags(ClassMethod $method, array $documented): void
    {
        $document = $method->getDocComment();
        $types = [];

        if ($document === null) {
            return;
        }

        $saysMore = false;

        foreach ($method->params as $parameter) {
            $name = self::nameOf($parameter);

            $types[$name] = $documented[$name] ?? self::typeTextOf($parameter->type);

            $saysMore = $saysMore || $types[$name] !== self::typeTextOf($parameter->type);
        }

        $comment = $document->getText();

        if (DocumentationComment::hasTag($comment, '@param') || $saysMore) {
            $method->setDocComment(new Doc(DocumentationComment::withParameters($comment, $types)));
        }
    }

    /**
     * Has each class the method's doc comment names by a name its file does not import imported there: a name the
     * Data's file imports or declares beside it.
     */
    private function importDocumentedNames(TreeMethod $method, ClassLike $data): void
    {
        $document = $method->method->getDocComment();
        $dataName = $data->namespacedName?->toString() ?? self::UNNAMED;
        $dataFile = $this->tree->declaringFileOf($dataName);

        if ($document === null || $dataFile === null) {
            return;
        }

        $this->apiFile = $method->file;
        $this->dataFile = $dataFile;

        $comment = DocumentationComment::withTypeNames($document->getText(), $this->importedNameOf(...));

        $method->method->setDocComment(new Doc($comment));
    }

    /**
     * The name a doc type uses in the API file, imported there when only the Data's file knows it.
     */
    private function importedNameOf(string $name): string
    {
        $short = strtolower($name);
        $isClassName = ctype_upper($name[0] ?? self::UNNAMED) && ! str_contains($name, '\\');
        $isImported = array_key_exists($short, $this->apiFile->imports());
        $namespace = $this->dataFile->namespaceName()->getOrElse(self::UNNAMED);
        $declared = $namespace.'\\'.$name;
        $imported = Option::fromValue($this->dataFile->imports()[$short] ?? null);
        $isDeclared = $this->tree->classDeclaration($declared) !== null;
        $full = $imported->getOrElse($declared);

        if (! $isClassName || $isImported || ($imported->isEmpty() && ! $isDeclared)) {
            return $name;
        }

        $this->apiFile->import($full);

        return $name;
    }

    /**
     * The name of the parameter without its $.
     */
    private static function nameOf(Param $parameter): string
    {
        $variable = $parameter->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return self::UNNAMED;
    }

    /**
     * A written type as a doc type, each class by its short name.
     */
    private static function typeTextOf(Node|null $type): string
    {
        if ($type instanceof Name) {
            return $type->getLast();
        }

        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            $glue = $type instanceof Node\UnionType ? '|' : '&';

            return implode($glue, array_map(self::typeTextOf(...), $type->types));
        }

        if ($type instanceof Node\NullableType) {
            return self::typeTextOf($type->type).'|null';
        }

        if ($type === null) {
            return 'mixed';
        }

        return new Standard()->prettyPrint([$type]);
    }

    /**
     * Puts the values in the place of the Data parameter, those with a default after every other parameter.
     *
     * @param  ClassMethod  $method
     * @param  int  $position
     * @param  array<string, Param>  $values
     * @return void
     */
    private static function replaceParameter(ClassMethod $method, int $position, array $values): void
    {
        $required = array_values(array_filter($values, self::isRequired(...)));
        $optional = array_values(array_filter($values, self::hasDefault(...)));

        $before = array_slice($method->params, 0, $position);
        $after = array_slice($method->params, $position + 1);

        $method->params = [
            ...$before,
            ...$required,
            ...$after,
            ...$optional,
        ];
    }

    /**
     * Writes `$data = XData::from([...])` of the values as the method's first statement.
     *
     * @param  ClassMethod  $method
     * @param  Param  $dataParameter
     * @param  ClassLike  $data
     * @param  array<string, Param>  $values
     * @return void
     */
    private static function buildDataFirst(ClassMethod $method, Param $dataParameter, ClassLike $data, array $values): void
    {
        $items = [];

        foreach (array_keys($values) as $name) {
            $items[] = new ArrayItem(new Variable($name), new String_($name));
        }

        $dataName = new Name((string) $data->name);
        $from = new StaticCall($dataName, 'from', [new Arg(new Array_($items, ['kind' => Array_::KIND_SHORT]))]);
        $assignment = new Expression(new Assign(clone $dataParameter->var, $from));

        $method->stmts = [
            $assignment,
            ...$method->stmts ?? [],
        ];
    }

    /**
     * Hands the call the Data's values as named arguments; lists one that hands the Data in any other way.
     *
     * @param  TreeFile  $file
     * @param  New_|StaticCall|MethodCall  $call
     * @param  ClassMethod  $method
     * @param  int  $position
     * @param  array<string, Param>  $values
     * @return bool
     */
    private function rewriteCall(TreeFile $file, New_|StaticCall|MethodCall $call, ClassMethod $method, int $position, array $values): bool
    {
        $arguments = $call->getArgs();
        $handed = $arguments[$position]->value ?? null;
        $local = $handed instanceof Variable ? self::localMakingOf($call, $handed) : null;
        $making = $local === null ? $handed : $local->expr;
        $items = $making instanceof StaticCall ? self::fromItemsOf($making) : null;

        if ($items === null || array_diff(array_keys($items), array_keys($values)) !== []) {
            fwrite(STDERR, "{$file->path}:{$call->getStartLine()}\tthe Data is not handed as ::from([...]) of its own keys: fix by hand\n");

            return false;
        }

        $named = [];

        foreach ($items as $key => $value) {
            $handed = self::isOptionText($values[$key], $value) ? new New_(new Name\FullyQualified(self::SOME_CLASS), [new Arg($value)]) : $value;

            $named[] = new Arg($handed, name: new Identifier($key));
        }

        foreach (array_slice($arguments, $position + 1, null, true) as $index => $argument) {
            $parameter = $method->params[$index]->var ?? null;
            $parameterName = $parameter instanceof Variable && is_string($parameter->name) ? $parameter->name : null;

            $named[] = $argument->name === null && $parameterName !== null ? new Arg($argument->value, name: new Identifier($parameterName)) : $argument;
        }

        $call->args = [
            ...array_slice($arguments, 0, $position),
            ...$named,
        ];

        $call->setAttribute('origNode', null);

        if ($local !== null) {
            self::removeStatement($local->getAttribute('parent'));
        }

        return true;
    }

    /**
     * The statement just before the call's own that makes the local the call hands, `$data = X::from(...)`, when the
     * function reads that local nowhere else; none otherwise.
     *
     * @param  New_|StaticCall|MethodCall  $call
     * @param  Variable  $local
     * @return Assign|null
     */
    private static function localMakingOf(New_|StaticCall|MethodCall $call, Variable $local): Assign|null
    {
        $statement = LocalWriter::statementOf($call);
        $parent = $statement?->getAttribute('parent');
        $statements = $parent instanceof Node && property_exists($parent, 'stmts') ? $parent->stmts ?? [] : [];
        $index = array_search($statement, $statements, true);
        $before = is_int($index) && $index > 0 ? $statements[$index - 1] : null;

        $isMaking = $before instanceof Expression
            && $before->expr instanceof Assign
            && $before->expr->var instanceof Variable
            && $before->expr->var->name === $local->name;

        $function = TreeMethod::functionOf($call);
        $reads = $function === null ? [] : NodeIndex::findInstanceOf($function, Variable::class);
        $sameName = array_filter($reads, static fn (Variable $variable): bool => $variable->name === $local->name);

        if ($isMaking && count($sameName) === 2) {
            return $before->expr;
        }

        return null;
    }

    /**
     * Takes the statement out of the list of statements it stands in.
     */
    private static function removeStatement(mixed $statement): void
    {
        $parent = $statement->getAttribute('parent');

        if ($parent instanceof Node && property_exists($parent, 'stmts')) {
            $parent->stmts = array_values(array_filter($parent->stmts, static fn (Node $node): bool => $node !== $statement));
        }
    }

    /**
     * The keyed items of a `X::from([...])` call, by key; none for any other call.
     *
     * @param  StaticCall  $call
     * @return array<string, Expr>|null
     */
    private static function fromItemsOf(StaticCall $call): array|null
    {
        $isFrom = $call->name instanceof Identifier && $call->name->toString() === 'from';
        $array = $call->getArgs()[0]->value ?? null;

        if (! $isFrom || ! $array instanceof Array_ || count($call->getArgs()) !== 1) {
            return null;
        }

        $items = [];

        foreach ($array->items as $item) {
            if (! $item->key instanceof String_) {
                return null;
            }

            $items[$item->key->value] = $item->value;
        }

        return $items;
    }

    /**
     * `new Optional()` for a value whose type takes Spatie's Optional, which the Data leaves out when it is not given;
     * none for any other.
     */
    private static function absentDefaultOf(Node|null $type): New_|null
    {
        $types = $type instanceof Node\UnionType ? $type->types : [];

        foreach ($types as $member) {
            if ($member instanceof Name && $member->toString() === self::OPTIONAL_CLASS) {
                return new New_(new Name\FullyQualified(self::OPTIONAL_CLASS));
            }
        }

        return null;
    }

    /**
     * Whether the call hands a text written out for a value the Data keeps as an Option, which the Data's cast used to
     * wrap.
     */
    private static function isOptionText(Param $value, Expr $handed): bool
    {
        $isOption = $value->type instanceof Name && $value->type->toString() === self::OPTION_CLASS;

        return $isOption && ($handed instanceof String_ || $handed instanceof Node\Scalar\InterpolatedString);
    }

    /**
     * Whether the parameter has no default.
     */
    private static function isRequired(Param $parameter): bool
    {
        return $parameter->default === null;
    }

    /**
     * Whether the parameter has a default.
     */
    private static function hasDefault(Param $parameter): bool
    {
        return $parameter->default !== null;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: an API's Data parameter becomes its values and the call hands them by name.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an API method takes its Data\'s values and builds it, and a call that handed X::from([...]) hands them by name',
                        new ApiPlainValueWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ApiPlainValues/Domain/Lamps/LampsApi.php',
                            'tests/Fixtures/RefactorTools/ApiPlainValues/Domain/Lamps/Data/LightLampData.php',
                            'tests/Fixtures/RefactorTools/ApiPlainValues/Domain/Shades/ShadeKeeper.php',
                        ],
                    ),
                ];
            }
        };
    }
}

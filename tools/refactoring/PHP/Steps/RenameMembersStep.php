<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\NodeFinder;
use RuntimeException;
use Tests\Architecture\Support\PromotedParameterReader;
use Tests\Architecture\Support\RelationConditionReader;
use Tests\Architecture\Support\ScopeMethodReader;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\RenamePositionMissing;
use Tools\Refactoring\PHP\Support\ModelColumnReader;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Renames a class member and its references, or a variable within a folder, file or function, by the rules in
 * tools/refactoring/naming/renaming-members.md. Strings that spell the old name are listed for checking by hand,
 * never changed. A rename is `method|property|constant <class> <old> <new>`, `variable <folder|file[:line]> <old>
 * <new>` or `argument <file:line> <old> <new>`; the classes given as with have their member of the same name renamed
 * as well.
 *
 * @phpstan-type TypeEntry array{related: list<string>, method: list<string>, static: list<string>, parent: string|null,
 *     property: list<string>, propertyTypes: array<string, string|null>, classStrings: array<string, string>,
 *     returns: array<string, string|null>, constant: list<string>, scopes: list<string>, relations: array<string, string>}
 */
final readonly class RenameMembersStep implements RefactorStep
{
    /**
     * The in family.
     */
    private const string IN_FAMILY = 'in family';

    /**
     * The elsewhere.
     */
    private const string ELSEWHERE = 'elsewhere';

    /**
     * The unknown.
     */
    private const string UNKNOWN = 'unknown';

    /**
     * The first words of the builder's own steps, which give back the query they are called on.
     */
    private const array QUERY_STEPS = [
        'where',
        'orWhere',
        'orderBy',
        'latest',
        'oldest',
        'with',
        'limit',
        'take',
        'skip',
        'offset',
        'select',
        'distinct',
        'lockForUpdate',
        'sharedLock',
    ];

    /**
     * The namespaces of Eloquent's queries and relations, whose model a call of a scope must be read from.
     */
    private const array QUERY_TYPES = [
        'Illuminate\\Database\\Eloquent\\Builder',
        'Illuminate\\Database\\Eloquent\\Relations\\',
        'App\\Engine\\Domains\\ModelQuery',
    ];

    /**
     * The word before a scope's name in a method Eloquent finds as a scope by its name, such as scopeOpen for open.
     */
    private const string SCOPE_PREFIX = 'scope';

    /**
     * The folders whose files a member rename searches.
     */
    private const array SEARCHED = [
        'app',
        'domain',
        'tests',
        'tools',
        'routes',
        'bootstrap',
        'config',
        'database',
    ];

    /**
     * @param  list<list<string>>  $renames  the member kind word, the class or folder, the old name and the new name
     * @param  list<string>  $with  other classes whose member of the same name is renamed as well
     * @param  string  $root
     * @param  bool  $mergesMembers  whether a member may take the name of another one of its class, which the tool then joins
     */
    public function __construct(
        private array $renames,
        private array $with,
        private string $root,
        private bool $mergesMembers = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[AllowsEveryFile('a rename reaches any file that spells a renamed name or holds its scope')]
    public function __invoke(CodebaseTree $tree): void
    {
        $names = $this->renamedNames();
        $scopedPaths = $this->scopedPaths();
        $all = [];
        $indexes = [];

        // The whole project's trees do not fit in memory: each file is read once and let go, unless it spells a name
        // the renames change or holds the scope of one.
        foreach ($tree->files() as $file) {
            $path = substr($file->path, strlen($this->root) + 1);

            $read = [
                'statements' => $file->statements,
            ];

            if (self::isSearched($path)) {
                $indexes[$path] = self::typeIndex([$path => $read]);
            }

            if (isset($scopedPaths[$path]) || $file->codeAsRead()->filter(self::spellsAny(?, $names))->isDefined()) {
                $all[$path] = $read;
            }
        }

        ksort($all);
        ksort($indexes);

        $index = array_merge(...array_values($indexes));
        $searched = array_filter($all, self::isSearched(...), ARRAY_FILTER_USE_KEY);
        $named = array_intersect_key(self::nameIndex($searched), array_flip($names));
        $editsByFile = [];

        foreach ($this->renames as $rename) {
            try {
                $changes = $this->renameMember($all, $searched, $index, $named, $rename);
            } catch (RuntimeException $refusal) {
                fwrite(STDERR, 'Refused '.implode(' ', $rename).': '.$refusal->getMessage()."\n");

                continue;
            }

            foreach ($changes['edits'] as $path => $edits) {
                $editsByFile[$path] = [
                    ...$editsByFile[$path] ?? [],
                    ...$edits,
                ];
            }

            $this->warn($rename, $changes);
        }

        // Every edit spells an old name, so only the files that spell one are read again. The edits go into the tree,
        // never into the text, so a step after this one can still change the tree.
        foreach ($tree->files($names) as $file) {
            $edits = $editsByFile[substr($file->path, strlen($this->root) + 1)] ?? null;

            if ($edits !== null) {
                self::editTree($file, $edits);
            }
        }
    }

    /**
     * Makes the edits in the file's working tree: each names a variable or an identifier by the place it was parsed at,
     * or a stretch of a doc comment.
     *
     * @param  TreeFile  $file
     * @param  list<array{int, int, string}>  $edits
     */
    private static function editTree(TreeFile $file, array $edits): void
    {
        $unique = [];

        foreach ($edits as $edit) {
            $unique[$edit[0]] = $edit;
        }

        krsort($unique);

        $named = $file->find(static fn (Node $node): bool => $node instanceof Node\Identifier
            || $node instanceof Node\Expr\Variable
            || $node instanceof Node\Scalar\String_);

        $nodeAt = [];

        foreach ($named as $node) {
            $nodeAt[$node->getStartFilePos().':'.$node->getEndFilePos()] = $node;
        }

        $documents = [];

        foreach ($file->find(static fn (Node $node): bool => $node->getDocComment() !== null) as $node) {
            $documents[] = $node;
        }

        foreach ($unique as [$start, $end, $text]) {
            $node = $nodeAt[$start.':'.$end] ?? null;
            $name = ltrim($text, '$');

            if ($node instanceof Node\Expr\Variable) {
                $node->name = $name;
            } elseif ($node instanceof Node\Identifier) {
                $node->name = new Node\Identifier($name)->toString();
            } elseif ($node instanceof Node\Scalar\String_) {
                $node->value = $name;

                $node->setAttribute('rawValue', null);
            } else {
                self::editDocument($documents, $start, $end, $text);
            }
        }

        $file->markChanged();
    }

    /**
     * Replaces the stretch of the doc comment that holds the positions.
     *
     * @param  list<Node>  $owners  the nodes that carry a doc comment
     * @param  int  $start
     * @param  int  $end
     * @param  string  $text
     */
    private static function editDocument(array $owners, int $start, int $end, string $text): void
    {
        foreach ($owners as $owner) {
            $document = $owner->getDocComment();

            if ($document === null || $document->getStartFilePos() > $start || $document->getEndFilePos() < $end) {
                continue;
            }

            $offset = $start - $document->getStartFilePos();
            $edited = substr($document->getText(), 0, $offset).$text.substr($document->getText(), $offset + $end - $start + 1);

            $owner->setDocComment(new Doc(
                $edited,
                $document->getStartLine(),
                $document->getStartFilePos(),
                $document->getStartTokenPos(),
                $document->getEndLine(),
                $document->getEndFilePos(),
                $document->getEndTokenPos(),
            ));

            return;
        }

        throw RenamePositionMissing::between($start, $end);
    }

    /**
     * The old names the renames change.
     *
     * @return list<string>
     */
    private function renamedNames(): array
    {
        $names = [];

        foreach ($this->renames as $rename) {
            foreach (Option::fromArraysValue($rename, 2) as $name) {
                $names[] = $name;
            }
        }

        $callNames = array_map(self::scopeCallName(...), $names);

        return array_values(array_unique(array_filter([...$names, ...$callNames])));
    }

    /**
     * The files a variable or argument rename names as its scope, which may no longer spell the old name.
     *
     * @return array<string, true>
     */
    private function scopedPaths(): array
    {
        $paths = [];

        foreach ($this->renames as $rename) {
            foreach (Option::fromArraysValue($rename, 1) as $owner) {
                $paths[explode(':', $owner, 2)[0]] = true;
            }
        }

        return $paths;
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isSearched(string $path): bool
    {
        return in_array(explode('/', $path)[0], self::SEARCHED, true);
    }

    /**
     * Whether the code spells one of the names anywhere, the test that keeps a file's tree for the renames.
     *
     * @param  string  $code
     * @param  list<string>  $names
     * @return bool
     */
    private static function spellsAny(string $code, array $names): bool
    {
        foreach ($names as $name) {
            if (str_contains($code, $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Prints what one rename changed, and the places left to check by hand.
     *
     * @param  list<string>  $rename
     * @param  array{edits: array<string, list<array{int, int, string}>>, strings: list<string>, unresolved: list<string>}  $changes
     */
    private function warn(array $rename, array $changes): void
    {
        $count = array_sum(array_map('count', $changes['edits']));

        echo 'Rename '.implode(' ', $rename).': '.$count.' change(s) in '.count($changes['edits'])." file(s)\n";

        foreach ($changes['edits'] as $path => $edits) {
            echo "  {$path}: ".count($edits)."\n";
        }

        foreach ($changes['strings'] as $line) {
            echo "  check by hand, a string spells the old name: {$line}\n";
        }

        foreach ($changes['unresolved'] as $site) {
            echo "  check by hand, left alone as its receiver's type is not known: {$site}\n";
        }
    }

    /**
     * The renaming of one member or variable, worked out on the one parse: the edits per file, and the strings and the
     * calls of an unresolved receiver left to check.
     *
     * @param  array<string, array{statements: list<Node>}>  $all
     * @param  array<string, array{statements: list<Node>}>  $searched
     * @param  array<string, TypeEntry>  $index
     * @param  array<string, array<string, list<Node>>>  $namedIndex
     * @param  list<string>  $rename
     * @return array{edits: array<string, list<array{int, int, string}>>, strings: list<string>, unresolved: list<string>}
     */
    private function renameMember(array $all, array $searched, array $index, array $namedIndex, array $rename): array
    {
        if (count($rename) < 4) {
            throw self::malformed();
        }

        [$what, $owner, $old, $new] = $rename;

        $types = [
            'method',
            'property',
            'constant',
            'variable',
            'argument',
        ];

        if (! in_array($what, $types, true) || Option::fromValue($owner)->isEmpty() || Option::fromValue($old)->isEmpty() || Option::fromValue($new)->isEmpty()) {
            throw self::malformed();
        }

        $scope = explode(':', $owner, 2);
        $path = $scope[0];
        $line = 0;

        if (isset($scope[1])) {
            $line = (int) $scope[1];
            $isScoped = in_array($what, ['variable', 'argument'], true) && ctype_digit($scope[1]) && $line >= 1;

            if (! $isScoped || ! isset($all[$path])) {
                throw self::malformed();
            }
        }

        if ($what === 'argument') {
            // the parameter already carries the new name: only the calls that pass it by its old name are left
            [$function] = self::parameterScope($all[$path]['statements'], $path, $line, $new);

            return [
                ...self::namedArgumentEdits($namedIndex[$old] ?? [], [$function], $old, $new, $index),
                'strings' => [],
            ];
        }

        $files = $what === 'variable' ? self::under($all, $path) : $searched;
        $callOld = $what === 'method' ? self::scopeCallName($old) : $old;
        $callNodes = $callOld === $old ? [] : $namedIndex[$callOld] ?? [];
        $memberNamed = self::withNodesOf($namedIndex[$old] ?? [], $callNodes);
        $named = $what === 'variable' ? self::nameIndex($files)[$old] ?? [] : $memberNamed;

        $changes = $what === 'variable'
            ? [
                'edits' => self::variableEdits($files, $old, $new, $line),
                'unresolved' => [],
            ]
            : self::memberEdits($files, $named, $index, $what, ltrim($owner, '\\'), $old, $new, $this->with, $this->mergesMembers);

        if ($what === 'variable') {
            $functions = $line > 0
                ? self::parameterScope($files[$path]['statements'], $path, $line, $old)
                : self::functionsTaking($files, $old);

            $arguments = self::namedArgumentEdits($namedIndex[$old] ?? [], $functions, $old, $new, $index);

            foreach ($arguments['edits'] as $file => $sites) {
                $changes['edits'][$file] = [
                    ...$changes['edits'][$file] ?? [],
                    ...$sites,
                ];
            }

            $changes['unresolved'] = [
                ...$changes['unresolved'],
                ...$arguments['unresolved'],
            ];
        }

        return [
            ...$changes,
            'strings' => self::stringsSpelling($named, $old, $changes['edits']),
        ];
    }

    /**
     * The files under a folder or equal to a file.
     *
     * @param  array<string, array{statements: list<Node>}>  $all
     * @param  string  $path
     * @return array<string, array{statements: list<Node>}>
     */
    private static function under(array $all, string $path): array
    {
        $isUnder = static fn (string $file): bool => $file === $path || str_starts_with($file, rtrim($path, '/').'/');

        return array_filter($all, $isUnder, ARRAY_FILTER_USE_KEY);
    }

    /**
     * @return RuntimeException
     */
    private static function malformed(): RuntimeException
    {
        return new RuntimeException(
            'a rename is: method|property|constant <class> <old> <new>, or variable <folder|file[:line]> <old> <new>',
        );
    }

    /**
     * @param  string  $path
     * @param  int  $line
     * @param  string  $parameter
     * @return RuntimeException
     */
    private static function parameterMissing(string $path, int $line, string $parameter): RuntimeException
    {
        return new RuntimeException(sprintf(
            '%s:%d must hold a parameter $%s of one function, method or closure that is not a promoted property',
            $path,
            $line,
            $parameter,
        ));
    }

    /**
     * @param  string  $class
     * @return RuntimeException
     */
    private static function undeclaredClass(string $class): RuntimeException
    {
        return new RuntimeException(sprintf('%s is not declared in the project', $class));
    }

    /**
     * @param  string  $class
     * @param  string  $what
     * @param  string  $old
     * @return RuntimeException
     */
    private static function noMember(string $class, string $what, string $old): RuntimeException
    {
        return new RuntimeException(sprintf('%s declares no %s %s', $class, $what, $old));
    }

    /**
     * @param  string  $type
     * @param  string  $what
     * @param  string  $new
     * @return RuntimeException
     */
    private static function nameTaken(string $type, string $what, string $new): RuntimeException
    {
        return new RuntimeException(sprintf('%s already declares a %s %s', $type, $what, $new));
    }

    /**
     * The project's classes, interfaces and traits, each with the types it is related to and the members it declares.
     *
     * @param  array<string, array{statements: list<Node>}>  $files
     * @return array<string, TypeEntry>
     */
    private static function typeIndex(array $files): array
    {
        $index = [];
        $finder = new NodeFinder();

        foreach ($files as $file) {
            $imports = self::importsOf($file['statements']);

            foreach ($finder->findInstanceOf($file['statements'], Node\Stmt\ClassLike::class) as $type) {
                if ($type->namespacedName === null) {
                    continue;
                }

                $related = [];
                $parentName = $type instanceof Node\Stmt\Class_ ? $type->extends : null;
                $parent = $parentName === null ? null : self::fullName($parentName);

                if ($type instanceof Node\Stmt\Class_) {
                    $related = array_map(
                        self::fullName(...),
                        array_values(array_filter([$type->extends, ...$type->implements])),
                    );
                }

                if ($type instanceof Node\Stmt\Interface_) {
                    $related = array_map(self::fullName(...), array_values($type->extends));
                }

                foreach ($type->getTraitUses() as $use) {
                    array_push($related, ...array_map(self::fullName(...), $use->traits));
                }

                $self = $type->namespacedName->toString();
                $namespace = Option::fromValue($type->namespacedName->slice(0, -1))->map(self::nameText(...));
                $properties = ModelColumnReader::columnsOf($type);
                $propertyTypes = [];
                $classStrings = self::classStringsIn($type, $imports, $namespace);

                foreach ($type->getProperties() as $property) {
                    foreach ($property->props as $item) {
                        $properties[] = $item->name->toString();

                        $propertyTypes[$item->name->toString()] = self::typeName($property->type, $self);

                        $varType = self::classStringOfVar($property, $imports, $namespace);

                        if ($varType !== null) {
                            $classStrings[$item->name->toString()] = $varType;
                        }
                    }
                }

                foreach ($type->getMethod('__construct')->params ?? [] as $parameter) {
                    if (PromotedParameterReader::isPromoted($parameter)) {
                        $promoted = RelationApiWriter::parameterName($parameter);

                        $properties[] = $promoted;

                        $propertyTypes[$promoted] = self::typeName($parameter->type, $self);
                    }
                }

                $returns = [];

                foreach ($type->getMethods() as $method) {
                    $returns[$method->name->toString()] = self::typeName($method->returnType, $self);
                }

                $constants = [];

                foreach ($type->getConstants() as $constant) {
                    array_push(
                        $constants,
                        ...array_map(static fn (Node\Const_ $const) => $const->name->toString(), $constant->consts),
                    );
                }

                // an enum case is named as a constant is, Enum::Case, so it is renamed as one
                foreach ($type->stmts as $statement) {
                    if ($statement instanceof Node\Stmt\EnumCase) {
                        $constants[] = $statement->name->toString();
                    }
                }

                $index[$type->namespacedName->toString()] = [
                    'related' => $related,
                    'method' => array_map(
                        static fn (Node\Stmt\ClassMethod $method) => $method->name->toString(),
                        $type->getMethods(),
                    ),
                    'static' => array_values(array_map(
                        static fn (Node\Stmt\ClassMethod $method) => $method->name->toString(),
                        array_filter($type->getMethods(), static fn (Node\Stmt\ClassMethod $method) => $method->isStatic()),
                    )),
                    'parent' => $parent,
                    'property' => $properties,
                    'propertyTypes' => $propertyTypes,
                    'classStrings' => $classStrings,
                    'returns' => $returns,
                    'constant' => $constants,
                    'scopes' => self::scopesOf($type),
                    'relations' => self::relationsOf($type),
                ];
            }
        }

        return $index;
    }

    /**
     * The types whose member of that name is one member: the class, each type above it that declares the member, and
     * every type below one of those, by extends, implements or use. A base that does not declare it joins nothing.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  string  $class
     * @param  'method'|'property'|'constant'  $what
     * @param  string  $old
     * @return list<string>
     */
    private static function familyOf(array $index, string $class, string $what, string $old): array
    {
        $family = [$class];

        for ($at = 0; $at < count($family); $at++) {
            $type = $family[$at];

            $declaringAncestors = array_filter(
                self::ancestorsOf($index, $type),
                static fn (string $ancestor) => in_array($old, $index[$ancestor][$what] ?? [], true),
            );

            $heirs = array_keys(array_filter($index, static fn (array $entry) => in_array($type, $entry['related'], true)));

            foreach ([
                ...$declaringAncestors,
                ...$heirs,
            ] as $neighbour) {
                if (! in_array($neighbour, $family, true)) {
                    $family[] = $neighbour;
                }
            }
        }

        return $family;
    }

    /**
     * Every project type above the class: what it extends, implements or uses, and what those do, all the way up.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  string  $class
     * @return list<string>
     */
    private static function ancestorsOf(array $index, string $class): array
    {
        $ancestors = [];
        $open = $index[$class]['related'] ?? [];

        while ($open !== []) {
            $type = array_shift($open);

            if (! isset($index[$type]) || in_array($type, $ancestors, true)) {
                continue;
            }

            $ancestors[] = $type;

            array_push($open, ...$index[$type]['related']);
        }

        return $ancestors;
    }

    /**
     * The class and every project class that extends it, directly or further down: the classes a static call through
     * one of them can reach. Interfaces and traits play no part, as a static call always names its class.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  string  $class
     * @return list<string>
     */
    private static function descendantsOf(array $index, string $class): array
    {
        $line = [$class];

        for ($at = 0; $at < count($line); $at++) {
            foreach ($index as $other => $entry) {
                if ($entry['parent'] === $line[$at] && ! in_array($other, $line, true)) {
                    $line[] = $other;
                }
            }
        }

        return $line;
    }

    /**
     * Refuses a new name that a type of the family already gives a member.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  list<string>  $family
     * @param  'method'|'property'|'constant'  $what
     * @param  string  $new
     *
     * @throws RuntimeException
     */
    private static function assertNameFree(array $index, array $family, string $what, string $new): void
    {
        foreach ($family as $type) {
            if (in_array($new, $index[$type][$what], true)) {
                throw self::nameTaken($type, $what, $new);
            }
        }
    }

    /**
     * The edits renaming a method, property or constant of the class and its family everywhere it is named, and the
     * calls and accesses whose receiver could not be resolved while another class shares the name, left for checking.
     *
     * @param  array<string, array{statements: list<Node>}>  $files
     * @param  array<string, list<Node>>  $named
     * @param  array<string, TypeEntry>  $index
     * @param  'method'|'property'|'constant'  $what
     * @param  string  $class
     * @param  string  $old
     * @param  string  $new
     * @param  list<string>  $with
     * @param  bool  $mergesMembers
     * @return array{edits: array<string, list<array{int, int, string}>>, unresolved: list<string>}
     */
    private static function memberEdits(array $files, array $named, array $index, string $what, string $class, string $old, string $new, array $with, bool $mergesMembers): array
    {
        if (! isset($index[$class])) {
            throw self::undeclaredClass($class);
        }

        // a static call names its class, so a static method is renamed at the calls that resolve to it, however many
        // other classes declare a method of the same name
        $static = $what === 'method' && in_array($old, $index[$class]['static'], true);
        $family = [];

        foreach ([
            $class,
            ...$with,
        ] as $start) {
            foreach ($static ? self::descendantsOf($index, $start) : self::familyOf($index, $start, $what, $old) as $member) {
                $family[$member] = true;
            }
        }

        if (! array_filter(array_keys($family), static fn (string $type) => in_array($old, $index[$type][$what], true))) {
            throw self::noMember($class, $what, $old);
        }

        $others = array_keys(
            array_filter($index, static fn (array $entry, string $type) => ! isset($family[$type]) && in_array($old, $entry[$what], true), ARRAY_FILTER_USE_BOTH),
        );

        // with no other project class declaring the name, every call by that name is the family's, except one whose
        // receiver resolves to a class outside it, such as a collection's take
        $receiverOf = match (true) {
            $what === 'constant', $static => static fn (Node\Expr $receiver): string => self::IN_FAMILY,
            $others === [] => static fn (Node\Expr $receiver): string => self::outsideOrFamily(self::receiverType($receiver, $index), $family),
            default => static fn (Node\Expr $receiver): string => self::receiverIn(self::receiverType($receiver, $index), $family),
        };

        // a scope is called on a query, a relation or a builder of its model, so the model is read from the chain first
        $callOld = self::scopeCallName($old);
        $callNew = self::scopeCallName($new);
        $isScope = $what === 'method' && ! $static && self::isScopeOfFamily($index, $family, $callOld);

        if ($isScope) {
            $plainReceiverOf = $receiverOf;
            $receiverOf = static fn (Node\Expr $receiver): string => self::scopeReceiverIn($receiver, $index, $family) ?? $plainReceiverOf($receiver);
        }

        $isRenamedScope = $isScope && $callOld !== $old && $callNew !== $new;
        $scopeCall = Option::when($isRenamedScope, [$callOld, $callNew]);

        $holdsFamilyClass = static fn (Node\Expr $class): bool => self::isTypeOf(self::classStringType($class, $index), $family);

        if (! $mergesMembers) {
            self::assertNameFree($index, array_keys($family), $what, $new);
        }

        $edits = [];
        $unresolved = [];
        $usedNames = [$old];

        foreach ($scopeCall as [$scopeOld]) {
            $usedNames[] = $scopeOld;
        }

        foreach ($named as $path => $nodes) {
            $found = [];

            foreach ($nodes as $node) {
                array_push($found, ...self::memberSites($node, $what, $old, $new, $family, $receiverOf, $holdsFamilyClass, $static, $scopeCall));

                if ($isScope && self::isScopeTextIn($node, $callOld, $index, $family, $others === [])) {
                    $found[] = [
                        $node->getStartFilePos(),
                        $node->getEndFilePos(),
                        $callNew,
                    ];
                }

                $receiver = self::instanceReceiverOf($node, $what, $usedNames);

                if ($receiver !== null && $receiverOf($receiver) === self::UNKNOWN) {
                    $unresolved[] = $path.':'.$node->getStartLine();
                }
            }

            if ($what === 'property') {
                array_push($found, ...self::promotedVariableSites($files[$path]['statements'], $old, $new, $family));

                foreach (new NodeFinder()->findInstanceOf($files[$path]['statements'], Node\Stmt\ClassLike::class) as $type) {
                    if (self::isTypeOf($type->namespacedName?->toString(), $family)) {
                        array_push($found, ...ModelColumnReader::sitesOf($type, $old, $new));
                    }
                }
            }

            if ($found !== []) {
                $edits[$path] = $found;
            }
        }

        return [
            'edits' => $edits,
            'unresolved' => $unresolved,
        ];
    }

    /**
     * The receiver the node calls or reads the member on, when it is a method call or a property access by one of the
     * names; null for any other node.
     *
     * @param  Node  $node
     * @param  string  $what
     * @param  list<string>  $names
     * @return Node\Expr|null
     */
    private static function instanceReceiverOf(Node $node, string $what, array $names): Node\Expr|null
    {
        $use = match (true) {
            $what === 'method' && ($node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\NullsafeMethodCall) => $node,
            $what === 'property' && ($node instanceof Node\Expr\PropertyFetch || $node instanceof Node\Expr\NullsafePropertyFetch) => $node,
            default => null,
        };

        if ($use === null || ! $use->name instanceof Node\Identifier) {
            return null;
        }

        if (in_array($use->name->toString(), $names, true)) {
            return $use->var;
        }

        return null;
    }

    /**
     * Where a receiver lies when no other project class declares the name: elsewhere when it resolves outside the family,
     * else in it.
     *
     * @param  string|null  $type
     * @param  array<string, true>  $family
     * @return string
     */
    private static function outsideOrFamily(string|null $type, array $family): string
    {
        if (self::receiverIn($type, $family) === self::ELSEWHERE) {
            return self::ELSEWHERE;
        }

        return self::IN_FAMILY;
    }

    /**
     * Where a resolved receiver type lies: in the renamed family, elsewhere, or unknown when it could not be resolved.
     *
     * @param  string|null  $type
     * @param  array<string, true>  $family
     * @return string
     */
    private static function receiverIn(string|null $type, array $family): string
    {
        return match (true) {
            $type === null => self::UNKNOWN,
            isset($family[$type]) => self::IN_FAMILY,
            default => self::ELSEWHERE,
        };
    }

    /**
     * The class a receiver expression resolves to, read from the code alone: $this, a typed property, a typed parameter,
     * a local given its value once, a new, a container make of a class constant, or a call whose method declares its
     * return type. Null when the code does not say.
     *
     * @param  Node\Expr  $receiver
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function receiverType(Node\Expr $receiver, array $index): string|null
    {
        return match (true) {
            $receiver instanceof Node\Expr\Variable && $receiver->name === 'this' => self::enclosingClass($receiver),
            $receiver instanceof Node\Expr\Variable && is_string($receiver->name) => self::variableType($receiver, $receiver->name, $index),
            $receiver instanceof Node\Expr\New_ && $receiver->class instanceof Node\Name => self::staticClass($receiver->class),
            $receiver instanceof Node\Expr\FuncCall && $receiver->name instanceof Node\Name
                && in_array($receiver->name->toLowerString(), ['app', 'resolve'], true) => self::madeClass($receiver),
            $receiver instanceof Node\Expr\MethodCall && $receiver->name instanceof Node\Identifier
                && $receiver->name->toString() === 'make' => self::madeClass($receiver),
            $receiver instanceof Node\Expr\PropertyFetch, $receiver instanceof Node\Expr\NullsafePropertyFetch => self::memberType(self::receiverType($receiver->var, $index), $receiver->name, 'propertyTypes', $index),
            $receiver instanceof Node\Expr\MethodCall, $receiver instanceof Node\Expr\NullsafeMethodCall => self::memberType(self::receiverType($receiver->var, $index), $receiver->name, 'returns', $index),
            $receiver instanceof Node\Expr\StaticCall && $receiver->class instanceof Node\Name => self::memberType(self::staticClass($receiver->class), $receiver->name, 'returns', $index),
            default => null,
        };
    }

    /**
     * The class a container make or app() call builds, when its first argument is a class constant.
     */
    private static function madeClass(Node\Expr\FuncCall|Node\Expr\MethodCall $call): string|null
    {
        $first = $call->getArgs()[0]->value ?? null;

        $isClassConstant = $first instanceof Node\Expr\ClassConstFetch && $first->class instanceof Node\Name
            && $first->name instanceof Node\Identifier && $first->name->toString() === 'class';

        if ($isClassConstant) {
            return self::staticClass($first->class);
        }

        return null;
    }

    /**
     * The class a static name stands for: self, static and parent read as the class written around it.
     */
    private static function staticClass(Node\Name $name): string|null
    {
        if (in_array($name->toLowerString(), ['self', 'static'], true)) {
            return self::enclosingClass($name);
        }

        return self::fullName($name);
    }

    /**
     * The type a member of the class or one of its ancestors declares: a property's or a method's return type, or the
     * related class of a relation.
     *
     * @param  string|null  $class
     * @param  Node  $name
     * @param  'propertyTypes'|'returns'|'classStrings'|'relations'  $type
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function memberType(string|null $class, Node $name, string $type, array $index): string|null
    {
        if ($class === null || ! $name instanceof Node\Identifier) {
            return null;
        }

        // a class outside the project, such as a collection, is taken to give its own kind again: never a project class
        if (! isset($index[$class])) {
            return $class;
        }

        $line = [$class];

        for ($at = 0; $at < count($line); $at++) {
            if (! isset($index[$line[$at]])) {
                continue;
            }

            $entry = $index[$line[$at]];

            if (array_key_exists($name->toString(), $entry[$type])) {
                return $entry[$type][$name->toString()];
            }

            array_push($line, ...array_diff($entry['related'], $line));
        }

        return null;
    }

    /**
     * The class a value holding a class name stands for, when it is a property whose doc comment types it as
     * class-string of a class; null when the code does not say.
     *
     * @param  Node\Expr  $value
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function classStringType(Node\Expr $value, array $index): string|null
    {
        $isFetch = $value instanceof Node\Expr\PropertyFetch || $value instanceof Node\Expr\NullsafePropertyFetch;

        if (! $isFetch) {
            return null;
        }

        return self::memberType(self::receiverType($value->var, $index), $value->name, 'classStrings', $index);
    }

    /**
     * The aliases a file imports classes under, each with the full name it stands for.
     *
     * @param  list<Node>  $statements
     * @return array<string, string>
     */
    private static function importsOf(array $statements): array
    {
        $imports = [];

        foreach (new NodeFinder()->findInstanceOf($statements, Node\Stmt\Use_::class) as $use) {
            foreach ($use->uses as $item) {
                $imports[$item->getAlias()->toString()] = $item->name->toString();
            }
        }

        return $imports;
    }

    /**
     * The class-string properties a class doc comment declares with @property, each with the full name of its class;
     * none for a class without a doc comment.
     *
     * @param  Node  $type
     * @param  array<string, string>  $imports
     * @param  Option<string>  $namespace
     * @return array<string, string>
     */
    private static function classStringsIn(Node $type, array $imports, Option $namespace = new None()): array
    {
        $comment = $type->getDocComment();

        if ($comment === null) {
            return [];
        }

        preg_match_all('/@property(?:-read)?\s+class-string<([\\\\\w]+)>\s+\$(\w+)/', $comment->getText(), $matches, PREG_SET_ORDER);

        $classStrings = [];

        foreach ($matches as [, $written, $name]) {
            $classStrings[$name] = self::documentClassName($written, $imports, $namespace);
        }

        return $classStrings;
    }

    /**
     * The full name of the class a property's @var doc comment types it as class-string of; null when it does not.
     *
     * @param  Node  $property
     * @param  array<string, string>  $imports
     * @param  Option<string>  $namespace
     * @return string|null
     */
    private static function classStringOfVar(Node $property, array $imports, Option $namespace = new None()): string|null
    {
        $comment = $property->getDocComment();

        if ($comment === null || preg_match('/@var\s+class-string<([\\\\\w]+)>/', $comment->getText(), $match) !== 1) {
            return null;
        }

        return self::documentClassName($match[1], $imports, $namespace);
    }

    /**
     * The full name a class written in a doc comment stands for, by the file's imports and namespace.
     *
     * @param  string  $written
     * @param  array<string, string>  $imports
     * @param  Option<string>  $namespace  none for the global namespace
     * @return string
     */
    private static function documentClassName(string $written, array $imports, Option $namespace = new None()): string
    {
        if (str_starts_with($written, '\\')) {
            return ltrim($written, '\\');
        }

        $first = explode('\\', $written)[0];
        $rest = substr($written, strlen($first));

        if (isset($imports[$first])) {
            return $imports[$first].$rest;
        }

        foreach ($namespace as $name) {
            return $name.'\\'.$written;
        }

        return $written;
    }

    /**
     * The name as written in full.
     */
    private static function nameText(Node\Name $name): string
    {
        return $name->toString();
    }

    /**
     * The type of a local or parameter: its declared parameter type in the nearest function that has it, or the type of
     * the one value it is given there; null when it is given none or several.
     *
     * @param  Node  $at
     * @param  string  $name
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function variableType(Node $at, string $name, array $index): string|null
    {
        $function = self::enclosing($at, Node\FunctionLike::class);

        if ($function === null) {
            return null;
        }

        $narrowed = self::narrowedType($at, $name);

        if ($narrowed !== null) {
            return $narrowed;
        }

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Node\Expr\Variable && $parameter->var->name === $name) {
                return self::typeName($parameter->type, self::enclosingClass($function));
            }
        }

        $assignments = new NodeFinder()->findInstanceOf($function->getStmts() ?? [], Node\Expr\Assign::class);
        $given = array_values(array_filter($assignments, static fn (Node\Expr\Assign $assignment) => self::isVariableNamed($assignment->var, $name)));

        return match (count($given)) {
            0 => $function instanceof Node\Expr\Closure || $function instanceof Node\Expr\ArrowFunction
                ? self::variableType($function, $name, $index)
                : null,
            1 => self::assignedType($given[0], $index),
            default => null,
        };
    }

    /**
     * The class an instanceof test gives the variable where it is read: inside an if whose condition tests it, or to
     * the right of an && whose left side does; null when no test around the read names a class.
     */
    private static function narrowedType(Node $at, string $name): string|null
    {
        $child = $at;

        for ($node = $at->getAttribute('parent'); $node instanceof Node; $node = $node->getAttribute('parent')) {
            if ($node instanceof Node\FunctionLike) {
                return null;
            }

            $test = self::narrowingTestOf($node, $child);
            $tested = $test === null ? null : self::testedClass($test, $name);

            if ($tested !== null) {
                return $tested;
            }

            $child = $node;
        }

        return null;
    }

    /**
     * The condition that holds wherever the child of the node runs: an if's condition for its body, the left side of
     * an && for its right side.
     */
    private static function narrowingTestOf(Node $node, Node $child): Node\Expr|null
    {
        $isIfBody = ($node instanceof Node\Stmt\If_ || $node instanceof Node\Stmt\ElseIf_)
            && in_array($child, $node->stmts, true);

        if ($isIfBody) {
            return $node->cond;
        }

        if ($node instanceof Node\Expr\BinaryOp\BooleanAnd && $node->right === $child) {
            return $node->left;
        }

        return null;
    }

    /**
     * The class a condition, or one side of its &&, tests the variable to be an instance of.
     */
    private static function testedClass(Node\Expr $test, string $name): string|null
    {
        if ($test instanceof Node\Expr\BinaryOp\BooleanAnd) {
            return self::testedClass($test->left, $name) ?? self::testedClass($test->right, $name);
        }

        $isTest = $test instanceof Node\Expr\Instanceof_ && $test->class instanceof Node\Name
            && self::isVariableNamed($test->expr, $name);

        if ($isTest) {
            return self::typeName($test->class, self::enclosingClass($test));
        }

        return null;
    }

    /**
     * The type a local's one assignment gives it; unknown when that assignment is already being read, as a local given
     * a value made from itself ($permissions = $permissions->with(...)) would be read without end.
     *
     * @param  Node\Expr\Assign  $assignment
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function assignedType(Node\Expr\Assign $assignment, array $index): string|null
    {
        static $reading = [];

        $key = spl_object_id($assignment);

        if (isset($reading[$key])) {
            return null;
        }

        $reading[$key] = true;

        $type = self::receiverType($assignment->expr, $index);

        unset($reading[$key]);

        return $type;
    }

    /**
     * The class a type declaration names, with self and static read as the class it is written in; null for a built-in,
     * a union or no type.
     */
    private static function typeName(Node|null $type = null, string|null $self = null): string|null
    {
        return match (true) {
            $type instanceof Node\NullableType => self::typeName($type->type, $self),
            $type instanceof Node\Name, $type instanceof Node\Identifier => in_array(strtolower($type->toString()), [
                'self',
                'static',
            ], true) ? $self : self::classTypeName($type),
            default => null,
        };
    }

    /**
     * The full name a written class name stands for, once the file's imports and namespace are applied.
     */
    private static function fullName(Node\Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        if ($resolved instanceof Node\Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * @param  Node\Name|Node\Identifier  $type
     * @return string|null
     */
    private static function classTypeName(Node\Name|Node\Identifier $type): string|null
    {
        if ($type instanceof Node\Name) {
            return self::fullName($type);
        }

        return null;
    }

    /**
     * The full name of the class, interface or trait the node is written in; null outside one.
     */
    /**
     * Whether the node stands inside a class of the family.
     *
     * @param  Node  $node
     * @param  array<string, true>  $family
     * @return bool
     */
    private static function isInsideFamily(Node $node, array $family): bool
    {
        $class = self::enclosingClass($node);

        return $class !== null && isset($family[$class]);
    }

    /**
     * @param  Node  $node
     * @return string|null
     */
    private static function enclosingClass(Node $node): string|null
    {
        return self::enclosing($node, Node\Stmt\ClassLike::class)?->namespacedName?->toString();
    }

    /**
     * The nearest node above of the kind given.
     *
     * @template T of Node
     *
     * @param  Node  $node
     * @param  class-string<T>  $type
     * @return T|null
     */
    private static function enclosing(Node $node, string $type): Node|null
    {
        for ($parent = $node->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if (is_a($parent, $type)) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * The places one node names the member: its declaration in the family, an instance call or access by name, a static
     * call, access or constant of the family, and a named argument passed to a family constructor.
     *
     * @param  Node  $node
     * @param  string  $what
     * @param  string  $old
     * @param  string  $new
     * @param  array<string, true>  $family
     * @param  Closure(Node\Expr): string  $receiverOf
     * @param  Closure(Node\Expr): bool  $holdsFamilyClass
     * @param  bool  $isStatic
     * @param  Option<array{string, string}>  $scopeCall  the old and new name a scope declared as scopeOpen is called by,
     *                                                    open; none for any other member
     * @return list<array{int, int, string}>
     */
    private static function memberSites(
        Node $node,
        string $what,
        string $old,
        string $new,
        array $family,
        Closure $receiverOf,
        Closure $holdsFamilyClass,
        bool $isStatic = false,
        Option $scopeCall = new None(),
    ): array {
        $sites = [];

        // self, static and parent name the class the code stands in, so they belong to the family only inside one of it
        $inFamily = static fn (Node|null $class = null): bool => $class instanceof Node\Name && (isset($family[self::fullName($class)]) || (in_array(
            $class->toLowerString(),
            [
                'self',
                'static',
                'parent',
            ],
            true,
        ) && self::isInsideFamily($node, $family)));

        if ($what === 'method' && $isStatic) {
            $named = match (true) {
                $node instanceof Node\Stmt\ClassMethod => self::isDeclaredIn($node, $family) ? $node->name : null,
                $node instanceof Node\Expr\StaticCall && $node->class instanceof Node\Expr => $holdsFamilyClass($node->class) ? $node->name : null,
                $node instanceof Node\Expr\StaticCall => self::doesStaticCallReach($node, $family) ? $node->name : null,
                default => null,
            };
        } elseif ($what === 'method') {
            $named = match (true) {
                $node instanceof Node\Stmt\ClassMethod => self::isDeclaredIn($node, $family) ? $node->name : null,
                $node instanceof Node\Expr\MethodCall, $node instanceof Node\Expr\NullsafeMethodCall => $receiverOf($node->var) === self::IN_FAMILY ? $node->name : null,
                $node instanceof Node\Expr\StaticCall => $inFamily($node->class) ? $node->name : null,
                default => null,
            };
        } elseif ($what === 'property') {
            $named = match (true) {
                $node instanceof Node\PropertyItem => self::isDeclaredIn($node, $family) ? $node->name : null,
                $node instanceof Node\Expr\PropertyFetch, $node instanceof Node\Expr\NullsafePropertyFetch => $receiverOf($node->var) === self::IN_FAMILY ? $node->name : null,
                $node instanceof Node\Expr\StaticPropertyFetch => $inFamily($node->class) ? $node->name : null,
                default => null,
            };

            $isInstantiation = ($node instanceof Node\Expr\New_ && $inFamily($node->class))
                || ($node instanceof Node\Attribute && $inFamily($node->name))
                || ($node instanceof Node\Expr\StaticCall && self::isConstructorCall($node) && $inFamily($node->class));

            if ($isInstantiation) {
                array_push($sites, ...self::namedArgumentSites($node, $old, $new));
            }
        } else {
            $named = match (true) {
                $node instanceof Node\Const_, $node instanceof Node\Stmt\EnumCase => self::isDeclaredIn($node, $family) ? $node->name : null,
                $node instanceof Node\Expr\ClassConstFetch => $inFamily($node->class) ? $node->name : null,
                default => null,
            };
        }

        if (! $named instanceof Node\Identifier) {
            return $sites;
        }

        $name = $named->toString();
        $scopeRename = $node instanceof Node\Stmt\ClassMethod ? new None() : $scopeCall->filter(static fn (array $call): bool => $call[0] === $name);

        if ($name === $old || $scopeRename->isDefined()) {
            $sites[] = [
                $named->getStartFilePos(),
                $named->getEndFilePos(),
                $scopeRename->map(static fn (array $call): string => $call[1])->getOrElse($new),
            ];
        }

        return $sites;
    }

    /**
     * The name a method is called by as a scope: open for scopeOpen, which Eloquent finds by its name; the name itself
     * for any other method.
     */
    private static function scopeCallName(string $name): string
    {
        $isNamedScope = strlen($name) > strlen(self::SCOPE_PREFIX)
            && str_starts_with($name, self::SCOPE_PREFIX)
            && ctype_upper($name[strlen(self::SCOPE_PREFIX)]);

        if ($isNamedScope) {
            return lcfirst(substr($name, strlen(self::SCOPE_PREFIX)));
        }

        return $name;
    }

    /**
     * The nodes of both lists, by file.
     *
     * @param  array<string, list<Node>>  $first
     * @param  array<string, list<Node>>  $second
     * @return array<string, list<Node>>
     */
    private static function withNodesOf(array $first, array $second): array
    {
        foreach ($second as $path => $nodes) {
            $first[$path] = [
                ...$first[$path] ?? [],
                ...$nodes,
            ];
        }

        return $first;
    }

    /**
     * The scopes a type declares, by the name they are called by: a method marked #[Scope], or one named scopeOpen that
     * takes the query first.
     *
     * @param  Node\Stmt\ClassLike  $type
     * @return list<string>
     */
    private static function scopesOf(Node\Stmt\ClassLike $type): array
    {
        $scopes = [];

        foreach ($type->getMethods() as $method) {
            if (self::isNamedScope($method) || ScopeMethodReader::isMarkedScope($method)) {
                $scopes[] = self::scopeCallName($method->name->toString());
            }
        }

        return $scopes;
    }

    /**
     * Whether the method is a scope Eloquent finds by its name: scopeOpen, whose first parameter is the query, typed as
     * a builder or named $query.
     */
    private static function isNamedScope(Node\Stmt\ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $first = $method->params[0] ?? null;

        if (self::scopeCallName($name) === $name || $first === null) {
            return false;
        }

        if ($first->type instanceof Node\Name) {
            return self::isQueryType(self::fullName($first->type));
        }

        return $first->type === null && self::isVariableNamed($first->var, 'query');
    }

    /**
     * The related class of each relation the type declares, by the relation's name.
     *
     * @param  Node\Stmt\ClassLike  $type
     * @return array<string, string>
     */
    private static function relationsOf(Node\Stmt\ClassLike $type): array
    {
        $relations = [];

        foreach ($type->getMethods() as $method) {
            $related = RelationConditionReader::relatedOf($method);

            if (Option::fromValue($related)->isDefined()) {
                $relations[$method->name->toString()] = $related;
            }
        }

        return $relations;
    }

    /**
     * Whether a type of the family declares a scope called by the name.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  array<string, true>  $family
     * @param  string  $name
     * @return bool
     */
    private static function isScopeOfFamily(array $index, array $family, string $name): bool
    {
        foreach (array_keys($family) as $type) {
            if (in_array($name, $index[$type]['scopes'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the node is the scope's name written as text in a scopes([...]) call on a query of the family. A query whose
     * model the code does not say counts when no other class has a scope of the name.
     *
     * @param  Node  $node
     * @param  string  $name
     * @param  array<string, TypeEntry>  $index
     * @param  array<string, true>  $family
     * @param  bool  $isOnlyScope
     * @return bool
     *
     * @phpstan-assert-if-true Node\Scalar\String_ $node
     */
    private static function isScopeTextIn(Node $node, string $name, array $index, array $family, bool $isOnlyScope): bool
    {
        $item = $node->getAttribute('parent');
        $call = self::enclosing($node, Node\Expr\MethodCall::class);

        $isScopeName = $node instanceof Node\Scalar\String_
            && $node->value === $name
            && $item instanceof Node\ArrayItem
            && ($item->key === $node || $item->key === null);

        $isInScopes = $call instanceof Node\Expr\MethodCall
            && $call->name instanceof Node\Identifier
            && $call->name->toString() === 'scopes'
            && ($call->getArgs()[0]->value ?? null) === $item?->getAttribute('parent');

        if (! $isScopeName || ! $isInScopes) {
            return false;
        }

        $receiver = self::scopeReceiverIn($call->var, $index, $family);

        return $receiver === self::IN_FAMILY || ($isOnlyScope && $receiver === self::UNKNOWN);
    }

    /**
     * Where a scope's receiver lies when it is a query, a relation or a builder: by the model it reads, or unknown when
     * it is one whose model the code does not say. Null for any other receiver.
     *
     * @param  Node\Expr  $receiver
     * @param  array<string, TypeEntry>  $index
     * @param  array<string, true>  $family
     * @return string|null
     */
    private static function scopeReceiverIn(Node\Expr $receiver, array $index, array $family): string|null
    {
        $model = self::queryModelOf($receiver, $index);

        if ($model !== null) {
            return self::receiverIn($model, $family);
        }

        $type = self::receiverType($receiver, $index);

        if ($type !== null && self::isQueryType($type)) {
            return self::UNKNOWN;
        }

        return null;
    }

    /**
     * The model whose records the expression queries: Model::query() or a scope or builder step called on its class, a
     * relation of a record, $this->hasMany(Model::class), a step of any of these, or a variable given one or documented
     * as a builder or relation of the model. Null when the code does not say.
     *
     * @param  Node\Expr  $expression
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function queryModelOf(Node\Expr $expression, array $index): string|null
    {
        return match (true) {
            $expression instanceof Node\Expr\StaticCall && $expression->class instanceof Node\Name => self::staticQueryModelOf($expression, $expression->class, $index),
            $expression instanceof Node\Expr\MethodCall, $expression instanceof Node\Expr\NullsafeMethodCall => self::chainedQueryModelOf($expression, $index),
            $expression instanceof Node\Expr\Variable && is_string($expression->name) && $expression->name !== 'this' => self::variableQueryModelOf($expression, $expression->name, $index),
            default => null,
        };
    }

    /**
     * The model a static call on its class starts a query of: query() itself, a builder step or one of its scopes.
     *
     * @param  Node\Expr\StaticCall  $call
     * @param  Node\Name  $class
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function staticQueryModelOf(Node\Expr\StaticCall $call, Node\Name $class, array $index): string|null
    {
        $model = self::staticClass($class);

        if (! $call->name instanceof Node\Identifier) {
            return null;
        }

        $name = $call->name->toString();
        $isQuery = $model !== null && ($name === 'query' || self::isQueryStep($name) || self::hasScope($index, $model, $name));

        if ($isQuery) {
            return $model;
        }

        return null;
    }

    /**
     * The model a call in a chain queries: the related model of a relation, or the model of the query it is a builder
     * step or a scope of.
     *
     * @param  Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall  $call
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function chainedQueryModelOf(Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall $call, array $index): string|null
    {
        $made = $call instanceof Node\Expr\MethodCall ? new Some(RelationConditionReader::relatedOfChain($call)) : new None();

        if ($made->isDefined()) {
            return $made->get();
        }

        $owner = self::receiverType($call->var, $index);
        $related = $owner !== null && isset($index[$owner]) ? self::memberType($owner, $call->name, 'relations', $index) : null;

        if ($related !== null) {
            return $related;
        }

        if (! $call->name instanceof Node\Identifier) {
            return null;
        }

        $name = $call->name->toString();
        $query = self::queryModelOf($call->var, $index);
        $isStep = $query !== null && (self::isQueryStep($name) || self::hasScope($index, $query, $name));

        if ($isStep) {
            return $query;
        }

        return null;
    }

    /**
     * The model a variable queries: the one its @param doc comment names, such as Builder<InboxMember> or
     * Builder<self>, or the one the query it is given once reads.
     *
     * @param  Node  $at
     * @param  string  $name
     * @param  array<string, TypeEntry>  $index
     * @return string|null
     */
    private static function variableQueryModelOf(Node $at, string $name, array $index): string|null
    {
        $function = self::enclosing($at, Node\FunctionLike::class);

        if ($function === null) {
            return null;
        }

        foreach ($function->getParams() as $parameter) {
            if (self::isVariableNamed($parameter->var, $name)) {
                return self::documentedModelOf($function, $name);
            }
        }

        $given = new NodeFinder()->find(
            $function->getStmts() ?? [],
            static fn (Node $node) => $node instanceof Node\Expr\Assign && self::isVariableNamed($node->var, $name),
        );

        if (count($given) === 1 && $given[0] instanceof Node\Expr\Assign) {
            return self::queryModelOf($given[0]->expr, $index);
        }

        return null;
    }

    /**
     * The model the function's @param line gives the parameter's query or relation, as Builder<Model>; self and static
     * read as the class written around it.
     */
    private static function documentedModelOf(Node\FunctionLike $function, string $name): string|null
    {
        $comment = $function->getDocComment();

        if ($comment === null) {
            return null;
        }

        $documentation = $comment->getText();
        $pattern = '/@param\s+\\\\?[\\\\\w]+<([\\\\\w]+)[,>][^\n]*?\$'.preg_quote($name, '/').'\b/';

        if (preg_match($pattern, $documentation, $match) !== 1) {
            return null;
        }

        if (in_array(strtolower($match[1]), ['self', 'static'], true)) {
            return self::enclosingClass($function);
        }

        $namespace = self::enclosing($function, Node\Stmt\Namespace_::class);
        $imports = $namespace === null ? [] : self::importsOf([$namespace]);
        $namespaceName = Option::fromValue($namespace?->name)->map(self::nameText(...));

        return self::documentClassName($match[1], $imports, $namespaceName);
    }

    /**
     * Whether a type of the model, or one above it, declares a scope called by the name.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  string  $model
     * @param  string  $name
     * @return bool
     */
    private static function hasScope(array $index, string $model, string $name): bool
    {
        foreach ([
            $model,
            ...self::ancestorsOf($index, $model),
        ] as $type) {
            if (in_array($name, $index[$type]['scopes'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method is a step of the builder that gives back the query it is called on.
     */
    private static function isQueryStep(string $name): bool
    {
        foreach (self::QUERY_STEPS as $word) {
            if (str_starts_with($name, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the class is one of Eloquent's queries or relations.
     */
    private static function isQueryType(string $type): bool
    {
        foreach (self::QUERY_TYPES as $prefix) {
            if (str_starts_with($type, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a static call reaches the class or one of its descendants: by the class it names, or by self, static or
     * parent inside one of them.
     *
     * @param  Node\Expr\StaticCall  $call
     * @param  array<string, true>  $family
     * @return bool
     */
    private static function doesStaticCallReach(Node\Expr\StaticCall $call, array $family): bool
    {
        if (! $call->class instanceof Node\Name) {
            return false;
        }

        if (in_array($call->class->toLowerString(), ['self', 'static', 'parent'], true)) {
            return self::isDeclaredIn($call, $family);
        }

        return isset($family[self::fullName($call->class)]);
    }

    /**
     * Whether the static call calls a constructor, such as parent::__construct(...).
     */
    private static function isConstructorCall(Node\Expr\StaticCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toLowerString() === '__construct';
    }

    /**
     * The named arguments of a new, an attribute or a constructor call that pass the old name.
     *
     * @param  Node\Expr\New_|Node\Attribute|Node\Expr\StaticCall  $node
     * @param  string  $old
     * @param  string  $new
     * @return list<array{int, int, string}>
     */
    private static function namedArgumentSites(Node\Expr\New_|Node\Attribute|Node\Expr\StaticCall $node, string $old, string $new): array
    {
        $sites = [];

        foreach ($node->args as $argument) {
            if ($argument instanceof Node\Arg && $argument->name?->toString() === $old) {
                $sites[] = [
                    $argument->name->getStartFilePos(),
                    $argument->name->getEndFilePos(),
                    $new,
                ];
            }
        }

        return $sites;
    }

    /**
     * Whether the node is the variable of that name.
     */
    private static function isVariableNamed(Node $node, string $name): bool
    {
        return $node instanceof Node\Expr\Variable && $node->name === $name;
    }

    /**
     * A promoted constructor parameter is also a variable in its constructor: the parameter, its uses there and its
     * docblock line follow the property.
     *
     * @param  list<Node>  $statements
     * @param  string  $old
     * @param  string  $new
     * @param  array<string, true>  $family
     * @return list<array{int, int, string}>
     */
    private static function promotedVariableSites(array $statements, string $old, string $new, array $family): array
    {
        $sites = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($statements, Node\Stmt\ClassMethod::class) as $method) {
            if ($method->name->toLowerString() !== '__construct' || ! self::isDeclaredIn($method, $family)) {
                continue;
            }

            $promoted = array_filter(
                $method->params,
                static fn (Node\Param $parameter) => PromotedParameterReader::isPromoted($parameter) && RelationApiWriter::parameterName($parameter) === $old,
            );

            if ($promoted === []) {
                continue;
            }

            foreach ($finder->find($method, self::isVariableNamed(?, $old)) as $variable) {
                $sites[] = [
                    $variable->getStartFilePos(),
                    $variable->getEndFilePos(),
                    '$'.$new,
                ];
            }

            array_push($sites, ...self::documentSites($method->getDocComment(), $old, $new));
        }

        return $sites;
    }

    /**
     * The edits renaming a variable and its closure uses and @param lines.
     *
     * @param  array<string, array{statements: list<Node>}>  $files
     * @param  string  $old
     * @param  string  $new
     * @param  int  $line
     * @return array<string, list<array{int, int, string}>>
     */
    private static function variableEdits(array $files, string $old, string $new, int $line): array
    {
        $edits = [];
        $finder = new NodeFinder();

        foreach ($files as $path => $file) {
            $found = [];
            $statements = $line > 0 ? self::parameterScope($file['statements'], $path, $line, $old) : $file['statements'];

            foreach ($finder->find($statements, self::isVariableNamed(?, $old)) as $variable) {
                $found[] = [
                    $variable->getStartFilePos(),
                    $variable->getEndFilePos(),
                    '$'.$new,
                ];
            }

            foreach ($finder->find(
                $statements,
                static fn (Node $node) => $node instanceof Node\FunctionLike,
            ) as $function) {
                array_push($found, ...self::documentSites($function->getDocComment(), $old, $new));
            }

            if ($found !== []) {
                $edits[$path] = $found;
            }
        }

        return $edits;
    }

    /**
     * The function, method or closure whose parameter of that name stands on the line, innermost first; a promoted
     * property is renamed as a property, never here.
     *
     * @param  list<Node>  $statements
     * @param  string  $path
     * @param  int  $line
     * @param  string  $parameter
     * @return list<Node>
     */
    private static function parameterScope(array $statements, string $path, int $line, string $parameter): array
    {
        $finder = new NodeFinder();

        $functions = $finder->find(
            $statements,
            static fn (Node $node) => $node instanceof Node\FunctionLike && array_any(
                $node->getParams(),
                static fn (Node\Param $candidate) => self::isVariableNamed($candidate->var, $parameter) && $candidate->getStartLine() === $line && $candidate->flags === 0,
            ),
        );

        $innermost = array_find(
            $functions,
            static fn (Node $function) => array_all($functions, static fn (Node $other) => $other === $function || $other->getStartFilePos() <= $function->getStartFilePos()),
        );

        if (! $innermost instanceof Node\FunctionLike) {
            throw self::parameterMissing($path, $line, $parameter);
        }

        return [
            $innermost,
        ];
    }

    /**
     * The $old mentions of a doc comment, such as its @param line.
     *
     * @param  Doc|null  $documentation
     * @param  string  $old
     * @param  string  $new
     * @return list<array{int, int, string}>
     */
    private static function documentSites(Doc|null $documentation, string $old, string $new): array
    {
        if ($documentation === null) {
            return [];
        }

        preg_match_all('/\$'.preg_quote($old, '/').'\b/', $documentation->getText(), $matches, PREG_OFFSET_CAPTURE);

        return array_map(
            static fn (array $match) => [
                $documentation->getStartFilePos() + $match[1],
                $documentation->getStartFilePos() + $match[1] + strlen($match[0]) - 1,
                '$'.$new,
            ],
            $matches[0],
        );
    }

    /**
     * The class, interface or trait a declaration sits in, the code around it names; none inside an anonymous class or
     * outside any class.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private static function declaringType(Node $node): Option
    {
        return Option::fromValue(self::enclosingClass($node));
    }

    /**
     * Whether the declaration sits in a class of the family.
     *
     * @param  Node  $node
     * @param  array<string, true>  $family
     * @return bool
     */
    private static function isDeclaredIn(Node $node, array $family): bool
    {
        return self::isTypeOf(self::enclosingClass($node), $family);
    }

    /**
     * Whether the type is known and one of the family.
     *
     * @param  string|null  $type
     * @param  array<string, true>  $family
     * @return bool
     */
    private static function isTypeOf(string|null $type, array $family): bool
    {
        return $type !== null && isset($family[$type]);
    }

    /**
     * Lines whose string literals spell the old name and are not renamed, for a user to check; a migration may name what
     * came before, so it is left out.
     *
     * @param  array<string, list<Node>>  $named  the nodes carrying the old name, by file
     * @param  string  $old
     * @param  array<string, list<array{int, int, string}>>  $edits
     * @return list<string>
     */
    private static function stringsSpelling(array $named, string $old, array $edits): array
    {
        $lines = [];

        foreach ($named as $path => $nodes) {
            $renamed = array_column($edits[$path] ?? [], 0);

            foreach ($nodes as $node) {
                $isSpelled = $node instanceof Node\Scalar\String_
                    && $node->value === $old
                    && ! in_array($node->getStartFilePos(), $renamed, true);

                if ($isSpelled && ! str_contains($path, '/migrations/')) {
                    $lines[] = "{$path}:{$node->getStartLine()}";
                }
            }
        }

        return $lines;
    }

    /**
     * The functions, methods and closures of the files that take a parameter of the name, which is no promoted property.
     *
     * @param  array<string, array{statements: list<Node>}>  $files
     * @param  string  $name
     * @return list<Node\FunctionLike>
     */
    private static function functionsTaking(array $files, string $name): array
    {
        $functions = [];
        $finder = new NodeFinder();

        foreach ($files as $file) {
            foreach ($finder->findInstanceOf($file['statements'], Node\FunctionLike::class) as $function) {
                foreach ($function->getParams() as $parameter) {
                    if (self::isVariableNamed($parameter->var, $name) && $parameter->flags === 0) {
                        $functions[] = $function;
                    }
                }
            }
        }

        return $functions;
    }

    /**
     * The named arguments that pass a parameter of the functions by its old name, at every call tied to one of them,
     * and each call by a method's name whose receiver the code does not tie to a class, left to check.
     *
     * @param  array<string, list<Node>>  $nodesByFile  the nodes carrying the old name, by file
     * @param  list<Node>  $functions
     * @param  string  $old
     * @param  string  $new
     * @param  array<string, TypeEntry>  $index
     * @return array{edits: array<string, list<array{int, int, string}>>, unresolved: list<string>}
     */
    private static function namedArgumentEdits(array $nodesByFile, array $functions, string $old, string $new, array $index): array
    {
        $edits = [];
        $unresolved = [];

        foreach ($nodesByFile as $path => $nodes) {
            foreach ($nodes as $node) {
                $argumentName = self::argumentNameOf($node, $old);
                $ties = $argumentName === null ? [] : array_map(self::callTie($node, ?, $index), $functions);

                if ($argumentName !== null && in_array(self::IN_FAMILY, $ties, true)) {
                    $edits[$path][] = [
                        $argumentName->getStartFilePos(),
                        $argumentName->getEndFilePos(),
                        $new,
                    ];
                } elseif (in_array(self::UNKNOWN, $ties, true)) {
                    $unresolved[] = $path.':'.$node->getStartLine();
                }
            }
        }

        return [
            'edits' => $edits,
            'unresolved' => array_values(array_unique($unresolved)),
        ];
    }

    /**
     * The name of the argument a call or an attribute passes a value by, when it is the name; null for any other node.
     *
     * @param  Node  $node
     * @param  string  $name
     * @return Node\Identifier|null
     */
    private static function argumentNameOf(Node $node, string $name): Node\Identifier|null
    {
        foreach (self::argumentsOf($node) as $argument) {
            if ($argument->name !== null && $argument->name->toString() === $name) {
                return $argument->name;
            }
        }

        return null;
    }

    /**
     * The arguments of a call or an attribute; none for any other node, and for a call that leaves a placeholder.
     *
     * @param  Node  $node
     * @return array<Node\Arg>
     */
    private static function argumentsOf(Node $node): array
    {
        return match (true) {
            $node instanceof Node\Expr\CallLike && ! $node->isPartialFunctionApplication() => $node->getArgs(),
            $node instanceof Node\Attribute => $node->args,
            default => [],
        };
    }

    /**
     * Where a call or an attribute lies for the function: in its family when it reaches it, unknown when it calls a
     * method of its name on a receiver the code does not tie to a class, elsewhere otherwise.
     *
     * @param  Node  $call
     * @param  Node  $function
     * @param  array<string, TypeEntry>  $index
     * @return string
     */
    private static function callTie(Node $call, Node $function, array $index): string
    {
        $isConstructor = $function instanceof Node\Stmt\ClassMethod && $function->name->toLowerString() === '__construct';

        return match (true) {
            $function instanceof Node\Stmt\Function_ => self::functionTie($call, $function->name->toString()),
            $isConstructor => self::constructorTie($call, $index, self::declaringType($function)),
            $function instanceof Node\Stmt\ClassMethod => self::methodTie($call, $function, $index),
            default => self::ELSEWHERE,
        };
    }

    /**
     * Where a call lies for a function of the name: in its family when it calls the function.
     */
    private static function functionTie(Node $call, string $name): string
    {
        $isCall = $call instanceof Node\Expr\FuncCall && $call->name instanceof Node\Name && $call->name->getLast() === $name;

        if ($isCall) {
            return self::IN_FAMILY;
        }

        return self::ELSEWHERE;
    }

    /**
     * Where a new, an attribute or parent::__construct lies for the constructor of the class: in its family when it
     * builds the class or a class below it that keeps the constructor, unknown for a new of a class the code holds in
     * a value.
     *
     * @param  Node  $call
     * @param  array<string, TypeEntry>  $index
     * @param  Option<string>  $class  none for an anonymous class
     * @return string
     */
    private static function constructorTie(Node $call, array $index, Option $class = new None()): string
    {
        $keepers = $class->map(self::constructorKeepersOf($index, ?))->getOrElse([]);
        $builders = array_fill_keys($keepers, true);
        $enclosing = self::enclosingClass($call);
        $parent = $enclosing === null ? null : ($index[$enclosing]['parent'] ?? null);

        $built = match (true) {
            $call instanceof Node\Expr\New_ && $call->class instanceof Node\Name => self::staticClass($call->class),
            $call instanceof Node\Expr\New_ && $call->class instanceof Node\Expr => self::UNKNOWN,
            $call instanceof Node\Attribute => self::fullName($call->name),
            $call instanceof Node\Expr\StaticCall && self::isConstructorCall($call) && $call->class instanceof Node\Name
                && $call->class->toLowerString() === 'parent' => $parent,
            default => null,
        };

        return match (true) {
            $built === self::UNKNOWN => self::UNKNOWN,
            self::isBuiltIn($built, $builders, $class) => self::IN_FAMILY,
            default => self::ELSEWHERE,
        };
    }

    /**
     * Whether the call builds a class that keeps the constructor; a call that names no class built reaches the
     * constructor of an anonymous class.
     *
     * @param  string|null  $built
     * @param  array<string, true>  $builders
     * @param  Option<string>  $class
     * @return bool
     */
    private static function isBuiltIn(string|null $built, array $builders, Option $class = new None()): bool
    {
        if ($built === null) {
            return $class->isEmpty();
        }

        return isset($builders[$built]);
    }

    /**
     * The class and each class below it that declares no constructor of its own, so a new of it reaches the class's.
     *
     * @param  array<string, TypeEntry>  $index
     * @param  string  $class
     * @return list<string>
     */
    private static function constructorKeepersOf(array $index, string $class): array
    {
        $keepers = [$class];

        for ($at = 0; $at < count($keepers); $at++) {
            foreach ($index as $other => $entry) {
                $keepsConstructor = ! in_array('__construct', $entry['method'], true);

                if ($entry['parent'] === $keepers[$at] && $keepsConstructor && ! in_array($other, $keepers, true)) {
                    $keepers[] = $other;
                }
            }
        }

        return $keepers;
    }

    /**
     * Where a call lies for a method: in its family when it calls the method by its name on a receiver of the method's
     * family, or a static method on a class that reaches it; unknown when the receiver is not tied to a class.
     *
     * @param  Node  $call
     * @param  Node\Stmt\ClassMethod  $method
     * @param  array<string, TypeEntry>  $index
     * @return string
     */
    private static function methodTie(Node $call, Node\Stmt\ClassMethod $method, array $index): string
    {
        $name = $method->name->toString();

        $isNamed = ($call instanceof Node\Expr\MethodCall || $call instanceof Node\Expr\NullsafeMethodCall || $call instanceof Node\Expr\StaticCall)
            && $call->name instanceof Node\Identifier
            && $call->name->toString() === $name;

        if (! $isNamed) {
            return self::ELSEWHERE;
        }

        foreach (self::declaringType($method) as $class) {
            $members = $method->isStatic() ? self::descendantsOf($index, $class) : self::familyOf($index, $class, 'method', $name);
            $family = array_fill_keys($members, true);

            return match (true) {
                $call instanceof Node\Expr\StaticCall && $call->class instanceof Node\Expr => self::UNKNOWN,
                $call instanceof Node\Expr\StaticCall => self::doesStaticCallReach($call, $family) ? self::IN_FAMILY : self::ELSEWHERE,
                default => self::receiverIn(self::receiverType($call->var, $index), $family),
            };
        }

        return match (true) {
            $call instanceof Node\Expr\StaticCall && $call->class instanceof Node\Expr => self::UNKNOWN,
            $call instanceof Node\Expr\StaticCall => self::isSelfCallInAnonymousClass($call) ? self::IN_FAMILY : self::ELSEWHERE,
            self::receiverType($call->var, $index) === null => self::UNKNOWN,
            default => self::ELSEWHERE,
        };
    }

    /**
     * Whether a static call names the class it is written in, by self, static or parent, inside an anonymous class or
     * outside any class, so it reaches a method of an anonymous class.
     */
    private static function isSelfCallInAnonymousClass(Node\Expr\StaticCall $call): bool
    {
        $isSelfClass = $call->class instanceof Node\Name && in_array($call->class->toLowerString(), [
            'self',
            'static',
            'parent',
        ], true);

        return $isSelfClass && self::declaringType($call)->isEmpty();
    }

    /**
     * Every node of the files by the name it carries, in one walk: a member's name, a named argument's, a parameter's or a
     * string's value.
     *
     * @param  array<string, array{statements: list<Node>}>  $files
     * @return array<string, array<string, list<Node>>>
     */
    private static function nameIndex(array $files): array
    {
        $index = [];
        $finder = new NodeFinder();

        foreach ($files as $path => $file) {
            foreach ($finder->find($file['statements'], static fn (Node $node) => true) as $node) {
                foreach (self::namesCarriedBy($node) as $name) {
                    $index[$name][$path][] = $node;
                }
            }
        }

        return $index;
    }

    /**
     * @param  Node  $node
     * @return list<string>
     */
    private static function namesCarriedBy(Node $node): array
    {
        $name = property_exists($node, 'name') ? $node->name : null;
        $arguments = self::argumentsOf($node);
        $argumentNames = array_filter(array_map(static fn (Node\Arg $argument) => $argument->name?->toString(), $arguments));

        $declaredNames = match (true) {
            $node instanceof Node\Scalar\String_ => [$node->value],
            $node instanceof Node\Param && $node->var instanceof Node\Expr\Variable && is_string($node->var->name) => [$node->var->name],
            $name instanceof Node\Identifier => [$name->toString()],
            $name instanceof Node\Name => [$name->getLast()],
            default => [],
        };

        return array_values(array_unique([...$declaredNames, ...$argumentNames]));
    }
}

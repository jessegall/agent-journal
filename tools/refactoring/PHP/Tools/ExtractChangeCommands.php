<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Command;
use App\Deprecated\Models\Support\Contracts\RootModel;
use Generator;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\ChangeCommandSource;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what CommandStepsTest finds: a handler that makes a model change by a direct call in handle() yields the one
 * command that makes it, the reaching command that does nothing else, or a child command written for it. What it
 * cannot shape, such as a change made in a private method or a service, is listed on stderr for a hand fix.
 *
 * @phpstan-import-type GraphFact from CallGraphScan
 */
final class ExtractChangeCommands extends RefactorTool
{
    /**
     * The command each fixable call yields, by handler class and change: its class and how its arguments are filled.
     *
     * @var array<string, array<string, array{command: string, arguments: list<string>}>>
     */
    private array $yieldsByHandler = [];

    /**
     * The methods each method calls.
     *
     * @var array<string, list<string>>
     */
    private array $calls = [];

    /**
     * The lines of each call, by calling method and called method.
     *
     * @var array<string, array<string, list<int>>>
     */
    private array $lines = [];

    /**
     * @var array<string, true>
     */
    private array $changes = [];

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->planAndWriteCommands(...),
            $this->yieldCommands(...),
            DropUnusedImports::class,
        ];
    }

    // ----------[ Planning ]----------

    /**
     * Works out, for every change two commands reach, which command each direct caller yields, and writes the child
     * commands that are missing.
     */
    private function planAndWriteCommands(CodebaseTree $tree): void
    {
        $entries = $this->readGraph();
        $reachedByEntry = [];

        foreach ($entries as $entry) {
            $reachedByEntry[$entry] = $this->changesReachedFrom($entry, null);
        }

        foreach (array_keys($this->changes) as $change) {
            $reached = array_filter($reachedByEntry, static fn (array $changes) => isset($changes[$change]));
            $reaching = array_keys($reached);

            if (count($reaching) > 1) {
                $this->planChange($tree, $change, $reaching, $reachedByEntry);
            }
        }
    }

    /**
     * Reads the call graph the architecture walk keeps; answers the handlers' entries.
     *
     * @return list<string>
     */
    private function readGraph(): array
    {
        $folders = [
            app_path(),
            ...DomainFileReader::domainCode(),
        ];
        $entries = [];

        foreach (ArchitectureTester::findings(CallGraphScan::class, $folders) as $fact) {
            match ($fact['kind']) {
                'edge' => $this->addEdge($fact),
                'change' => $this->changes[$fact['from']] = true,
                'entry' => $entries[] = $fact['from'],
            };
        }

        return $entries;
    }

    /**
     * @param  GraphFact  $fact
     */
    private function addEdge(array $fact): void
    {
        $this->calls[$fact['from']][] = $fact['to'];
        $this->lines[$fact['from']][$fact['to']][] = $fact['line'];
    }

    /**
     * @param  list<string>  $reaching
     * @param  array<string, array<string, true>>  $reachedByEntry
     */
    private function planChange(CodebaseTree $tree, string $change, array $reaching, array $reachedByEntry): void
    {
        [$model, $method] = explode('::', $change);

        if (new ReflectionMethod($model, $method)->isStatic()) {
            self::note("{$change} is a constructor, which a parent's command makes");

            return;
        }

        $insideChange = $this->changesReachedFrom($change, null);
        $owner = null;

        foreach ($reaching as $entry) {
            if (array_diff_key($reachedByEntry[$entry], $insideChange) === []) {
                $owner = $entry;
            }
        }

        $callers = array_values(array_filter(
            $reaching,
            fn (string $entry) => $entry !== $owner && $this->callsDirectlyOnly($entry, $change),
        ));

        foreach (array_diff($reaching, $callers, [$owner]) as $entry) {
            self::note(explode('::', $entry)[0]." reaches {$change} through more than a direct call in handle()");
        }

        if ($callers === []) {
            return;
        }

        $command = $owner === null ? $this->newCommandFor($tree, $change, $reaching) : self::commandClassOf($owner);
        $arguments = match (true) {
            $command === null => null,
            $owner === null => self::argumentsInOrder($change),
            default => self::argumentsFor($command, $change),
        };

        if ($command === null || $arguments === null) {
            self::note("no command to yield for {$change}");

            return;
        }

        foreach ($callers as $entry) {
            $this->yieldsByHandler[explode('::', $entry)[0]][$change] = [
                'command' => $command,
                'arguments' => $arguments,
            ];
        }
    }

    /**
     * Whether the entry reaches the change only through a direct call in handle(), which a yield can replace.
     */
    private function callsDirectlyOnly(string $entry, string $change): bool
    {
        return in_array($change, $this->calls[$entry] ?? [], true)
            && ! isset($this->changesReachedFrom($entry, $change)[$change]);
    }

    /**
     * The changes the method reaches, leaving out a direct call to the change named, which a yield replaces.
     *
     * @return array<string, true>
     */
    private function changesReachedFrom(string $start, string|null $skippedDirectCall): array
    {
        $reached = [];
        $pending = array_values(array_filter(
            $this->calls[$start] ?? [],
            static fn (string $callee) => $callee !== $skippedDirectCall,
        ));
        $seen = [$start => true];

        while ($pending !== []) {
            $method = array_pop($pending);

            if (isset($seen[$method])) {
                continue;
            }

            $seen[$method] = true;

            if (isset($this->changes[$method])) {
                $reached[$method] = true;
            }

            array_push($pending, ...($this->calls[$method] ?? []));
        }

        return $reached;
    }

    /**
     * The command class a handler's entry handles.
     */
    private static function commandClassOf(string $entry): string|null
    {
        $handler = explode('::', $entry)[0];
        $command = substr($handler, 0, -strlen('Handler')).'Command';

        if (class_exists($command)) {
            return $command;
        }

        return null;
    }

    /**
     * How a caller fills a command written for the change: the receiver's id, then each argument in order.
     *
     * @return list<string>
     */
    private static function argumentsInOrder(string $change): array
    {
        [$model, $method] = explode('::', $change);
        $arguments = ['@receiver->id'];

        foreach (new ReflectionMethod($model, $method)->getParameters() as $position => $parameter) {
            if (ChangeCommandSource::isNoTime($parameter)) {
                $arguments[] = "@argument:{$position}";
            }
        }

        return $arguments;
    }

    /**
     * How a caller fills the command from its call: the receiver's id, then each argument, matched to the command's
     * constructor by name; none when a parameter of the command matches nothing.
     *
     * @return list<string>|null
     */
    private static function argumentsFor(string $command, string $change): array|null
    {
        [$model, $method] = explode('::', $change);
        $parameterNames = array_map(
            static fn (ReflectionParameter $parameter) => $parameter->getName(),
            new ReflectionMethod($model, $method)->getParameters(),
        );
        $receiverId = lcfirst(class_basename($model)).'Id';
        $arguments = [];

        foreach (new ReflectionMethod($command, '__construct')->getParameters() as $parameter) {
            $name = $parameter->getName();
            $position = array_search($name, $parameterNames, true);

            $arguments[] = match (true) {
                $name === $receiverId || str_ends_with($receiverId, ucfirst($name)) => '@receiver->id',
                $position !== false => "@argument:{$position}",
                $parameter->isOptional() => null,
                default => false,
            };
        }

        if (in_array(false, $arguments, true)) {
            return null;
        }

        return array_values(array_filter($arguments, static fn (string|false|null $argument) => is_string($argument)));
    }

    // ----------[ New commands ]----------

    /**
     * Writes a child command and its handler that make the change on a root model; none when the model is a child or
     * the command name is taken.
     *
     * @param  list<string>  $reaching
     */
    private function newCommandFor(CodebaseTree $tree, string $change, array $reaching): string|null
    {
        [$model, $method] = explode('::', $change);
        $resolver = self::resolverOf($model);
        $changeMethod = new ReflectionMethod($model, $method);
        $returns = (string) $changeMethod->getReturnType();
        $hasModelParameter = array_any($changeMethod->getParameters(), self::isModelParameter(...));
        $isShapeKnown = in_array($returns, ['void', 'self', 'static'], true);

        if (! is_subclass_of($model, RootModel::class) || $resolver === null || $hasModelParameter || ! $isShapeKnown) {
            self::note("{$change} needs a command of its own that this tool cannot write");

            return null;
        }

        $name = self::commandNameOf($method, class_basename($model));
        $namespace = self::commandsNamespaceOf($model)."\\{$name}";
        $class = "{$namespace}\\{$name}Command";

        if (class_exists($class)) {
            self::note("{$change}: {$class} exists but makes more than this change");

            return null;
        }

        $scopes = $this->sharedScopesOf($tree, $reaching, $resolver);

        if ($scopes->isEmpty()) {
            self::note("{$change}: its callers read the record under different scopes");

            return null;
        }

        $folder = self::folderOf($namespace);
        $callers = implode(', ', array_map(self::callerNameOf(...), $reaching));
        $base = self::baseCommandOf($namespace);
        $scopeImports = self::namesIn($scopes->get());
        $handler = ChangeCommandSource::handlerFile(
            $namespace,
            $name,
            $model,
            $resolver,
            $changeMethod,
            $scopes->get(),
            $scopeImports,
        );
        $command = ChangeCommandSource::commandFile($namespace, $name, $model, $changeMethod, $callers, $base);

        $tree->addFile("{$folder}/{$name}Command.php", $command);
        $tree->addFile("{$folder}/{$name}Handler.php", $handler);

        return $class;
    }

    private static function callerNameOf(string $entry): string
    {
        return substr(class_basename(explode('::', $entry)[0]), 0, -strlen('Handler'));
    }

    /**
     * The command's name: the method's verb, the model, then the rest of the method (endTurn on AgentSession is
     * EndAgentSessionTurn).
     */
    private static function commandNameOf(string $method, string $model): string
    {
        $words = preg_split('/(?=[A-Z])/', $method, 2) ?: [$method];

        return ucfirst($words[0]).$model.($words[1] ?? '');
    }

    private static function isModelParameter(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        return $type instanceof ReflectionNamedType && ! $type->isBuiltin()
            && is_subclass_of($type->getName(), Model::class);
    }

    private static function resolverOf(string $model): string|null
    {
        $short = class_basename($model).'Resolver';

        foreach (get_declared_classes() as $class) {
            if (str_ends_with($class, "\\{$short}")) {
                return $class;
            }
        }

        $candidates = [
            ...DomainFileReader::pathsMatching(base_path("app/Resolvers/*/{$short}.php")),
            ...DomainFileReader::pathsMatching(base_path("domain/*/src/Resolvers/{$short}.php")),
        ];

        if ($candidates === []) {
            return null;
        }

        return self::classOfFile($candidates[0]);
    }

    /**
     * The class a file holds, from its place under app or a domain's src, as the autoloader maps it.
     */
    private static function classOfFile(string $path): string|null
    {
        $relative = substr($path, strlen(base_path()) + 1, -strlen('.php'));
        $folders = explode('/', $relative);
        $isDomain = str_starts_with($relative, 'domain/');
        $class = $isDomain
            ? 'Domain\\'.$folders[1].'\\'.implode('\\', array_slice($folders, 3))
            : 'App\\'.implode('\\', array_slice($folders, 1));

        if (class_exists($class)) {
            return $class;
        }

        return null;
    }

    private static function commandsNamespaceOf(string $model): string
    {
        return preg_replace('/\\\\Models\\\\.*$/', '\\Commands', $model) ?? $model;
    }

    private static function folderOf(string $namespace): string
    {
        if (str_starts_with($namespace, 'App\\')) {
            return base_path('app/'.str_replace('\\', '/', substr($namespace, 4)));
        }

        [, $domain, $rest] = explode('\\', $namespace, 3);

        return base_path("domain/{$domain}/src/".str_replace('\\', '/', $rest));
    }

    /**
     * The base command its sibling commands extend, read from one of them.
     */
    private static function baseCommandOf(string $namespace): string
    {
        $parent = dirname(self::folderOf($namespace));

        foreach (DomainFileReader::pathsMatching("{$parent}/*/*Command.php") as $sibling) {
            $class = self::classOfFile($sibling);
            $base = $class === null ? false : get_parent_class($class);

            if (is_string($base)) {
                return $base;
            }
        }

        return Command::class;
    }

    // ----------[ Scopes ]----------

    /**
     * The Scoped attributes every caller puts on its resolver of the model, which the child keeps: an empty list when
     * none puts one, none when the callers disagree.
     *
     * @param  list<string>  $reaching
     * @return Option<list<Node\Attribute>>
     */
    private function sharedScopesOf(CodebaseTree $tree, array $reaching, string $resolver): Option
    {
        $found = array_map(
            fn (string $entry) => self::scopesOn($tree, explode('::', $entry)[0], $resolver),
            $reaching,
        );
        $printed = array_unique(array_map(self::printed(...), $found));

        if (count($printed) > 1) {
            return None::create();
        }

        return Some::create($found[0] ?? []);
    }

    /**
     * The Scoped attributes on the handler's constructor parameters of the resolver's type.
     *
     * @return list<Node\Attribute>
     */
    private static function scopesOn(CodebaseTree $tree, string $handler, string $resolver): array
    {
        $constructor = $tree->classDeclaration($handler)?->getMethod('__construct');
        $scopes = [];

        foreach ($constructor?->params ?? [] as $parameter) {
            $type = $parameter->type;
            $isOfResolver = $type instanceof Node\Name && CodebaseTree::resolvedNameOf($type) === $resolver;

            foreach ($isOfResolver ? $parameter->attrGroups : [] as $group) {
                array_push($scopes, ...array_filter($group->attrs, self::isScoped(...)));
            }
        }

        return $scopes;
    }

    private static function isScoped(Node\Attribute $attribute): bool
    {
        return $attribute->name->getLast() === 'Scoped';
    }

    /**
     * @param  list<Node\Attribute>  $attributes
     */
    private static function printed(array $attributes): string
    {
        $statements = array_map(static fn (Node\Attribute $attribute) => new Stmt\Expression(
            new Expr\New_($attribute->name, $attribute->args),
        ), $attributes);

        return new Standard()->prettyPrint($statements);
    }

    /**
     * The full names of the classes the attributes write, for the new handler to import.
     *
     * @param  list<Node\Attribute>  $attributes
     * @return list<string>
     */
    private static function namesIn(array $attributes): array
    {
        $names = [];

        foreach ($attributes as $attribute) {
            $found = TreeFile::findIn($attribute, static fn (Node $node) => $node instanceof Node\Name);

            foreach ($found as $name) {
                if (! $name->isSpecialClassName()) {
                    $names[] = CodebaseTree::resolvedNameOf($name);
                }
            }
        }

        return array_values(array_unique($names));
    }

    // ----------[ Editing ]----------

    /**
     * Makes each handler yield the commands its direct calls were replaced by.
     */
    private function yieldCommands(CodebaseTree $tree): void
    {
        foreach ($this->yieldsByHandler as $handler => $yields) {
            $file = $tree->declaringFileOf($handler);
            $class = $tree->classDeclaration($handler);
            $handle = $class instanceof Stmt\Class_ ? $class->getMethod('handle') : null;

            if ($file === null || $handle === null) {
                self::note("{$handler} has no handle() to yield from");

                continue;
            }

            $commands = $this->replaceCalls($handler, $handle, $yields);

            if ($commands === []) {
                continue;
            }

            $this->makeGenerator($handle, $commands);
            self::markAtomic($file, $class);
            self::importAll($file, $commands);
            $file->markChanged();
        }
    }

    /**
     * Turns each direct call of a change into a yield of its command; answers the commands yielded.
     *
     * @param  array<string, array{command: string, arguments: list<string>}>  $yields
     * @return list<string>
     */
    private function replaceCalls(string $handler, Stmt\ClassMethod $handle, array $yields): array
    {
        $commands = [];

        foreach ($yields as $change => $yield) {
            $method = explode('::', $change)[1];
            $lines = $this->lines["{$handler}::handle"][$change] ?? [];
            $statements = TreeFile::findIn(
                $handle->stmts ?? [],
                fn (Node $node) => self::isCallOn($node, $method, $lines),
            );

            foreach ($statements as $statement) {
                $call = $statement->expr;
                $arguments = self::argumentsOf($call, $yield['arguments']);
                $made = new Expr\New_(new Node\Name(class_basename($yield['command'])), $arguments);
                $statement->expr = new Expr\Yield_($made);
                $commands[] = $yield['command'];
            }
        }

        return $commands;
    }

    /**
     * Whether the node is a statement that calls the method on one of the lines.
     *
     * @param  list<int>  $lines
     */
    private static function isCallOn(Node $node, string $method, array $lines): bool
    {
        return $node instanceof Stmt\Expression
            && $node->expr instanceof Expr\MethodCall
            && $node->expr->name instanceof Node\Identifier
            && $node->expr->name->toString() === $method
            && in_array($node->expr->getStartLine(), $lines, true);
    }

    /**
     * The new command's arguments as nodes: the receiver's id, then the call's own arguments the plan names.
     *
     * @param  list<string>  $plan
     * @return list<Node\Arg>
     */
    private static function argumentsOf(Expr\MethodCall $call, array $plan): array
    {
        $arguments = [];

        foreach ($plan as $argument) {
            $arguments[] = $argument === '@receiver->id'
                ? new Node\Arg(new Expr\PropertyFetch($call->var, 'id'))
                : $call->args[(int) substr($argument, strlen('@argument:'))] ?? null;
        }

        return array_values(array_filter($arguments, static fn (mixed $argument) => $argument instanceof Node\Arg));
    }

    /**
     * Makes handle() a generator of the commands it now yields, keeping what it returns, and names them in its doc
     * comment.
     *
     * @param  list<string>  $commands
     */
    private function makeGenerator(Stmt\ClassMethod $handle, array $commands): void
    {
        $returned = self::returnedBy($handle);
        $yielded = array_values(array_unique(array_map(class_basename(...), $commands)));
        $text = $handle->getDocComment()?->getText() ?? "/**\n */";

        if ($returned !== 'Generator') {
            $handle->returnType = new Node\Name('Generator');
        }

        $document = DocumentationComment::withGeneratorReturn($text, $yielded, $returned);
        $handle->setDocComment(new Doc($document));
    }

    private static function returnedBy(Stmt\ClassMethod $handle): string
    {
        $type = $handle->returnType;

        return match (true) {
            $type === null => 'void',
            $type instanceof Node\Identifier, $type instanceof Node\Name => $type->toString(),
            default => new Standard()->prettyPrint([$type]),
        };
    }

    /**
     * Marks the handler Atomic when it is not, so it and the children it now yields commit or roll back together.
     */
    private static function markAtomic(TreeFile $file, Stmt\ClassLike $class): void
    {
        $isMarked = array_any($class->attrGroups, static fn (Node\AttributeGroup $group) => array_any(
            $group->attrs,
            static fn (Node\Attribute $attribute) => $attribute->name->getLast() === class_basename(Atomic::class),
        ));

        if (! $isMarked) {
            array_unshift($class->attrGroups, new Node\AttributeGroup([new Node\Attribute(new Node\Name('Atomic'))]));
        }
    }

    /**
     * @param  list<string>  $commands
     */
    private static function importAll(TreeFile $file, array $commands): void
    {
        $file->import(Generator::class);
        $file->import(Atomic::class);

        foreach (array_unique($commands) as $command) {
            $file->import($command);
        }
    }

    private static function note(string $message): void
    {
        fwrite(STDERR, "by hand: {$message}\n");
    }

    // ----------[ Tests ]----------

    /**
     * The tool reads the call graph of the whole project and edits only handlers of its tree that reach a change two
     * commands make; a handler with no change stays untouched, and a new command is named verb, model, then the rest.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a handler that makes no model change is left alone',
                        new ExtractChangeCommands(),
                        ['tests/Deprecated/Fixtures/RefactorTools/ExtractChangeCommands/CloseDeskHandler.php'],
                    ),
                ];
            }

            public function test_a_new_command_is_named_verb_then_model_then_the_rest_of_the_method(): void
            {
                $name = new ReflectionMethod(ExtractChangeCommands::class, 'commandNameOf')->invoke(null, 'endTurn', 'AgentSession');

                $this->assertSame('EndAgentSessionTurn', $name);
            }
        };
    }
}

<?php

declare(strict_types=1);

use App\Bus\Attributes\Atomic;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Models\Support\Contracts\RootModel;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use PhpParser\Builder\Param;
use PhpParser\BuilderFactory;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\MethodTypeReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tools\Refactoring\DocumentationComment;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Fixes the model changes CommandStepsTest finds: a handler that makes a change by a direct call in handle() yields
 * the one command that makes it, the reaching command that does nothing else, or a child command written for it.
 * What it cannot shape, such as a change made in a private method or a service, is listed for a hand fix.
 *
 *   php tools/refactoring/extract-change-commands.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

final class ChangeCommandExtractor extends RefactoringTool
{
    /**
     * The command each fixable call yields, by handler class and change: its class and its arguments as code.
     *
     * @var array<string, array<string, array{command: string, arguments: list<string>}>>
     */
    private array $yieldsByHandler = [];

    /**
     * @var array<string, list<string>>
     */
    private array $calls = [];

    /**
     * @var array<string, true>
     */
    private array $changes = [];

    public function __construct()
    {
        $folders = [
            app_path(),
            ...DomainFileReader::domainCode(),
        ];
        $entries = [];

        foreach (ScanCache::findings(new CallGraphScan(), DomainFileReader::in($folders)) as $fact) {
            match ($fact['kind']) {
                'edge' => $this->calls[$fact['from']][] = $fact['to'],
                'change' => $this->changes[$fact['from']] = true,
                'entry' => $entries[] = $fact['from'],
            };
        }

        $this->plan($entries);
    }

    protected function editsOf(ParsedFile $file): array
    {
        $class = new NodeFinder()->findFirstInstanceOf($file->statements, Stmt\Class_::class);
        $name = $class?->namespacedName?->toString();
        $yields = $name === null ? [] : $this->yieldsByHandler[$name] ?? [];
        $handle = $class?->getMethod('handle');

        if ($yields === [] || $handle === null) {
            return [];
        }

        $types = new MethodTypeReader($name, $handle);
        $edits = [];
        $commands = [];

        foreach (new NodeFinder()->findInstanceOf($handle->stmts ?? [], Stmt\Expression::class) as $statement) {
            $call = $statement->expr;

            if (! $call instanceof Expr\MethodCall) {
                continue;
            }

            $change = self::changeOf($call, $types);
            $yield = $change === null ? null : $yields[$change] ?? null;

            if ($yield === null) {
                continue;
            }

            $arguments = self::argumentsOf($call, $yield['arguments']);
            $made = new Expr\New_(new Node\Name(class_basename($yield['command'])), $arguments);
            $yielded = new Stmt\Expression(new Expr\Yield_($made));
            $edits[] = SourceEdit::replacing($statement, new Standard()->prettyPrint([$yielded]));
            $commands[] = $yield['command'];
        }

        if ($edits === []) {
            return [];
        }

        return [
            ...$edits,
            ...$this->generatorEdits($handle, $commands),
            ...self::atomicEdits($class),
            ...$this->importsOf($file, $commands),
        ];
    }

    /**
     * Marks the handler Atomic when it is not, so it and the children it now yields commit or roll back together.
     *
     * @return list<SourceEdit>
     */
    private static function atomicEdits(Stmt\Class_ $class): array
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (class_basename($attribute->name->toString()) === class_basename(Atomic::class)) {
                    return [];
                }
            }
        }

        $marked = new Node\AttributeGroup([new Node\Attribute(new Node\Name('Atomic'))]);
        $printed = new Standard()->prettyPrint([$marked]);

        return [SourceEdit::inserting($class->getStartFilePos(), "{$printed}\n")];
    }

    // ----------[ Planning ]----------

    /**
     * Works out, for every change two commands reach, which command each direct caller yields.
     *
     * @param  list<string>  $entries
     */
    private function plan(array $entries): void
    {
        $reachedByEntry = [];

        foreach ($entries as $entry) {
            $reachedByEntry[$entry] = $this->changesReachedFrom($entry, null);
        }

        foreach (array_keys($this->changes) as $change) {
            $reaching = array_keys(array_filter($reachedByEntry, static fn (array $reached) => isset($reached[$change])));

            if (count($reaching) > 1) {
                $this->planChange($change, $reaching, $reachedByEntry);
            }
        }
    }

    /**
     * @param  list<string>  $reaching
     * @param  array<string, array<string, true>>  $reachedByEntry
     */
    private function planChange(string $change, array $reaching, array $reachedByEntry): void
    {
        [$model, $method] = explode('::', $change);

        if (new ReflectionMethod($model, $method)->isStatic()) {
            echo "by hand: {$change} is a constructor, which a parent's command makes\n";

            return;
        }

        $insideChange = $this->changesReachedFrom($change, null);
        $owner = null;

        foreach ($reaching as $entry) {
            if (array_diff_key($reachedByEntry[$entry], $insideChange) === []) {
                $owner = $entry;
            }
        }

        $callers = array_values(array_filter($reaching, fn (string $entry) => $entry !== $owner && $this->callsDirectlyOnly($entry, $change)));

        foreach (array_diff($reaching, $callers, [$owner]) as $entry) {
            echo 'by hand: '.explode('::', $entry)[0]." reaches {$change} through more than a direct call in handle()\n";
        }

        if ($callers === []) {
            return;
        }

        $command = $owner === null ? $this->newCommandFor($change, $reaching) : self::commandClassOf($owner);
        $arguments = $command === null ? null : ($owner === null ? self::argumentsInOrder($change) : $this->argumentsFor($command, $change));

        if ($command === null || $arguments === null) {
            echo "by hand: no command to yield for {$change}\n";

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
        $pending = [];

        foreach ($this->calls[$start] ?? [] as $callee) {
            if ($callee !== $skippedDirectCall) {
                $pending[] = $callee;
            }
        }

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
     * Writes a child command and its handler that make the change on a root model; none when the model is a child or
     * the command name is taken.
     *
     * @param  list<string>  $reaching
     */
    private function newCommandFor(string $change, array $reaching): string|null
    {
        [$model, $method] = explode('::', $change);
        $resolver = self::resolverOf($model);
        $changeMethod = new ReflectionMethod($model, $method);
        $returns = (string) $changeMethod->getReturnType();
        $hasModelParameter = array_any($changeMethod->getParameters(), self::isModelParameter(...));

        if (! is_subclass_of($model, RootModel::class) || $resolver === null || $hasModelParameter || ! in_array($returns, [
            'void',
            'self',
            'static',
        ], true)) {
            echo "by hand: {$change} needs a command of its own that this tool cannot write\n";

            return null;
        }

        $name = self::commandNameOf($method, class_basename($model));
        $namespace = self::commandsNamespaceOf($model)."\\{$name}";
        $class = "{$namespace}\\{$name}Command";

        if (class_exists($class)) {
            echo "by hand: {$change}: {$class} exists but makes more than this change\n";

            return null;
        }

        $folder = self::folderOf($namespace);
        $callers = implode(', ', array_map(static fn (string $entry) => substr(class_basename(explode('::', $entry)[0]), 0, -7), $reaching));
        $scopes = self::sharedScopesOf($reaching, $resolver);

        if ($scopes->isEmpty()) {
            echo "by hand: {$change}: its callers read the record under different scopes\n";

            return null;
        }

        $handler = self::handlerCode($namespace, $name, $model, $resolver, $changeMethod, $scopes->get());
        $this->addNewFile("{$folder}/{$name}Command.php", self::commandCode($namespace, $name, $model, $changeMethod, $callers));
        $this->addNewFile("{$folder}/{$name}Handler.php", $handler);

        return $class;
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
            if (! self::isTime($parameter)) {
                $arguments[] = "@argument:{$position}";
            }
        }

        return $arguments;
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

    /**
     * How a caller fills the command from its call: the receiver's id, then each argument, matched to the command's
     * constructor by name; none when a parameter of the command matches nothing.
     *
     * @return list<string>|null
     */
    private function argumentsFor(string $command, string $change): array|null
    {
        [$model, $method] = explode('::', $change);
        $parameterNames = array_map(static fn (ReflectionParameter $parameter) => $parameter->getName(), new ReflectionMethod($model, $method)->getParameters());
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

    // ----------[ Editing ]----------

    private static function changeOf(Expr\MethodCall $call, MethodTypeReader $types): string|null
    {
        $receiver = $types->receiverOf($call);

        if ($receiver === null || MethodTypeReader::isList($receiver) || ! $call->name instanceof Node\Identifier) {
            return null;
        }

        $method = $call->name->toString();

        if (method_exists($receiver, $method)) {
            return new ReflectionMethod($receiver, $method)->getDeclaringClass()->getName()."::{$method}";
        }

        return null;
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
                : $call->args[(int) substr($argument, strlen('@argument:'))];
        }

        return array_values(array_filter($arguments, static fn (mixed $argument) => $argument instanceof Node\Arg));
    }

    /**
     * Makes handle() a generator of the commands it now yields, keeping what it returns, with its doc comment changed
     * through the doc parser.
     *
     * @param  list<string>  $commands
     * @return list<SourceEdit>
     */
    private function generatorEdits(Stmt\ClassMethod $handle, array $commands): array
    {
        $printer = new Standard();
        $returns = $handle->returnType === null ? 'void' : $printer->prettyPrint([$handle->returnType]);
        $yielded = array_values(array_unique(array_map(class_basename(...), $commands)));
        $comment = $handle->getDocComment();
        $edits = [];

        if ($returns !== 'Generator') {
            $generator = $printer->prettyPrint([new Node\Name('Generator')]);
            $edits[] = $handle->returnType === null
                ? SourceEdit::inserting($handle->params === [] ? $handle->name->getEndFilePos() + 3 : end($handle->params)->getEndFilePos() + 2, ": {$generator}")
                : SourceEdit::replacing($handle->returnType, $generator);
        }

        if ($comment === null) {
            $document = DocumentationComment::withGeneratorReturn("/**\n */", $yielded, $returns);
            $edits[] = SourceEdit::inserting($handle->getStartFilePos(), "{$document}\n    ");

            return $edits;
        }

        $document = DocumentationComment::withGeneratorReturn($comment->getText(), $yielded, $returns);
        $edits[] = SourceEdit::between($comment->getStartFilePos(), $comment->getEndFilePos() + 1, $document);

        return $edits;
    }

    /**
     * @param  list<string>  $commands
     * @return list<SourceEdit>
     */
    private function importsOf(ParsedFile $file, array $commands): array
    {
        $edits = [
            ...$this->importEdits($file, Generator::class),
            ...$this->importEdits($file, Atomic::class),
        ];

        foreach (array_unique($commands) as $command) {
            array_push($edits, ...$this->importEdits($file, $command));
        }

        return $edits;
    }

    // ----------[ New files ]----------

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
        $isDomain = str_starts_with($relative, 'domain/');
        $folders = explode('/', $relative);
        $class = $isDomain ? 'Domain\\'.$folders[1].'\\'.implode('\\', array_slice($folders, 3)) : 'App\\'.implode('\\', array_slice($folders, 1));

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
            $base = $class !== null && class_exists($class) ? get_parent_class($class) : false;

            if (is_string($base)) {
                return $base;
            }
        }

        return Command::class;
    }

    private static function commandCode(string $namespace, string $name, string $model, ReflectionMethod $change, string $callers): string
    {
        $factory = new BuilderFactory();
        $base = self::baseCommandOf($namespace);
        $receiverId = lcfirst(class_basename($model)).'Id';
        $constructor = $factory->method('__construct')->makePublic()
            ->addParam($factory->param($receiverId)->setType('string')->makePublic());

        foreach (array_filter($change->getParameters(), self::isNoTime(...)) as $parameter) {
            $constructor->addParam(self::parameterOf($factory, $parameter)->makePublic());
        }

        $document = DocumentationComment::of(self::sentenceOf($change, $model).". Only {$callers} run it.", [
            '@extends' => class_basename($base).'<void>',
        ]);
        $class = $factory->class("{$name}Command")->makeFinal()->makeReadonly()->extend(class_basename($base))
            ->setDocComment($document)->addStmt($constructor);

        return self::fileOf($factory->namespace($namespace)->addStmt($factory->use($base))->addStmt($class)->getNode());
    }

    /**
     * The Scoped attribute every caller puts on its resolver of the model, which the child keeps: an empty list when
     * none puts one, none when the callers disagree.
     *
     * @param  list<string>  $reaching
     * @return Option<list<Node\Attribute>>
     */
    private static function sharedScopesOf(array $reaching, string $resolver): Option
    {
        $found = array_map(static fn (string $entry) => self::scopesOn(explode('::', $entry)[0], $resolver), $reaching);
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
    private static function scopesOn(string $handler, string $resolver): array
    {
        $file = ParsedFile::fromPath((string) new ReflectionClass($handler)->getFileName());
        $constructor = new NodeFinder()->findFirst($file->statements, static fn (Node $node) => $node instanceof Stmt\ClassMethod
            && $node->name->toString() === '__construct');
        $scopes = [];

        foreach ($constructor instanceof Stmt\ClassMethod ? $constructor->params : [] as $parameter) {
            $isOfResolver = $parameter->type instanceof Node\Name && $parameter->type->toString() === $resolver;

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
        return new Standard()->prettyPrint(array_map(static fn (Node\Attribute $attribute) => new Stmt\Expression(
            new Expr\New_($attribute->name, $attribute->args),
        ), $attributes));
    }

    /**
     * @param  list<Node\Attribute>  $scopes
     */
    private static function handlerCode(string $namespace, string $name, string $model, string $resolver, ReflectionMethod $change, array $scopes): string
    {
        $factory = new BuilderFactory();
        $variable = lcfirst(class_basename($model));
        $resolverShort = class_basename($resolver);
        $arguments = array_map(self::argumentOf(...), $change->getParameters());
        $resolved = new Expr\MethodCall(new Expr\PropertyFetch(new Expr\Variable('this'), $variable), 'resolve');
        $resolverProperty = $factory->param($variable)->setType($resolverShort)->makePrivate()
            ->addAttribute($factory->attribute('Bind'))->addAttribute($factory->attribute('Lock'));

        foreach ($scopes as $scope) {
            $resolverProperty->addAttribute($scope);
        }
        $handle = $factory->method('handle')->makePublic()
            ->addParam($factory->param('command')->setType("{$name}Command"))->setReturnType('void')
            ->addStmt(new Expr\Assign(new Expr\Variable($variable), $resolved))
            ->addStmt(new Expr\MethodCall(new Expr\Variable($variable), $change->getName(), $arguments));
        $constructor = $factory->method('__construct')->makePublic()->addParam($resolverProperty)
            ->setDocComment(DocumentationComment::of('', ['@param' => "{$resolverShort}<".class_basename($model)."> \${$variable}"]));
        $class = $factory->class("{$name}Handler")->makeFinal()->makeReadonly()->implement('CommandHandler')
            ->setDocComment(DocumentationComment::of('Makes the one change of the '.self::wordsOf($model).' its command names.', []))
            ->addStmt($constructor)->addStmt($handle);
        $imports = [
            CommandHandler::class,
            $model,
            $resolver,
            Bind::class,
            Lock::class,
        ];
        $node = $factory->namespace($namespace);

        foreach ($imports as $import) {
            $node->addStmt($factory->use($import));
        }

        return self::fileOf($node->addStmt($class)->getNode());
    }

    /**
     * The file's code: the strict types line, then the namespace printed from its tree.
     */
    private static function fileOf(Node $namespace): string
    {
        $strictTypes = new Stmt\Declare_([new Node\DeclareItem('strict_types', new Node\Scalar\Int_(1))]);

        return new Standard()->prettyPrintFile([$strictTypes, $namespace])."\n";
    }

    /**
     * What the handler passes for a parameter of the change: the command's value, or now for a time, which a command
     * does not carry.
     */
    private static function argumentOf(ReflectionParameter $parameter): Node\Arg
    {
        if (self::isTime($parameter)) {
            return new Node\Arg(new Expr\StaticCall(new Node\Name\FullyQualified(CarbonImmutable::class), 'now'));
        }

        return new Node\Arg(new Expr\PropertyFetch(new Expr\Variable('command'), $parameter->getName()));
    }

    private static function isTime(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        return $type instanceof ReflectionNamedType && is_a($type->getName(), DateTimeInterface::class, true);
    }

    private static function isNoTime(ReflectionParameter $parameter): bool
    {
        return ! self::isTime($parameter);
    }

    private static function parameterOf(BuilderFactory $factory, ReflectionParameter $parameter): Param
    {
        $built = $factory->param($parameter->getName());
        $type = $parameter->getType();

        if ($type !== null) {
            $built->setType(self::typeCodeOf($type));
        }

        if ($parameter->isDefaultValueAvailable()) {
            $built->setDefault($parameter->getDefaultValue());
        }

        return $built;
    }

    /**
     * What the change does, from its name: "Ends the turn of one agent session" for endTurn on AgentSession.
     */
    private static function sentenceOf(ReflectionMethod $change, string $model): string
    {
        $words = explode(' ', Str::of($change->getName())->snake(' ')->toString());
        $verb = ucfirst(array_shift($words)).'s';
        $record = 'one '.self::wordsOf($model);

        if ($words === []) {
            return "{$verb} {$record}";
        }

        return "{$verb} the ".implode(' ', $words)." of {$record}";
    }

    private static function wordsOf(string $model): string
    {
        return Str::of(class_basename($model))->snake(' ')->toString();
    }

    private static function typeCodeOf(ReflectionType $type): string
    {
        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();
            $code = $type->isBuiltin() ? $name : '\\'.$name;

            if ($type->allowsNull() && $name !== 'mixed' && $name !== 'null') {
                return "{$code}|null";
            }

            return $code;
        }

        return (string) $type;
    }
}

exit(new ChangeCommandExtractor()->run($_SERVER['argv'] ?? []));

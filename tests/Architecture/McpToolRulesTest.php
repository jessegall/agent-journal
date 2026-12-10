<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Resources\JournalResource;
use App\Mcp\Tools\JournalReadTool;
use App\Mcp\Tools\JournalWriteTool;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\States\Contracts\Work\StackEditor;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Tool;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name as ParsedName;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\NamesUsed;
use Tests\Architecture\Support\NameUse;
use Tests\Fixtures\Mcp\DuplicateCommandTool;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A journal MCP tool or resource holds no logic of its own: it names no model, query builder,
 * database, transaction, event dispatcher or stack contract; a tool extends the journal's base and is named in
 * snake_case; and no schema asks for the caller's identity.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class McpToolRulesTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Names an Mcp class may not use; any Eloquent model is refused besides these.
     */
    private const array FORBIDDEN_NAMES = [
        'Illuminate\Database\Eloquent\Builder',
        'Illuminate\Database\Query\Builder',
        DB::class,
        DatabaseManager::class,
        ConnectionInterface::class,
        Dispatcher::class,
        Event::class,
        StackEditor::class,
        StackTransactionRunner::class,
    ];

    /**
     * The bases a tool may extend.
     */
    private const array TOOL_BASES = [JournalReadTool::class, JournalWriteTool::class];

    private const array IDENTITY_PROPERTIES = ['caller_agent_id', 'agent_id', 'session_id', 'actor'];

    private const string SNAKE_CASE = '/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/';

    private const string NOT_ONE_COMMAND = '%s must construct and return exactly one declared command.';

    private const string UNRELATED_WORK = '%s may only prepare command arguments.';

    public function test_mcp_classes_name_no_model_query_transaction_event_or_stack(): void
    {
        $uses = $this->forbiddenUsesIn($this->mcpFiles());

        $this->assertNoResults(array_map(fn (array $use) => implode(' uses ', $use), $uses));
    }

    public function test_every_tool_extends_a_journal_base_has_a_snake_case_name_and_requests_no_caller_identity(): void
    {
        // A tool is built the way an agent's call builds it, so its schema reads what that call binds.
        $this->journal->actAsAgentIds('agent', 'session');

        $this->assertNoResults($this->classViolationsIn($this->mcpFiles()));
    }

    public function test_a_tool_that_queries_a_model_is_named_with_its_class_and_line(): void
    {
        $this->assertSame(
            [
                ['tests/Fixtures/Mcp/Leaky/LeakyReadTool.php:8', 'App\Mcp\Models\RetainedPage'],
                ['tests/Fixtures/Mcp/Leaky/LeakyReadTool.php:21', 'App\Mcp\Models\RetainedPage'],
            ],
            $this->forbiddenUsesIn(DomainFileReader::in([base_path('tests/Fixtures/Mcp/Leaky')])),
        );
    }

    public function test_write_tools_only_construct_their_declared_command(): void
    {
        $violations = [];

        foreach (ArchitectureTester::findings(ClassesDeclared::class, $this->mcpFiles()) as $class) {
            $tool = Reflector::find($class)
                ->filter(fn (Reflector $type) => $type->isSubclassOf(JournalWriteTool::class));

            if ($tool->isDefined()) {
                $violations = [...$violations, ...$this->commandViolations($tool->get())];
            }
        }

        $this->assertNoResults($violations);
    }

    public function test_read_tools_declare_no_dispatches(): void
    {
        $declaring = [];

        foreach (ArchitectureTester::findings(ClassesDeclared::class, $this->mcpFiles()) as $class) {
            $tool = Reflector::find($class)
                ->filter(fn (Reflector $type) => $type->isSubclassOf(JournalReadTool::class));

            if ($tool->isDefined() && count($tool->get()->attributes(DispatchesCommand::class)) > 0) {
                $declaring[] = $class;
            }
        }

        $this->assertNoResults($declaring, 'A read tool sends no command, so it declares no Dispatches:');
    }

    public function test_the_command_rule_detects_two_commands_and_an_unrelated_call(): void
    {
        $this->assertSame([
            sprintf(self::NOT_ONE_COMMAND, DuplicateCommandTool::class.'::command'),
            sprintf(self::UNRELATED_WORK, DuplicateCommandTool::class.'::command'),
        ], $this->commandViolations(Reflector::of(DuplicateCommandTool::class)));
    }

    /**
     * @param  Reflector<object>  $type
     * @return list<string>
     */
    private function commandViolations(Reflector $type): array
    {
        if ($type->isAbstract()) {
            return [];
        }

        $method = $type->method('command');
        $this->assertTrue($method->fileName()->isDefined());
        $path = $method->fileName()->get();
        $nodes = ParsedFile::fromPath($path)->statements;
        $node = NodeIndex::findFirst(
            $nodes,
            fn (Node $node): bool => $node instanceof ClassMethod && $node->getStartLine() === $method->startLine(),
        );
        $this->assertInstanceOf(ClassMethod::class, $node);
        $this->assertIsArray($node->stmts);

        $declared = $type->attributes(DispatchesCommand::class);

        if (count($declared) !== 1) {
            return ["{$type->name()} must declare exactly one Dispatches."];
        }

        $command = $declared->first()->get()->command;
        $instantiations = NodeIndex::find($node->stmts, fn (Node $node): bool => $node instanceof Expr\New_
            && $node->class instanceof ParsedName
            && Reflector::find($node->class->toString())->filter(fn (Reflector $made) => $made->is(Command::class))
                ->isDefined());
        $returned = end($node->stmts);
        $subject = $type->name().'::command';
        $violations = [];

        if (count($instantiations) !== 1 || ! $returned instanceof Return_ || ! $returned->expr instanceof Expr\New_
            || ! $returned->expr->class instanceof ParsedName || $returned->expr->class->toString() !== $command) {
            $violations[] = sprintf(self::NOT_ONE_COMMAND, $subject);
        }

        if (NodeIndex::findFirst($node->stmts, $this->isUnrelatedCommandWork(...)) instanceof Node) {
            $violations[] = sprintf(self::UNRELATED_WORK, $subject);
        }

        return $violations;
    }

    /**
     * An enum case, or a Spatie value made from the tool's arguments whole, such as AgentDispatch::from($arguments).
     */
    private function isEnumOrValueFromArguments(Expr\StaticCall $call): bool
    {
        if (! $call->class instanceof ParsedName) {
            return false;
        }

        $type = Reflector::find($call->class->toString());
        $isEnum = $type->filter(fn (Reflector $found) => $found->isEnum())->isDefined();
        $isValue = $type->filter(fn (Reflector $found) => $found->isSubclassOf(BaseData::class))->isDefined();
        $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $argument = $call->getArgs()[0]->value ?? null;
        $isFromArguments = in_array($method, ['from', 'validateAndCreate'], true)
            && $argument instanceof Expr\Variable && $argument->name === 'arguments';

        return $isEnum || ($isValue && $isFromArguments);
    }

    private function isUnrelatedCommandWork(Node $node): bool
    {
        return match (true) {
            $node instanceof Expr\FuncCall,
            $node instanceof Expr\Include_,
            $node instanceof Expr\Eval_,
            $node instanceof Expr\NullsafeMethodCall,
            $node instanceof Expr\StaticPropertyFetch => true,
            $node instanceof Expr\Assign => ! $node->var instanceof Expr\Variable || $node->var->name === 'this',
            $node instanceof Expr\PropertyFetch => true,
            $node instanceof Expr\StaticCall => ! $this->isEnumOrValueFromArguments($node),
            $node instanceof Expr\MethodCall => ! $node->var instanceof Expr\Variable
                || ! in_array($node->var->name, ['arguments', 'this'], true),
            default => false,
        };
    }

    /**
     * Every PHP file under an Mcp folder of a Core area or a domain, and Core's own tools and resources.
     *
     * @return list<string>
     */
    private function mcpFiles(): array
    {
        $areaFolders = array_filter(
            DomainFileReader::foldersMatching(app_path('*/Mcp')),
            self::isOutsideResolvers(...),
        );
        $folders = [
            ...$areaFolders,
            ...(DomainFileReader::domainFolders('src/Mcp')),
            app_path('Mcp/Tools'),
            app_path('Mcp/Resources'),
        ];

        return DomainFileReader::in($folders);
    }

    /**
     * Whether the folder is an area's own MCP code, not the MCP area of the resolvers, which read records by design.
     */
    private static function isOutsideResolvers(string $folder): bool
    {
        return ! str_starts_with($folder, app_path('Resolvers').'/');
    }

    /**
     * Each place a file uses a name a tool may not, with that name.
     *
     * @param  list<string>  $files
     * @return list<array{string, string}>
     */
    private function forbiddenUsesIn(array $files): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsByFile(NamesUsed::class, $files) as $path => $uses) {
            foreach ($uses as $use) {
                if ($this->isForbidden($use)) {
                    $file = substr($path, strlen(base_path()) + 1);
                    $found["{$file}:{$use->line} {$use->name}"] = ["{$file}:{$use->line}", $use->name];
                }
            }
        }

        return array_values($found);
    }

    private function isForbidden(NameUse $use): bool
    {
        return in_array($use->name, self::FORBIDDEN_NAMES, true)
            || Reflector::factory()->isSubclassOf($use->name, Model::class);
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private function classViolationsIn(array $files): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsByFile(ClassesDeclared::class, $files) as $classes) {
            foreach ($classes as $class) {
                $type = Reflector::find($class);

                if ($type->isEmpty()) {
                    continue;
                }

                $declaration = $type->get();

                if ($declaration->isSubclassOf(Tool::class)) {
                    array_push($found, ...$this->toolViolations($declaration));
                }

                if (Reflector::factory()->isSubclassOf($class, Resource::class)
                    && ! Reflector::factory()->is($class, JournalResource::class)) {
                    $found[] = "{$class} does not extend JournalResource";
                }
            }
        }

        return $found;
    }

    /**
     * @param  Reflector<Tool>  $type
     * @return list<string>
     */
    private function toolViolations(Reflector $type): array
    {
        $class = $type->name();

        if ($type->isAbstract()) {
            return [];
        }

        $violations = array_any(
            self::TOOL_BASES,
            fn (string $base): bool => $type->isSubclassOf($base),
        ) ? [] : ["{$class} extends no journal tool base"];
        $name = $type->attributes(Name::class)->first()->map(fn (Name $declared) => $declared->value)->getOrElse('');

        if (preg_match(self::SNAKE_CASE, $name) !== 1) {
            $violations[] = "{$class} has no snake_case #[Name]";
        }

        foreach (array_intersect(
            array_keys($this->app->make($class)->schema(new JsonSchemaTypeFactory())),
            self::IDENTITY_PROPERTIES,
        ) as $property) {
            $violations[] = "{$class} asks for {$property}";
        }

        return $violations;
    }
}

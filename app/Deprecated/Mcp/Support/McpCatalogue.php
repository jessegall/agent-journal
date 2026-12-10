<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Agents\Contracts\Domains\JournalToolNameList;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Contracts\McpRegistration;
use App\Deprecated\Mcp\Contracts\OverviewContribution;
use App\Deprecated\Mcp\Exceptions\McpClassInvalid;
use App\Deprecated\Mcp\Exceptions\McpCommandMissing;
use App\Deprecated\Mcp\Exceptions\McpResourceUriTaken;
use App\Deprecated\Mcp\Exceptions\McpToolNameInvalid;
use App\Deprecated\Mcp\Exceptions\McpToolNameTaken;
use App\Deprecated\Mcp\Resources\JournalResource;
use App\Deprecated\Mcp\Tools\JournalTool;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use App\Deprecated\Sessions\Enums\TransportProfileType;
use App\Deprecated\Support\CommandRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;
use Laravel\Mcp\Server\Attributes\Name;
use PhpOption\Option;
use App\Deprecated\Mcp\Support\McpOffer;
use App\Deprecated\Mcp\Support\JobPermissionReader;

/**
 * Every MCP tool, resource and overview contribution class Core and the domains offer, checked as each is added: one
 * class per tool name and resource URI, snake_case tool names, and each profile's discovery budget. It holds class
 * names and their sizes only, never a tool built to answer a call.
 *
 * @deprecated
 */
final class McpCatalogue implements JournalToolNameList, McpRegistration
{
    private const string SNAKE_CASE = '/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/';

    /**
     * @var array<string, class-string<JournalTool>>
     */
    private array $tools = [];

    /**
     * @var array<string, class-string<JournalResource>>
     */
    private array $resources = [];

    /**
     * @var list<class-string<OverviewContribution>>
     */
    private array $overviewContributions = [];

    public function __construct(
        private readonly CommandRegistry $commands,
        private readonly ReflectorFactory $reflectors,
        private readonly Container $container,
    ) {}

    /**
     * @throws McpClassInvalid
     * @throws McpCommandMissing
     * @throws McpToolNameInvalid
     * @throws McpToolNameTaken
     */
    public function registerTool(string $className): void
    {
        if (! $this->reflectors->isSubclassOf($className, JournalTool::class)) {
            throw McpClassInvalid::for($className, JournalTool::class);
        }

        $name = $this->toolName($className);

        if ($this->hasTool($name)) {
            throw McpToolNameTaken::for($name, $this->tools[$name], $className);
        }

        $this->assertToolCommandDeclared($className);

        $this->tools[$name] = $className;
    }

    /**
     * @throws McpClassInvalid
     * @throws McpResourceUriTaken
     */
    public function registerResource(string $className): void
    {
        if (! $this->reflectors->isSubclassOf($className, JournalResource::class)) {
            throw McpClassInvalid::for($className, JournalResource::class);
        }

        $uri = $this->definitionOf($className)->uri();

        if ($this->hasResource($uri)) {
            throw McpResourceUriTaken::for($uri, $this->resources[$uri], $className);
        }

        $this->resources[$uri] = $className;
    }

    /**
     * @throws McpClassInvalid
     */
    public function registerOverviewContribution(string $className): void
    {
        if (! $this->reflectors->isSubclassOf($className, OverviewContribution::class)) {
            throw McpClassInvalid::for($className, OverviewContribution::class);
        }

        $this->overviewContributions[] = $className;
    }

    /**
     * @return list<class-string<JournalTool>>
     */
    public function toolClasses(): array
    {
        return array_values($this->tools);
    }

    /**
     * @return list<class-string<JournalResource>>
     */
    public function resourceClasses(): array
    {
        return array_values($this->resources);
    }

    /**
     * What the journal's server offers a start on the transport: every tool and resource on MCP, nothing on the CLI.
     */
    public function forTransport(TransportProfileType $transport): McpOffer
    {
        return match ($transport) {
            TransportProfileType::Mcp => new McpOffer($this->toolClasses(), $this->resourceClasses()),
            TransportProfileType::Cli => McpOffer::nothing(),
        };
    }

    /**
     * The names of every tool in the catalogue, in the order they were added.
     *
     * @return list<string>
     */
    public function toolNames(): array
    {
        return array_keys($this->tools);
    }

    /**
     * The name of the tool an agent sends the command with, whichever part of the journal registered it.
     *
     * @param  class-string  $command
     *
     * @throws McpCommandMissing
     */
    public function toolNameDispatching(string $command): string
    {
        $name = array_find_key(
            $this->tools,
            fn (string $class) => $this->dispatchesCommand($class, $command),
        );

        return $name ?? throw McpCommandMissing::withoutTool($command);
    }

    /**
     * @return list<string>
     */
    public function toolNamesFor(JobPermissionReader $permissions): array
    {
        $tools = array_filter(
            $this->tools,
            fn (string $class) => $permissions->allows($this->definitionOf($class)),
        );

        return array_keys($tools);
    }

    /**
     * @return list<class-string<OverviewContribution>>
     */
    public function overviewContributionClasses(): array
    {
        return $this->overviewContributions;
    }

    /**
     * The definitions of the tools a profile that lists these tool classes sees, every tool when it lists none.
     *
     * @param  list<class-string>|null  $classes
     * @return array<string, array<string, mixed>>
     */
    public function toolDefinitionsFor(array|null $classes = null): array
    {
        $definitions = [];

        foreach ($this->tools as $name => $className) {
            $tool = $this->schemaToolOf($className);

            if (! $this->isListed($tool, $classes)) {
                continue;
            }

            $definition = $tool->toArray();

            $definitions[$name] = [
                'name' => $definition['name'],
                'title' => $definition['title'],
                'inputSchema' => $definition['inputSchema'],
                'outputSchema' => $definition['outputSchema'] ?? null,
            ];
        }

        return $definitions;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function resourceDefinitions(): array
    {
        $definitions = [];

        foreach ($this->resources as $className) {
            $resource = $this->definitionOf($className);
            $definitions[$resource->uri()] = $resource->toArray();
        }

        return $definitions;
    }

    /**
     * The name a tool is called by, read from its #[Name] without building it.
     *
     * @param  class-string<JournalTool>  $className
     *
     * @throws McpToolNameInvalid
     */
    public function toolName(string $className): string
    {
        $declaration = $this->reflectors->make($className);

        if (! $declaration->hasAttribute(Name::class)) {
            throw McpToolNameInvalid::missing($className);
        }

        $name = $declaration->attribute(Name::class)->value;

        if (! $this->isToolName($name)) {
            throw McpToolNameInvalid::notSnakeCase($className, $name);
        }

        return $name;
    }

    /**
     * The class read for its published definition only, built without its constructor so no reader is resolved.
     *
     * @template T of JournalTool|JournalResource
     *
     * @param  class-string<T>  $className
     * @return T
     */
    private function definitionOf(string $className): JournalTool|JournalResource
    {
        return $this->reflectors->make($className)->newInstanceWithoutConstructor();
    }

    /**
     * The tool whose constructor runs only once its schema reads what it takes, such as the registered actor types;
     * each class it takes is built on its first use too, so nothing reads the request's agent outside a request.
     *
     * @param  class-string<JournalTool>  $className
     */
    private function schemaToolOf(string $className): JournalTool
    {
        return $this->reflectors->make($className)->newLazilyConstructed($this->constructLazily(...));
    }

    /**
     * Runs the object's constructor with its interfaces from the container and each class it takes as a lazy object.
     */
    private function constructLazily(object $object): void
    {
        $arguments = [];
        $constructor = $this->reflectors->make($object)->constructor()->get();

        foreach ($constructor->parameters() as $parameter) {
            $type = $parameter->type()->get()->className();
            $reflector = $this->reflectors->make($type);

            $arguments[] = $this->instanceOf($reflector, $type);
        }

        $constructor->invokeOn($object, ...$arguments);
    }

    /**
     * @param  Reflector<object>  $reflector
     * @param  class-string  $type
     */
    private function instanceOf(Reflector $reflector, string $type): mixed
    {
        if ($reflector->isInstantiable()) {
            return $reflector->newLazilyConstructed($this->constructLazily(...));
        }

        return $this->container->make($type);
    }

    /**
     * Whether the tool's write declaration dispatches the command.
     *
     * @param  class-string<JournalTool>  $class
     * @param  class-string  $command
     */
    private function dispatchesCommand(string $class, string $command): bool
    {
        return $this->definitionOf($class)->writeDeclaration()
            ->map(fn (DispatchesCommand $write) => $write->command === $command)
            ->getOrElse(false);
    }

    /**
     * Whether a profile listing these tool classes sees the tool: every tool when it lists none.
     *
     * @param  list<class-string>|null  $classes
     */
    private function isListed(object $tool, array|null $classes = null): bool
    {
        if ($classes === null) {
            return true;
        }

        return array_any($classes, fn (string $class) => Reflector::of($class)->isInstance($tool));
    }

    /** @param class-string<JournalTool> $className */
    private function assertToolCommandDeclared(string $className): void
    {
        $tool = $this->definitionOf($className);
        $write = $tool->writeDeclaration();

        if ($this->hasNoWriteDeclaration($tool, $write)) {
            throw McpCommandMissing::undeclared($className);
        }

        if ($this->hasUnregisteredCommand($write)) {
            throw McpCommandMissing::for($className, $write->get()->command);
        }
    }

    private function hasTool(string $name): bool
    {
        return array_key_exists($name, $this->tools);
    }

    private function hasResource(string $uri): bool
    {
        return array_key_exists($uri, $this->resources);
    }

    private function isToolName(string $name): bool
    {
        return preg_match(self::SNAKE_CASE, $name) === 1;
    }

    /** @param Option<DispatchesCommand> $write */
    private function hasNoWriteDeclaration(JournalTool $tool, Option $write): bool
    {
        return $tool instanceof JournalWriteTool && $write->isEmpty();
    }

    /** @param Option<DispatchesCommand> $write */
    private function hasUnregisteredCommand(Option $write): bool
    {
        return $write->isDefined() && ! $this->commands->has($write->get()->command);
    }
}

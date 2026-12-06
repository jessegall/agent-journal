<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Bus\Contracts\CommandMiddleware as CommandMiddlewareContract;
use App\States\AgentState;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Console\Command as ArtisanCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Resource as McpResource;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Throwable;

/**
 * A folder that holds one type of class at its root, and what a class must be to sit there. Anything that helps that
 * type without being of it goes in the folder's Support subfolder.
 */
enum FolderType: string
{
    case States = 'States';
    case Resolvers = 'Resolvers';
    case Repositories = 'Repositories';
    case Queries = 'Queries';
    case Actions = 'Actions';
    case Enums = 'Enums';
    case Models = 'Models';
    case Dtos = 'Dtos';
    case Resources = 'Resources';
    case Contracts = 'Contracts';
    case Exceptions = 'Exceptions';
    case Listeners = 'Listeners';
    case Providers = 'Providers';
    case Commands = 'Commands';
    case Handlers = 'Handlers';
    case CommandMiddleware = 'CommandMiddleware';
    case CommandPair = 'CommandPair';
    case ArtisanCommands = 'ArtisanCommands';

    /**
     * The type a file's place asks for: a command and its handler share a folder named for them under Commands or a
     * subject folder of it, holding nothing else at its root, and a file loose in Commands belongs to no pair. A
     * Commands folder under Console holds Artisan adapters.
     */
    public static function ofFile(string $file): self|null
    {
        $folder = dirname($file);
        $name = basename($file, '.php');

        // An attribute sits under Attributes in the folder of the subject it marks, which is no folder of that type.
        if (str_contains($folder.'/', '/Attributes/')) {
            return null;
        }

        if (basename($folder) === 'Commands' && basename(dirname($folder)) === 'Console') {
            return self::ArtisanCommands;
        }

        if (basename(dirname($folder)) === 'Console') {
            return null;
        }

        if (basename($folder) === 'Commands') {
            return self::CommandPair;
        }

        $isUnderCommands = basename(dirname($folder)) === 'Commands' || basename(dirname($folder, 2)) === 'Commands';

        if ($isUnderCommands && ! in_array(basename($folder), ['Support', 'Concerns'], true)) {
            return match ($name) {
                basename($folder).'Command' => self::Commands,
                basename($folder).'Handler' => self::Handlers,
                default => self::CommandPair,
            };
        }

        // At app level, States is the state machine's subject; only a States folder inside a subject holds states.
        if (basename($folder) === self::States->value && dirname($folder) === app_path()) {
            return null;
        }

        $type = self::tryFrom(basename($folder));

        return in_array($type, [self::Commands, self::Handlers, self::CommandPair], true) ? null : $type;
    }

    /**
     * What the class is not, when it does not belong at this folder's root; null when it belongs.
     *
     * @param  Reflector<object>  $class
     */
    public function requirementNotMetBy(Reflector $class): string|null
    {
        $meetsFolderRequirement = match ($this) {
            self::States => $class->is(AgentState::class),
            self::Resolvers => $class->is(Resolver::class),
            self::Repositories => ! $class->isInterface() && str_ends_with($class->name(), 'Repository'),
            self::Queries => ! $class->isInterface() && str_ends_with($class->name(), 'Query'),
            self::Actions => $class->isFinal() && ! $class->isEnum() && ! $class->isSubclassOf(
                Throwable::class,
            ) && ! $class->isSubclassOf(Model::class),
            self::Enums => $class->isEnum(),
            self::Models => $class->isSubclassOf(Model::class),
            self::Dtos => $class->isSubclassOf(Dto::class),
            self::Resources => $class->isSubclassOf(Resource::class) || $class->isSubclassOf(McpResource::class),
            self::Contracts => $class->isInterface(),
            self::Exceptions => $class->isSubclassOf(Throwable::class),
            self::Listeners => $class->hasMethod('handle'),
            self::Providers => $class->isSubclassOf(ServiceProvider::class),
            self::Commands => $class->isFinal() && $class->isReadOnly()
                && $class->isSubclassOf(Command::class),
            self::Handlers => $class->isFinal()
                && $class->hasMethod('handle')
                && $class->method('handle')->isPublic(),
            self::CommandMiddleware => $class->implements(CommandMiddlewareContract::class),
            self::CommandPair => false,
            self::ArtisanCommands => $class->isSubclassOf(ArtisanCommand::class) || ! str_ends_with($class->name(), 'Command'),
        };

        return $meetsFolderRequirement ? null : $this->requirement();
    }

    private function requirement(): string
    {
        return match ($this) {
            self::States => 'a state (it extends AgentState)',
            self::Resolvers => 'a resolver (it implements App\\Support\\Resolver\\Contracts\\Resolver)',
            self::Repositories => 'a repository',
            self::Queries => 'a query',
            self::Actions => 'an action (a final class that is no enum, exception or model)',
            self::Enums => 'an enum',
            self::Models => 'a model (it extends Eloquent Model)',
            self::Dtos => 'a value used only inside the code (it extends Spatie Dto)',
            self::Resources => 'a model sent out (it extends Spatie Resource) or an MCP resource',
            self::Contracts => 'an interface',
            self::Exceptions => 'an exception',
            self::Listeners => 'a listener (it has a handle method)',
            self::Providers => 'a service provider',
            self::Commands => 'a command (a final readonly class extending App\Bus\Command)',
            self::Handlers => 'a handler (a final class with a public handle method)',
            self::CommandMiddleware => 'a command middleware (it implements CommandMiddleware)',
            self::ArtisanCommands => 'an Artisan command (it extends Illuminate\Console\Command)',
            self::CommandPair => 'a command or its handler named for its folder (Commands/<Name>/<Name>Command or <Name>Handler)',
        };
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}

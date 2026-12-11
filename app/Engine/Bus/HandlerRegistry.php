<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Exceptions\HandlerMissing;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountHandler;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountHandler;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountHandler;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginHandler;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeHandler;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginHandler;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeHandler;
use App\Engine\Records\Commands\CreateLink\CreateLinkHandler;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkHandler;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunHandler;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionHandler;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesHandler;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunHandler;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingHandler;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingHandler;
use App\Engine\Shell\Commands\CreateProcess\CreateProcessHandler;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessHandler;
use App\Engine\States\Commands\ListenEvent\ListenEventHandler;
use App\Engine\States\Commands\ListenHook\ListenHookHandler;
use App\Engine\States\Commands\PushActorState\PushActorStateHandler;
use App\Engine\States\Commands\PushRootStates\PushRootStatesHandler;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Which handler runs which command, read from the #[Handles] of every handler the domains list.
 */
final class HandlerRegistry
{
    /**
     * The handlers of the engine's own commands, beside the domains' handlers.
     *
     * @var list<class-string<CommandHandler>>
     */
    private const array ENGINE_HANDLERS = [
        CreateLinkHandler::class,
        DeleteLinkHandler::class,
        RecordAgentSessionHandler::class,
        CreateAccountHandler::class,
        CreateLocalAccountHandler::class,
        DeleteAccountHandler::class,
        StartAccountLoginHandler::class,
        ShowAccountLoginChallengeHandler::class,
        FinishAccountLoginHandler::class,
        SubmitAccountLoginCodeHandler::class,
        UpdateSettingHandler::class,
        ResetSettingHandler::class,
        CreateDriverRunHandler::class,
        EndDriverRunHandler::class,
        StopDriverRunHandler::class,
        RecordHookCallHandler::class,
        RecordFileChangesHandler::class,
        CreateProcessHandler::class,
        FinishProcessHandler::class,
        ListenHookHandler::class,
        ListenEventHandler::class,
        PushActorStateHandler::class,
        PushRootStatesHandler::class,
    ];

    /**
     * @var array<class-string<Command>, class-string<CommandHandler>>|null
     */
    private array|null $handlers = null;

    public function __construct(private readonly DomainRegistry $domains) {}

    /**
     * The handler class of a command.
     *
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    public function handlerOf(string $command): string
    {
        return $this->all()[$command] ?? throw HandlerMissing::for($command);
    }

    /**
     * The command a registered handler handles, by the command's short class name; none for a name no handler handles.
     *
     * @return Option<class-string<Command>>
     */
    public function commandNamed(string $name): Option
    {
        foreach (array_keys($this->all()) as $command) {
            $isNamed = class_basename($command) === $name;

            if ($isNamed) {
                return new Some($command);
            }
        }

        return None::create();
    }

    /**
     * Every handler by the command it handles, found once.
     *
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function all(): array
    {
        if ($this->handlers !== null) {
            return $this->handlers;
        }

        $handlers = [];

        foreach (self::ENGINE_HANDLERS as $handler) {
            $handlers[self::commandOf($handler)] = $handler;
        }

        foreach ($this->domains->domains() as $domain) {
            foreach ($domain->handlers() as $handler) {
                $handlers[self::commandOf($handler)] = $handler;
            }
        }

        return $this->handlers = $handlers;
    }

    /**
     * The command a handler handles, read from its attribute.
     *
     * @param  class-string<CommandHandler>  $handler
     * @return class-string<Command>
     */
    private static function commandOf(string $handler): string
    {
        return Reflector::of($handler)->attribute(Handles::class)->command;
    }
}

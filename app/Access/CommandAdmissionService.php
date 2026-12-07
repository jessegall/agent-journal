<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\StartProfileAuthority;
use App\Access\Enums\AccessRuleType;
use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Bus\CreationAccessCheck;
use App\Bus\Dtos\CommandDecision;
use App\Bus\Dtos\EffectiveCommand;
use App\Sessions\Contracts\CurrentSession;
use App\States\Engine\Enums\RefusalCode;
use App\Support\CommandRegistry;

/**
 * Whether the acting actor's profile admits an application command: the one decision stack admission, ask answers and
 * MCP discovery all read. An actor without a start profile is not limited by one.
 */
final readonly class CommandAdmissionService implements CommandAdmission
{
    public function __construct(
        private CurrentActor $actors,
        private CommandRegistry $commands,
        private CurrentSession $session,
        private AgentTextRenderer $texts,
        private CreationAccessCheck $creationAccesses,
    ) {}

    /**
     * The bus's admission of a command run in a session: a command its profile does not admit is refused in words.
     */
    public function assess(EffectiveCommand $command): CommandDecision
    {
        $authorize = $command->authorize;

        if ($this->hasSessionAuthorization($authorize)) {
            $decision = $this->admitsDeclared($command->command::class, $authorize);

            if (! $this->isAllowed($decision)) {
                return CommandDecision::refuse(RefusalCode::Forbidden, $this->texts->render($decision->reason));
            }
        }

        return CommandDecision::allow();
    }

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command): AccessDecision
    {
        return $this->commands->applicationAuthorizeOf($command)->map(
            fn (Authorize $authorize) => $this->admitsDeclared($command, $authorize),
        )->getOrCall(fn () => self::notApplicationCommand($command));
    }

    private static function notApplicationCommand(string $command): AccessDecision
    {
        $agentText = AgentText::of('core.access.no_application_command', ['command' => $command]);

        return AccessDecision::refused(AccessRuleType::NotGranted, $agentText);
    }

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    public function admitsDeclared(string $command, Authorize $authorize): AccessDecision
    {
        if ($this->creationAccesses->admitsPastProfile($command, $authorize)) {
            return AccessDecision::allowed(AccessRuleType::ScopeGrant, AgentText::of('core.subagents.dispatch_set_on'));
        }

        return $this->actors->startProfileAuthority()->map(
            fn (StartProfileAuthority $authority) => $authority->profile->authorization->admits($command, $authorize),
        )->getOrCall(fn () => AccessDecision::allowed(
            AccessRuleType::ScopeGrant,
            AgentText::of('core.access.no_profile_limits_actor'),
        ));
    }

    /** @phpstan-assert-if-true !=null $authorize */
    private function hasSessionAuthorization(\App\Bus\Attributes\Authorize|null $authorize = null): bool
    {
        return $this->session->hasSession() && $authorize !== null;
    }

    private function isAllowed(\App\Access\Dtos\AccessDecision $decision): bool
    {
        return (bool) ($decision->isAllowed);
    }
}

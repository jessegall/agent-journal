<?php

declare(strict_types=1);

namespace App\Access\Data;

use App\Access\Contracts\Policy;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\RefusedGrant;
use App\Access\Enums\AccessRuleType;
use App\Access\Enums\AuthorizationType;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\Exceptions\GrantNotRefused;
use App\Access\Exceptions\GrantNotRegistered;
use App\Access\Exceptions\ProfilePolicyRefused;
use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Sessions\Support\StartProfileKey;
use App\Shell\Dtos\AllowedNameList;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A profile's authorization: its strategy, the policy accesses it grants and the commands it denies outright. A pair
 * its grants do not name is never granted, an undeclared one included.
 */
#[MapName(SnakeCaseMapper::class)]
final class SessionAuthorization extends Data
{
    /**
     * @param  list<PolicyGrant>  $grants
     * @param  list<class-string<Command<mixed>>>  $refusedCommands
     * @param  list<class-string>|null  $tools
     * @param  list<ScopedRead>  $reads  the named reads the profile holds, each for one target or every target
     * @param  bool|null  $canDispatchSubagents  whether its agents dispatch journal subagents; none on a revision made
     *                                           before the setting, which keeps the right its grants give
     * @param  bool  $canDispatchNativeSubagents  whether its agents may start their driver's own subagents
     */
    public function __construct(
        public readonly AuthorizationType $type,
        #[DataCollectionOf(PolicyGrant::class)]
        public readonly array $grants,
        public readonly array $refusedCommands = [],
        #[DataCollectionOf(ScopedRead::class)]
        public readonly array $reads = [],
        public readonly bool|null $canDispatchSubagents = null,
        public readonly bool $canDispatchNativeSubagents = false,
        // The tools the profile sees, as classes or interfaces each covering every tool that is one; none listed means
        // every tool, its grants alone saying what it may do.
        public readonly array|null $tools = null,
    ) {}

    /**
     * Whether the profile sees the tool: every tool when it lists none, else one that is a class it lists.
     */
    public function seesTool(object $tool): bool
    {
        if ($this->tools === null) {
            return true;
        }

        return array_any($this->tools, fn (string $class) => Reflector::of($class)->isInstance($tool));
    }

    /**
     * These grants less every refused one; withholding a pair this profile does not grant is refused, so a misspelt
     * one never passes as a narrowing. The base stays as it was.
     *
     * @param  list<RefusedGrant>  $refused
     *
     * @throws GrantNotRefused
     */
    public function without(array $refused): self
    {
        foreach ($refused as $grant) {
            if (! $this->hasWithheldGrant($grant)) {
                throw GrantNotRefused::for($grant->policy, $grant->access);
            }
        }

        $kept = array_filter(
            $this->grants,
            fn (PolicyGrant $held) => $this->isNotRefused($held, $refused),
        );

        return clone ($this, ['grants' => array_values($kept)]);
    }

    /**
     * These grants with more commands refused outright.
     *
     * @param  list<class-string<Command<mixed>>>  $commands
     */
    public function denying(array $commands): self
    {
        $unique = array_unique([...$this->refusedCommands, ...$commands]);
        $refused = array_values($unique);

        return clone ($this, ['refusedCommands' => $refused]);
    }

    /**
     * @param  list<PolicyGrant>  $grants
     */
    public function withGrants(array $grants): self
    {
        return clone ($this, ['grants' => $grants]);
    }

    /**
     * These rights with the profile's subagent settings: native dispatch needs journal dispatch, and journal dispatch
     * set on is refused beside an outright refusal of the dispatch command.
     *
     * @throws ProfilePolicyRefused
     */
    public function withDispatch(StartProfileKey $key, bool|null $canDispatch, bool $canDispatchNative): self
    {
        $settings = [
            'canDispatchSubagents' => $canDispatch,
            'canDispatchNativeSubagents' => $canDispatchNative,
        ];

        $authorization = clone ($this, $settings);

        if ($this->shouldRemoveDispatchRefusal($canDispatch)) {
            throw ProfilePolicyRefused::dispatchConflict($key);
        }

        if ($this->cannotEnableNativeDispatch($canDispatchNative, $authorization)) {
            throw ProfilePolicyRefused::dispatchConflict($key);
        }

        return $authorization;
    }

    /**
     * Whether its agents may dispatch journal subagents: as set, else as its grants admit the dispatch command.
     */
    public function permitsJournalDispatch(): bool
    {
        return $this->canDispatchSubagents ?? $this->admitsCreating(DispatchSubagentCommand::class);
    }

    /**
     * Whether its agents may start another agent directly: never once journal dispatch is set off.
     */
    public function permitsDirectStart(): bool
    {
        return $this->canDispatchSubagents !== false && $this->admitsCreating(StartAgentCommand::class);
    }

    /**
     * Whether an application command may run under this profile: a refused command never does, a held pair does.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command, Authorize $authorization): AccessDecision
    {
        if ($this->refusesCommand($command)) {
            $agentText = AgentText::of('core.access.profile_denies', ['name' => $command]);

            return AccessDecision::refused(
                AccessRuleType::ExplicitDenial,
                $agentText,
            );
        }

        if ($this->grants($authorization->policy, $authorization->access)) {
            return AccessDecision::allowed(
                AccessRuleType::ScopeGrant,
                AgentText::of('core.access.profile_grants_pair'),
            );
        }

        return AccessDecision::refused(
            AccessRuleType::NotGranted,
            AgentText::of('core.access.profile_does_not_grant_pair'),
        );
    }

    /**
     * Whether the profile holds the named read for this target; an unrestricted profile holds every read.
     */
    public function holdsRead(string $name, string|null $target = null): bool
    {
        return $this->type === AuthorizationType::AllowsEverything
            || $this->holdsScopedRead($name, $target);
    }

    /**
     * The targets the profile holds the named read for: every target when it holds the read unscoped or allows
     * everything, else only the targets its scoped reads name, which may be none.
     */
    public function readTargets(string $name): AllowedNameList
    {
        if ($this->holdsRead($name)) {
            return AllowedNameList::all();
        }

        $targets = [];

        foreach ($this->reads as $read) {
            if ($this->hasNamedReadTarget($read, $name)) {
                $targets[] = $read->target;
            }
        }

        return AllowedNameList::only($targets);
    }

    private function hasWithheldGrant(RefusedGrant $grant): bool
    {
        return array_any($this->grants, fn (PolicyGrant $held) => $grant->withholds($held));
    }

    /** @phpstan-assert-if-true !=null $read->target */
    private function hasNamedReadTarget(ScopedRead $read, string $name): bool
    {
        return $read->name === $name && $read->target !== null;
    }

    /**
     * @param  class-string<Policy>  $policy
     *
     * @throws ActorNotAllowed
     */
    public function assertGranted(string $policy, AccessType $access): void
    {
        if (! $this->grants($policy, $access)) {
            throw ActorNotAllowed::to($access, 'record');
        }
    }

    /**
     * Refuses a grant no available policy accepts.
     *
     * @throws GrantNotRegistered
     */
    public function assertGrantableIn(PolicyCatalogue $catalogue): void
    {
        foreach ($this->grants as $grant) {
            $catalogue->assertGrantable($grant->policy, $grant->access);
        }
    }

    /**
     * Whether this profile holds the pair: the one membership test every check of a grant uses.
     *
     * @param  class-string<Policy>  $policy
     */
    public function grants(string $policy, AccessType $access): bool
    {
        return $this->type->grants($this->grants, $policy, $access);
    }

    /**
     * Whether the other authorization grants nothing this one does not: a restricted profile never contains an
     * unrestricted one, every pair and named read the other holds is held here for the same or a wider target, and
     * the other keeps every command this one denies. Its admitted commands follow from that over one registry.
     */
    public function contains(self $other): bool
    {
        if (! $this->dispatchesAsMuchAs($other)) {
            return false;
        }

        if ($this->type === AuthorizationType::AllowsEverything) {
            return true;
        }

        return $other->type === AuthorizationType::Policies
            && $this->holdsEveryGrantOf($other)
            && array_all($other->reads, $this->holdsReadOf(...))
            && $this->refusesNoMoreThan($other);
    }

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    private function admitsCreating(string $command): bool
    {
        $creating = new Authorize(AgentPolicy::class, AccessType::Create);

        return $this->admits($command, $creating)->isAllowed;
    }

    /**
     * Whether every dispatch right the other holds is held here too: dispatch rights are compared before the
     * unrestricted shortcut, as an unrestricted profile may still have them set off.
     */
    private function dispatchesAsMuchAs(SessionAuthorization $other): bool
    {
        if ($this->losesJournalDispatch($other)) {
            return false;
        }

        if ($this->losesNativeDispatch($other)) {
            return false;
        }

        return ! $other->permitsDirectStart() || $this->permitsDirectStart();
    }

    private function holdsScopedRead(string $name, string|null $target = null): bool
    {
        return array_any($this->reads, fn (ScopedRead $read) => $read->covers($name, $target));
    }

    private function holdsEveryGrantOf(SessionAuthorization $other): bool
    {
        return array_all($other->grants, fn (PolicyGrant $grant) => $this->grants($grant->policy, $grant->access));
    }

    private function holdsReadOf(ScopedRead $read): bool
    {
        return $this->holdsRead($read->name, $read->target)
            && ($read->target !== null || $this->holdsUnscopedRead($read));
    }

    private function refusesNoMoreThan(SessionAuthorization $other): bool
    {
        return array_all(
            $this->refusedCommands,
            fn (string $command) => in_array($command, $other->refusedCommands, true),
        );
    }

    /**
     * @param  list<RefusedGrant>  $refused
     */
    private function isNotRefused(PolicyGrant $held, array $refused): bool
    {
        return ! array_any($refused, fn (RefusedGrant $grant) => $grant->withholds($held));
    }

    private function holdsUnscopedRead(ScopedRead $read): bool
    {
        return array_any(
            $this->reads,
            fn (ScopedRead $held) => $held->name === $read->name && $held->target === null,
        );
    }

    private function refusesCommand(string $command): bool
    {
        return in_array($command, $this->refusedCommands, true);
    }

    /** @phpstan-assert-if-true =true $canDispatch */
    private function shouldRemoveDispatchRefusal(null|bool $canDispatch = null): bool
    {
        return $canDispatch === true && in_array(DispatchSubagentCommand::class, $this->refusedCommands, true);
    }

    private function cannotEnableNativeDispatch(
        bool $canDispatchNative,
        \App\Access\Data\SessionAuthorization $authorization,
    ): bool
    {
        return $canDispatchNative && ! $authorization->permitsJournalDispatch();
    }

    private function losesJournalDispatch(\App\Access\Data\SessionAuthorization $other): bool
    {
        return $other->permitsJournalDispatch() && ! $this->permitsJournalDispatch();
    }

    private function losesNativeDispatch(\App\Access\Data\SessionAuthorization $other): bool
    {
        return $other->canDispatchNativeSubagents && ! $this->canDispatchNativeSubagents;
    }
}

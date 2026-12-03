<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Access\Contracts\Policy;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\AccessDecision;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\Exceptions\GrantNotRegistered;
use App\Agents\Data\AgentText;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Profiles\Dtos\RefusedGrant;
use App\Profiles\Enums\AccessRuleType;
use App\Profiles\Enums\AuthorizationType;
use App\Profiles\Exceptions\GrantNotRefused;
use App\Shell\Dtos\AllowedNames;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A profile's authorization: its strategy, the policy accesses it grants and the commands it denies outright. A pair
 * its grants do not name is never granted, an undeclared one included.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileAuthorization extends Data
{
    /**
     * @param  list<PolicyGrant>  $grants
     * @param  list<class-string<Command<mixed>>>  $refusedCommands
     * @param  list<ScopedRead>  $reads  the named reads the profile holds, each for one target or every target
     */
    public function __construct(
        public readonly AuthorizationType $type,
        #[DataCollectionOf(PolicyGrant::class)]
        public readonly array $grants,
        public readonly array $refusedCommands = [],
        #[DataCollectionOf(ScopedRead::class)]
        public readonly array $reads = [],
    ) {}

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
            if (! array_any($this->grants, fn (PolicyGrant $held) => $grant->withholds($held))) {
                throw GrantNotRefused::for($grant->policy, $grant->access);
            }
        }

        $kept = array_filter(
            $this->grants,
            fn (PolicyGrant $held) => $this->isNotRefused($held, $refused),
        );

        return new self($this->type, array_values($kept), $this->refusedCommands, $this->reads);
    }

    /**
     * These grants with more commands refused outright.
     *
     * @param  list<class-string<Command<mixed>>>  $commands
     */
    public function denying(array $commands): self
    {
        $refused = array_values(array_unique([...$this->refusedCommands, ...$commands]));

        return clone ($this, ['refusedCommands' => $refused]);
    }

    /**
     * Whether an application command may run under this profile: a refused command never does, a held pair does.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command, Authorize $authorization): AccessDecision
    {
        if (in_array($command, $this->refusedCommands, true)) {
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
    public function holdsRead(string $name, string|null $target): bool
    {
        return $this->type === AuthorizationType::AllowsEverything
            || $this->holdsScopedRead($name, $target);
    }

    /**
     * The targets the profile holds the named read for: every target when it holds the read unscoped or allows
     * everything, else only the targets its scoped reads name, which may be none.
     */
    public function readTargets(string $name): AllowedNames
    {
        if ($this->holdsRead($name, null)) {
            return AllowedNames::all();
        }

        $targets = [];

        foreach ($this->reads as $read) {
            if ($read->name === $name && $read->target !== null) {
                $targets[] = $read->target;
            }
        }

        return AllowedNames::only($targets);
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
        if ($this->type === AuthorizationType::AllowsEverything) {
            return true;
        }

        return $other->type === AuthorizationType::Policies
            && $this->holdsEveryGrantOf($other)
            && array_all($other->reads, $this->holdsReadOf(...))
            && $this->refusesNoMoreThan($other);
    }

    private function holdsScopedRead(string $name, string|null $target): bool
    {
        return array_any($this->reads, fn (ScopedRead $read) => $read->covers($name, $target));
    }

    private function holdsEveryGrantOf(ProfileAuthorization $other): bool
    {
        return array_all($other->grants, fn (PolicyGrant $grant) => $this->grants($grant->policy, $grant->access));
    }

    private function holdsReadOf(ScopedRead $read): bool
    {
        return $this->holdsRead($read->name, $read->target)
            && ($read->target !== null || $this->holdsUnscopedRead($read));
    }

    private function refusesNoMoreThan(ProfileAuthorization $other): bool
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
}

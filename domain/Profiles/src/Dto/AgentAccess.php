<?php

declare(strict_types=1);

namespace Domain\Profiles\Dto;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Data\ToolRuleData;
use Closure;
use Domain\Profiles\Models\Profile;

/**
 * What the profiles that hold an agent allow it together: only what every one of them does, so a child agent never may
 * more than the agent above it.
 */
final readonly class AgentAccess
{
    /**
     * @param  list<Profile>  $profiles  the profiles that hold the agent, its own first
     * @param  bool  $isOnProfile  whether the agent itself is on the first of them
     */
    public function __construct(private array $profiles, private bool $isOnProfile) {}

    /**
     * Whether it opens addresses without a request; never for an agent on no profile.
     */
    public function canOpenAddresses(): bool
    {
        return $this->isAllowedOnProfile(static fn (Profile $profile): bool => $profile->access->canOpenAddresses);
    }

    /**
     * The addresses it may reach besides the web, each with its port; none for an agent on no profile.
     *
     * @return list<string>
     */
    public function addresses(): array
    {
        return $this->sharedBy(static fn (Profile $profile): array => $profile->access->addressLabels());
    }

    /**
     * Whether its own profile has commands that must pass after a change.
     */
    public function hasRequirements(): bool
    {
        return $this->isOnProfile && $this->profiles[0]->requirements->count() > 0;
    }

    /**
     * Whether it changes no file but temporary ones.
     */
    public function onlyReads(): bool
    {
        return array_any($this->profiles, static fn (Profile $profile): bool => $profile->access->onlyReads);
    }

    /**
     * Whether it may use the web.
     */
    public function allowsWeb(): bool
    {
        return array_all($this->profiles, static fn (Profile $profile): bool => $profile->access->allowsWeb());
    }

    /**
     * Whether it may use a project's own Docker; never for an agent on no profile.
     */
    public function allowsDocker(): bool
    {
        return $this->isAllowedOnProfile(static fn (Profile $profile): bool => $profile->access->allowsDocker());
    }

    /**
     * The rules for the tools it may not use, those of its own profile first.
     *
     * @param  bool  $isContained  whether the agent works in its own container
     * @return list<ToolRuleData>
     */
    public function toolRules(bool $isContained = false): array
    {
        $perProfile = array_map(
            static fn (Profile $profile): array => $profile->access->toolRules($isContained),
            $this->profiles,
        );

        return array_merge([], ...$perProfile);
    }

    /**
     * Why the journal tool is refused; none when it is allowed.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function refusalOfJournalTool(string $name): Option
    {
        return $this->firstRefusal(
            static fn (Profile $profile): Option => $profile->access->refusalOfJournalTool($name),
        );
    }

    /**
     * Why it may run no shell command; none when it may.
     *
     * @return Option<string>
     */
    public function shellRefusal(): Option
    {
        return $this->firstRefusal(
            static fn (Profile $profile): Option => $profile->access->refusalOfTool(ToolType::Shell),
        );
    }

    /**
     * Why it may start no child agent of the journal; none when it may.
     *
     * @return Option<string>
     */
    public function dispatchRefusal(): Option
    {
        return $this->firstRefusal(static fn (Profile $profile): Option => $profile->access->dispatchRefusal(false));
    }

    /**
     * The journal tools among these it was given.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function journalToolsAmong(array $names): array
    {
        $among = $names;

        foreach ($this->profiles as $profile) {
            $allowed = $profile->access->journalTools;

            if ($allowed !== []) {
                $among = array_values(array_intersect($allowed, $among));
            }
        }

        return $among;
    }

    /**
     * What it was given of the grant with the key; none for an agent without a profile of its own.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function grantsOf(string $key): array
    {
        if (! $this->isOnProfile) {
            return [];
        }

        return $this->sharedBy(static fn (Profile $profile): array => $profile->access->chosenOf($key));
    }

    /**
     * What each profile that holds the agent chose of the grant with the key, in the order of the profiles: for a domain
     * whose grant closes something, where every profile closes by itself, also for an agent without a profile of its own.
     *
     * @param  string  $key
     * @return list<list<string>>
     */
    public function grantsOfEach(string $key): array
    {
        return array_map(static fn (Profile $profile): array => $profile->access->chosenOf($key), $this->profiles);
    }

    /**
     * The same, for the journal tool that uses it: none when that tool is refused.
     *
     * @param  string  $key
     * @param  string  $journalTool
     * @return list<string>
     */
    public function grantsFor(string $key, string $journalTool): array
    {
        if ($this->refusalOfJournalTool($journalTool)->isDefined()) {
            return [];
        }

        return $this->grantsOf($key);
    }

    /**
     * Whether a profile holds the agent, and each that does allows it.
     *
     * @param  Closure(Profile): bool  $isAllowed
     * @return bool
     */
    private function isAllowedOnProfile(Closure $isAllowed): bool
    {
        return $this->profiles !== [] && array_all($this->profiles, $isAllowed);
    }

    /**
     * What each of the profiles has in its list.
     *
     * @param  Closure(Profile): list<string>  $listOf
     * @return list<string>
     */
    private function sharedBy(Closure $listOf): array
    {
        if ($this->profiles === []) {
            return [];
        }

        return array_values(array_unique(array_intersect(...array_map($listOf, $this->profiles))));
    }

    /**
     * The refusal of the first profile that refuses.
     *
     * @param  Closure(Profile): Option<string>  $refusalOf
     * @return Option<string>
     */
    private function firstRefusal(Closure $refusalOf): Option
    {
        foreach ($this->profiles as $profile) {
            foreach ($refusalOf($profile) as $refusal) {
                return Option::fromValue($refusal);
            }
        }

        return new None();
    }

    /**
     * Whether the journal tool is allowed.
     */
    public function allowsJournalTool(string $name): bool
    {
        return $this->refusalOfJournalTool($name)->isEmpty();
    }
}

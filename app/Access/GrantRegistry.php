<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Access\Commands\RegisterUser\RegisterUserCommand;
use App\Access\Commands\RestoreFactoryResetOwner\RestoreFactoryResetOwnerCommand;
use App\Access\Contracts\GrantRegistry as GrantRegistryContract;
use App\Access\Contracts\Policy;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Drivers\Hooks\Pipelines\ReplyHookPipeline;
use App\Http\Commands\RecordRequest\RecordRequestCommand;
use PhpOption\Option;

/**
 * What each named entry may be granted: every trusted entry of the journal starts with none, and the area whose
 * commands run under an entry adds the policies those commands need; inbox members hold the policies their inboxes need.
 */
final class GrantRegistry implements GrantRegistryContract
{
    /**
     * @var array<string, array<class-string<Policy>, list<AccessType>|null>>
     */
    private array $policies = [
        self::INBOX_MEMBER => [],
        'host request' => [],
        'fact delivery' => [],
        'host enrolment' => [],
        'host revocation' => [],
        'process reconcile' => [],
        'child stopped' => [],
        RecordRequestCommand::WORK => [],
        ReplyHookPipeline::WORK => [],
        'share read' => [],
        'sharing supervisor' => [],
        'skill publishing' => [],
        'skill refresh' => [],
        'built-in profiles' => [],
        'number install' => [],
        'installation owner' => [],
        CreateFirstAccountCommand::WORK => [],
        RegisterUserCommand::WORK => [],
        RestoreFactoryResetOwnerCommand::WORK => [],
        'scenario account' => [AccountPolicy::class => null],
        'driver switch' => [],
        'account reconciliation' => [],
        'claim reserved turn' => [],
        'confirm reserved turn' => [],
        'container start reservation' => [],
        'turn failure' => [],
        'turn preparation' => [],
        'turn watch' => [],
        'sign-in watch' => [],
        'end agent session' => [],
        'continue marking notifications read' => [],
        'folder preparation' => [],
        'folder report' => [],
        'github handover' => [],
        'inbox install' => [],
        'problem scan' => [],
        'retired profile revision' => [],
        'task checks' => [],
        'worktree removal' => [],
    ];

    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $entry, string $policy): void
    {
        $this->policies[$entry][$policy] = null;
    }

    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function allowAccesses(string $entry, string $policy, array $accesses): void
    {
        $policies = Option::fromArraysValue($this->policies, $entry)->getOrElse([]);

        if ($this->hasUnrestrictedPolicy($policy, $policies)) {
            return;
        }

        $current = Option::fromArraysValue($policies, $policy)->getOrElse([]);

        $this->policies[$entry][$policy] = array_values([...$current, ...$accesses]);
    }

    public function includes(string $entry, string $policy, AccessType $access): bool
    {
        $policies = Option::fromArraysValue($this->policies, $entry)->getOrElse([]);

        if (! $this->hasPolicy($policy, $policies)) {
            return false;
        }

        $accesses = $policies[$policy];

        return $accesses === null || in_array($access, $accesses, true);
    }

    /** @param  array<array-key, mixed>  $policies */
    private function hasUnrestrictedPolicy(string $policy, array $policies): bool
    {
        return array_key_exists($policy, $policies) && $policies[$policy] === null;
    }

    /** @param  array<array-key, mixed>  $policies */
    private function hasPolicy(string $policy, array $policies): bool
    {
        return array_key_exists($policy, $policies);
    }
}

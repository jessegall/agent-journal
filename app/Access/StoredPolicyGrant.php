<?php

declare(strict_types=1);

namespace App\Access;

use App\Agents\Enums\AccessType;

/** The policy and access a saved grant names after policy consolidation. */
final readonly class StoredPolicyGrant
{
    private const array POLICIES = [
        'AgentCleanupPolicy' => 'AgentPolicy',
        'AgentTerminalControlPolicy' => 'App\Agents\Policies\AgentPolicy',
        'AgentDispatchSettingsPolicy' => 'App\Agents\Policies\AgentPolicy',
        'AssignmentRecipientPolicy' => 'AssignmentPolicy',
        'DocumentAdministrationPolicy' => 'DocumentPolicy',
        'RetainedDraftPolicy' => 'DocumentPolicy',
        'SegmentRunPolicy' => 'ProcessRunPolicy',
        'MessageAdministrationPolicy' => 'App\Inboxes\Policies\InboxPolicy',
        'MessagePolicy' => 'App\Inboxes\Policies\InboxPolicy',
        'MessagePinPolicy' => 'App\Inboxes\Policies\InboxPolicy',
        'DockEntryPolicy' => 'App\Inboxes\Policies\InboxPolicy',
        'PresencePolicy' => 'App\Access\Policies\UserAccountPolicy',
        'TaskStartWaitPolicy' => 'TaskPolicy',
        'ProfileDraftPolicy' => 'ProfilePolicy',
        'ProfileCheckPolicy' => 'ProfilePolicy',
        'ProfileAdministrationPolicy' => 'ProfilePolicy',
        'ShareRequestPolicy' => 'SharingPolicy',
        'ProcessAdministrationPolicy' => 'ProcessPolicy',
        'SkillAuthoringPolicy' => 'SkillPolicy',
        'TaskRunPolicy' => 'TaskPolicy',
    ];

    private const array ACCESSES = [
        'AgentCleanupPolicy' => [
            AccessType::Read->value => AccessType::Admin->value,
            AccessType::Create->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
            AccessType::Execute->value => AccessType::Admin->value,
        ],
        'AgentTerminalControlPolicy' => [
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'AgentDispatchSettingsPolicy' => [
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'AssignmentRecipientPolicy' => [
            AccessType::Create->value => AccessType::Create->value,
            AccessType::Delegate->value => AccessType::Delegate->value,
            AccessType::Delete->value => AccessType::Delete->value,
        ],
        'DocumentAdministrationPolicy' => [
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'SegmentRunPolicy' => [
            AccessType::Test->value => AccessType::Test->value,
        ],
        'RetainedDraftPolicy' => [
            AccessType::Read->value => AccessType::Edit->value,
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'MessageAdministrationPolicy' => [
            AccessType::Read->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'MessagePolicy' => [
            AccessType::Read->value => AccessType::Read->value,
            AccessType::Create->value => AccessType::Create->value,
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'MessagePinPolicy' => [
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'DockEntryPolicy' => [
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'PresencePolicy' => [
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'TaskStartWaitPolicy' => [
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'ProfileDraftPolicy' => [
            AccessType::Read->value => AccessType::Read->value,
            AccessType::Create->value => AccessType::Create->value,
            AccessType::Edit->value => AccessType::Edit->value,
        ],
        'ProfileCheckPolicy' => [
            AccessType::Execute->value => AccessType::Execute->value,
            AccessType::Test->value => AccessType::Test->value,
        ],
        'ProfileAdministrationPolicy' => [
            AccessType::Create->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'ShareRequestPolicy' => [
            AccessType::Create->value => AccessType::Create->value,
        ],
        'SharingPolicy' => [
            AccessType::Create->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'ProcessAdministrationPolicy' => [
            AccessType::Create->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
            AccessType::Test->value => AccessType::Admin->value,
        ],
        'SkillAuthoringPolicy' => [
            AccessType::Create->value => AccessType::Admin->value,
            AccessType::Edit->value => AccessType::Admin->value,
        ],
        'TaskRunPolicy' => [
            AccessType::Create->value => AccessType::Create->value,
            AccessType::Edit->value => AccessType::Edit->value,
        ],
    ];

    private function __construct(public string $policy, public string $access) {}

    public static function read(string $policy, string $access): self
    {
        $name = class_basename($policy);

        $renamed = self::ACCESSES[$name][$access] ?? null;

        if ($renamed === null) {
            return new self($policy, $access);
        }

        return new self(self::POLICIES[$name] ?? $policy, $renamed);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function fields(array $properties): array
    {
        $policy = $properties['policy'] ?? null;
        $access = $properties['access'] ?? null;

        if (self::isAccessType($access)) {
            $access = $access->value;
        }

        if (self::hasInvalidStoredGrant($policy, $access)) {
            return $properties;
        }

        $grant = self::read($policy, $access);

        return [
            ...$properties,
            'policy' => $grant->policy,
            'access' => $grant->access,
        ];
    }

    /** @phpstan-assert-if-true AccessType $access */
    private static function isAccessType(mixed $access): bool
    {
        return $access instanceof AccessType;
    }

    /**
     * @phpstan-assert-if-false =string $policy
     * @phpstan-assert-if-false =string $access
     */
    private static function hasInvalidStoredGrant(mixed $policy, mixed $access): bool
    {
        return ! is_string($policy) || ! is_string($access);
    }
}

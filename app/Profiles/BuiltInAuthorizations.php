<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Messages\Policies\MessagePolicy;
use App\Profiles\Data\PolicyGrant;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ScopedRead;
use App\Profiles\Enums\AuthorizationType;
use App\Profiles\Policies\ProfileCheckPolicy;
use App\Profiles\Policies\ProfileDraftPolicy;

/**
 * The grants of each built-in kind of profile: every pair a registered policy accepts, its definition's owner,
 * coordinator and read-only restrictions permit for the base, and the base's own access list includes.
 */
final class BuiltInAuthorizations
{
    /**
     * The reads every built-in profile holds by name: the caller's own session and the operations it may run.
     */
    public const array ORIENTATION_READS = [
        'overview_read',
        'capabilities_read',
        'operations_read',
    ];

    /**
     * @param  list<PolicyDefinition>  $definitions
     */
    public static function for(ProfileBase $type, array $definitions = []): ProfileAuthorization
    {
        if ($type->isScriptEditor()) {
            return self::scriptEditor($definitions);
        }

        $grants = [];

        foreach ($definitions as $definition) {
            $granted = $definition->grantsForAgents($type->isCoordinator(), $type->isReadOnly());

            foreach (array_filter($granted, $type->allows(...)) as $access) {
                $grants[] = PolicyGrant::from(['policy' => $definition->policy, 'access' => $access]);
            }
        }

        $orientation = array_map(fn (string $read) => ScopedRead::from(['name' => $read]), self::ORIENTATION_READS);

        return ProfileAuthorization::from([
            'type' => AuthorizationType::Policies,
            'grants' => $grants,
            'refused_commands' => [],
            'reads' => $orientation,
        ]);
    }

    /** @param list<PolicyDefinition> $definitions */
    private static function scriptEditor(array $definitions): ProfileAuthorization
    {
        $grants = [
            new PolicyGrant(AgentPolicy::class, AccessType::Edit),
            new PolicyGrant(MessagePolicy::class, AccessType::Read),
            new PolicyGrant(MessagePolicy::class, AccessType::Create),
        ];

        foreach ($definitions as $definition) {
            if ($definition->policy === ProfileDraftPolicy::class || $definition->policy === ProfileCheckPolicy::class) {
                foreach ($definition->accesses as $access) {
                    $grants[] = new PolicyGrant($definition->policy, $access);
                }
            }
        }

        return ProfileAuthorization::from(['type' => AuthorizationType::Policies, 'grants' => $grants]);
    }
}

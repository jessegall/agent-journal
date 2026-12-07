<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Contracts\ScriptEditorPolicy;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Inboxes\Policies\InboxPolicy;
use App\Mcp\Tools\MessageReadUnreadTool;
use App\Mcp\Tools\MessageSendTool;
use App\Mcp\Tools\OverviewReadTool;
use App\Mcp\Tools\ScriptTool;
use App\Profiles\Data\PolicyGrant;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ScopedRead;
use App\Profiles\Enums\AuthorizationType;

/**
 * The grants of each built-in kind of profile: every pair a registered policy accepts, its definition's owner,
 * coordinator and read-only restrictions permit for the base, and the base's own access list includes.
 */
final class BuiltInAuthorizationCatalogue
{
    /**
     * The only tools the built-in script editor sees: its script tools, its overview and its messages.
     */
    public const array SCRIPT_EDITOR_TOOLS = [
        ScriptTool::class,
        OverviewReadTool::class,
        MessageReadUnreadTool::class,
        MessageSendTool::class,
    ];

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
            $granted = $definition->grantsForAgents($type->isMain(), $type->isReadOnly());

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

    /**
     * @param  list<PolicyDefinition>  $definitions
     */
    private static function scriptEditor(array $definitions): ProfileAuthorization
    {
        $grants = [
            new PolicyGrant(AgentPolicy::class, AccessType::Edit),
            new PolicyGrant(InboxPolicy::class, AccessType::ReadMessages),
            new PolicyGrant(InboxPolicy::class, AccessType::SendMessages),
        ];

        foreach ($definitions as $definition) {
            if (is_a($definition->policy, ScriptEditorPolicy::class, true)) {
                foreach ($definition->policy::editorAccesses() as $access) {
                    $grants[] = new PolicyGrant($definition->policy, $access);
                }
            }
        }

        $orientation = array_map(fn (string $read) => ScopedRead::from(['name' => $read]), self::ORIENTATION_READS);

        return ProfileAuthorization::from([
            'type' => AuthorizationType::Policies,
            'grants' => $grants,
            'reads' => $orientation,
            'tools' => self::SCRIPT_EDITOR_TOOLS,
        ]);
    }
}

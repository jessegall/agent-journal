<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\Policy;
use App\Access\Contracts\ScriptEditorPolicy;
use App\Access\Data\PolicyGrant;
use App\Access\Data\ScopedRead;
use App\Access\Data\SessionAuthorization;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Enums\AuthorizationType;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\Policies\MessagePolicy;
use App\Mcp\Tools\MessageReadUnreadTool;
use App\Mcp\Tools\MessageSendTool;
use App\Mcp\Tools\OverviewReadTool;
use App\Mcp\Tools\ScriptTool;
use App\Sessions\Data\ProfileBase;
use App\Support\Reflection\Reflector;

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
    public static function for(ProfileBase $type, array $definitions = []): SessionAuthorization
    {
        if ($type->isScriptEditor()) {
            return self::scriptEditor($definitions);
        }

        $grants = self::grantsFor($type, $definitions);
        $orientation = array_map(fn (string $read) => ScopedRead::from(['name' => $read]), self::ORIENTATION_READS);

        return SessionAuthorization::from([
            'type' => AuthorizationType::Policies,
            'grants' => $grants,
            'refused_commands' => [],
            'reads' => $orientation,
        ]);
    }

    /**
     * @param  list<PolicyDefinition>  $definitions
     * @return list<PolicyGrant>
     */
    private static function grantsFor(ProfileBase $type, array $definitions): array
    {
        $grants = [];

        foreach ($definitions as $definition) {
            $granted = $definition->grantsForAgents($type->isMain(), $type->isReadOnly());

            foreach (array_filter($granted, $type->allows(...)) as $access) {
                $grants[] = PolicyGrant::from(['policy' => $definition->policy, 'access' => $access]);
            }
        }

        return $grants;
    }

    /**
     * @param  list<PolicyDefinition>  $definitions
     */
    private static function scriptEditor(array $definitions): SessionAuthorization
    {
        $grants = [
            new PolicyGrant(AgentPolicy::class, AccessType::Edit),
            new PolicyGrant(InboxPolicy::class, AccessType::Read),
            new PolicyGrant(InboxPolicy::class, AccessType::Create),
            new PolicyGrant(MessagePolicy::class, AccessType::Create),
        ];

        foreach ($definitions as $definition) {
            if (self::isScriptEditorPolicy($definition)) {
                foreach ($definition->policy::editorAccesses() as $access) {
                    $grants[] = new PolicyGrant($definition->policy, $access);
                }
            }
        }

        $orientation = array_map(fn (string $read) => ScopedRead::from(['name' => $read]), self::ORIENTATION_READS);

        return SessionAuthorization::from([
            'type' => AuthorizationType::Policies,
            'grants' => $grants,
            'reads' => $orientation,
            'tools' => self::SCRIPT_EDITOR_TOOLS,
        ]);
    }

    /** @phpstan-assert-if-true class-string<Policy&ScriptEditorPolicy> $definition->policy */
    private static function isScriptEditorPolicy(PolicyDefinition $definition): bool
    {
        return Reflector::matchesType($definition->policy, ScriptEditorPolicy::class);
    }
}

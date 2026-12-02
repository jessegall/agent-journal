<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use App\Events\Accounts\ProfileRevisionRevoked;
use App\Events\Assignments\AssignmentsChanged;
use App\Events\Engine\EngineTicked;
use App\Events\Hooks\ContextStarted;
use App\Events\Hooks\StateTypesRequested;
use App\Events\Hooks\ToolCallFinished;
use App\Events\Links\LinksRemoved;
use App\Events\Messages\MessageClaimed;
use App\Events\Messages\MessageHandlingGranted;
use App\Events\Messages\MessageRead;
use App\Events\Messages\MessageSent;
use App\Events\Processes\BundleActivated;
use App\Events\Processes\EvidenceFoundInvalid;
use App\Events\Processes\OutputChunkCommitted;
use App\Events\Processes\ProposedRuleRefused;
use App\Events\Processes\RuleActivated;
use App\Events\Processes\RuleRetired;
use App\Events\Processes\RunChanged;
use App\Events\Sessions\SessionClosed;
use App\Events\Sessions\SessionOpened;
use App\Events\Sessions\SessionSkillsHanded;
use App\Events\Sessions\StartSettingsRequested;
use App\Events\Settings\SettingsChanged;
use App\Events\Sharing\ShareActivated;
use App\Events\Sharing\ShareCreated;
use App\Events\Sharing\ShareExpired;
use App\Events\Sharing\ShareFailed;
use App\Events\Sharing\ShareGatewayChanged;
use App\Events\Sharing\ShareRequested;
use App\Events\Sharing\ShareRevoked;
use App\Events\Sharing\ShareScopeChanged;
use App\Events\Skills\SkillReadAsked;
use App\Events\Skills\SkillsChanged;
use App\Events\Web\PageChanged;

/**
 * The published shape of every core event, each domain pinning its own in its tests: whether it is delivered
 * after the commit, and its public fields with their types, actor fields included. Requests and projections are
 * named apart, since they do not move.
 */
final class EventPayloads
{
    /**
     * @return array<class-string, array{fields: array<string, string>}>
     */
    public static function facts(): array
    {
        return [
            SessionClosed::class => [
                'fields' => [
                    'agentId' => 'string',
                    'sessionId' => 'string',
                ],
            ],
            SessionOpened::class => [
                'fields' => [
                    'agentId' => 'string',
                    'sessionId' => 'string',
                ],
            ],
            SessionSkillsHanded::class => [
                'fields' => [
                    'sessionId' => 'string',
                    'generationId' => 'string',
                    'keys' => 'array',
                ],
            ],
            AssignmentsChanged::class => [
                'fields' => [
                    'operationId' => 'string',
                    'actor' => 'App\Support\ActorReference',
                    'reason' => 'App\Assignments\Enums\AssignmentReason',
                    'changes' => 'array',
                    'occurredAt' => 'DateTimeImmutable',
                ],
            ],
            MessageRead::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'reader' => 'App\Support\ActorReference',
                ],
            ],
            MessageClaimed::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'reader' => 'App\Support\ActorReference',
                ],
            ],
            MessageHandlingGranted::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'reader' => 'App\Support\ActorReference',
                ],
            ],
            MessageSent::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'number' => 'int',
                    'targetMessageId' => '?string',
                    'sender' => 'App\Support\ActorReference',
                ],
            ],
            EngineTicked::class => [
                'fields' => [
                    'now' => 'Carbon\CarbonImmutable',
                    'sincePrevious' => 'App\Engine\Ticks\ElapsedTime',
                ],
            ],
            LinksRemoved::class => [
                'fields' => [
                    'linkIds' => 'array',
                ],
            ],
            BundleActivated::class => [
                'fields' => [
                    'projectId' => 'string',
                    'module' => 'string',
                    'digest' => 'string',
                ],
            ],
            EvidenceFoundInvalid::class => [
                'fields' => [
                    'resultId' => 'string',
                    'partRunId' => 'string',
                    'actorType' => 'string',
                    'actorId' => 'string',
                    'codes' => 'array',
                ],
            ],
            OutputChunkCommitted::class => [
                'fields' => [
                    'partRunId' => 'string',
                    'stream' => 'string',
                    'offset' => 'int',
                    'length' => 'int',
                ],
            ],
            RuleActivated::class => [
                'fields' => [
                    'projectId' => 'string',
                    'ruleId' => 'string',
                    'revision' => 'int',
                    'digest' => 'string',
                    'reason' => 'string',
                ],
            ],
            ProposedRuleRefused::class => [
                'fields' => [
                    'proposalId' => 'string',
                    'authorType' => 'string',
                    'authorId' => 'string',
                    'reason' => 'string',
                ],
            ],
            RuleRetired::class => [
                'fields' => [
                    'projectId' => 'string',
                    'ruleId' => 'string',
                    'revision' => 'int',
                    'reason' => 'string',
                ],
            ],
            ProfileRevisionRevoked::class => [
                'fields' => [
                    'key' => 'App\Profiles\Data\ProfileKey',
                    'revision' => 'int',
                    'revisionReference' => 'string',
                ],
            ],
            SettingsChanged::class => [
                'fields' => [
                    'owner' => 'string',
                    'target' => 'App\Settings\Enums\SettingTarget',
                    'key' => 'string',
                    'revision' => 'int',
                ],
            ],
            ShareActivated::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareCreated::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareExpired::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareFailed::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareGatewayChanged::class => [
                'fields' => [
                    'configurationId' => 'string',
                    'configurationVersion' => 'int',
                    'isDisabled' => 'bool',
                    'occurredAt' => 'DateTimeImmutable',
                ],
            ],
            ShareRequested::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareRevoked::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            ShareScopeChanged::class => [
                'fields' => [
                    'share' => 'App\Sharing\Support\ShareFact',
                ],
            ],
            SkillReadAsked::class => [
                'fields' => [
                    'sessionId' => 'string',
                    'skillKeys' => 'array',
                    'askId' => 'string',
                    'askedAtMicroseconds' => 'int',
                ],
            ],
            SkillsChanged::class => [
                'fields' => [
                    'skillId' => 'string',
                    'revision' => 'int',
                ],
            ],
        ];
    }

    /**
     * The requests and projections, each with why it is skipped.
     *
     * @return array<class-string, string>
     */
    public static function skipped(): array
    {
        return [
            StartSettingsRequested::class => 'request',
            ContextStarted::class => 'request',
            StateTypesRequested::class => 'request',
            ToolCallFinished::class => 'request',
            RunChanged::class => 'projection',
            PageChanged::class => 'projection',
        ];
    }
}

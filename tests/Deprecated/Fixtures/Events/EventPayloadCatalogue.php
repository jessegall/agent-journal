<?php

declare(strict_types=1);

namespace Tests\Fixtures\Events;

use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Agents\Events\ContextStarted;
use App\Agents\Events\StateTypesRequested;
use App\Deprecated\Assignments\Events\AssignmentsChanged;
use App\Deprecated\Drivers\Events\ToolCallFinished;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageSent;
use App\Deprecated\Processes\Events\EvidenceFoundInvalid;
use App\Deprecated\Processes\Events\RunChanged;
use App\Deprecated\Processes\Events\SegmentRunCaptured;
use App\Deprecated\Records\Events\LinkRemoved;
use App\Deprecated\Sessions\Events\SessionClosed;
use App\Deprecated\Sessions\Events\SessionOpened;
use App\Deprecated\Sessions\Events\SessionSkillsHanded;
use App\Deprecated\Settings\Events\SettingsChanged;
use App\Deprecated\Sharing\Events\ShareActivated;
use App\Deprecated\Sharing\Events\ShareCreated;
use App\Deprecated\Sharing\Events\ShareExpired;
use App\Deprecated\Sharing\Events\ShareFailed;
use App\Deprecated\Sharing\Events\ShareGatewayChanged;
use App\Deprecated\Sharing\Events\ShareRequested;
use App\Deprecated\Sharing\Events\ShareRevoked;
use App\Deprecated\Sharing\Events\ShareScopeChanged;
use App\Deprecated\Shell\Events\BundleActivated;
use App\Deprecated\Shell\Events\ProposedRuleRefused;
use App\Deprecated\Shell\Events\RuleActivated;
use App\Deprecated\Shell\Events\RuleRetired;
use App\Deprecated\Skills\Events\SkillReadRequested;
use App\Deprecated\Skills\Events\SkillsChanged;
use App\Deprecated\States\Events\EngineTicked;

/**
 * The published shape of every core event, each domain pinning its own in its tests: whether it is delivered
 * after the commit, and its public fields with their types, actor fields included. Requests and projections are
 * named apart, since they do not move.
 */
final class EventPayloadCatalogue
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
                    'mandatoryKeys' => 'array',
                ],
            ],
            AssignmentsChanged::class => [
                'fields' => [
                    'operationId' => 'string',
                    'actor' => 'App\Actors\ActorReference',
                    'reason' => 'App\Assignments\Enums\AssignmentReason',
                    'changes' => 'array',
                    'occurredAt' => 'DateTimeImmutable',
                ],
            ],
            MessageRead::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'reader' => 'App\Actors\ActorReference',
                ],
            ],
            MessageHandlingGranted::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'reader' => 'App\Actors\ActorReference',
                ],
            ],
            MessageSent::class => [
                'fields' => [
                    'messageId' => 'string',
                    'inboxId' => 'string',
                    'number' => 'int',
                    'targetMessageId' => '?string',
                    'sender' => 'App\Actors\ActorReference',
                ],
            ],
            EngineTicked::class => [
                'fields' => [
                    'now' => 'Carbon\CarbonImmutable',
                    'sincePrevious' => 'App\States\Engine\Ticks\ElapsedTime',
                ],
            ],
            LinkRemoved::class => [
                'fields' => [
                    'linkId' => 'string',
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
                    'segmentRunId' => 'string',
                    'actor' => ActorIdentity::class,
                    'codes' => 'array',
                ],
            ],
            SegmentRunCaptured::class => [
                'fields' => [
                    'runId' => 'string',
                    'segmentId' => 'string',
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
                    'author' => ActorIdentity::class,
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
            SkillReadRequested::class => [
                'fields' => [
                    'sessionId' => 'string',
                    'skillKeys' => 'array',
                    'requestId' => 'string',
                    'requestedAtMicroseconds' => 'int',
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
            ContextStarted::class => 'request',
            StateTypesRequested::class => 'request',
            ToolCallFinished::class => 'request',
            RunChanged::class => 'projection',
        ];
    }
}

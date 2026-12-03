<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use App\Accounts\Events\ProfileRevisionRevoked;
use App\Agents\Events\ContextStarted;
use App\Agents\Events\StateTypesRequested;
use App\Assignments\Events\AssignmentsChanged;
use App\Drivers\Events\ToolCallFinished;
use App\Http\Events\PageChanged;
use App\Messages\Events\MessageClaimed;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageSent;
use App\Processes\Events\EvidenceFoundInvalid;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Events\RunChanged;
use App\Records\Events\LinksRemoved;
use App\Sessions\Events\SessionClosed;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionSkillsHanded;
use App\Sessions\Events\StartSettingsRequested;
use App\Settings\Events\SettingsChanged;
use App\Sharing\Events\ShareActivated;
use App\Sharing\Events\ShareCreated;
use App\Sharing\Events\ShareExpired;
use App\Sharing\Events\ShareFailed;
use App\Sharing\Events\ShareGatewayChanged;
use App\Sharing\Events\ShareRequested;
use App\Sharing\Events\ShareRevoked;
use App\Sharing\Events\ShareScopeChanged;
use App\Shell\Events\BundleActivated;
use App\Shell\Events\ProposedRuleRefused;
use App\Shell\Events\RuleActivated;
use App\Shell\Events\RuleRetired;
use App\Skills\Events\SkillReadAsked;
use App\Skills\Events\SkillsChanged;
use App\States\Events\EngineTicked;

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
            MessageClaimed::class => [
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

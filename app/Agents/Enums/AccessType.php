<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use App\Access\Enums\ProfileAudience;
use App\Agents\Exceptions\UnknownAccessType;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * A kind of access an operation needs and a policy grants, always on a resource area; an operation the journal
 * cannot classify has no access type and is never granted.
 */
enum AccessType: string
{
    case Read = 'read';
    case Search = 'search';
    case Create = 'create';
    case Edit = 'edit';
    case Delete = 'delete';
    case Execute = 'execute';
    case Test = 'test';
    case Build = 'build';
    case Network = 'network';
    case Publish = 'publish';
    case Delegate = 'delegate';
    case Admin = 'admin';

    case InspectAgentCleanup = 'inspect_agent_cleanup';
    case CreateAgentCleanup = 'create_agent_cleanup';
    case ChangeAgentCleanup = 'change_agent_cleanup';
    case RunAgentCleanup = 'run_agent_cleanup';
    case ControlAgentTerminal = 'control_agent_terminal';
    case ConfigureAgentDispatch = 'configure_agent_dispatch';
    case TakeAssignment = 'take_assignment';
    case AdministerDocuments = 'administer_documents';
    case RecoverDrafts = 'recover_drafts';
    case ReadMessages = 'read_messages';
    case SendMessages = 'send_messages';
    case MarkMessagesRead = 'mark_messages_read';
    case PinMessages = 'pin_messages';
    case ChangeDock = 'change_dock';
    case RecordPresence = 'record_presence';
    case ChangeStartWaits = 'change_start_waits';
    case ReadAllMessages = 'read_all_messages';
    case AdministerMessages = 'administer_messages';
    case ConfigureAgentStart = 'configure_agent_start';
    case AdministerProfiles = 'administer_profiles';
    case RequestShare = 'request_share';
    case CreateShares = 'create_shares';
    case EditShares = 'edit_shares';
    case ConfigureProcesses = 'configure_processes';
    case AdministerProcesses = 'administer_processes';
    case VerifyRestoredOutput = 'verify_restored_output';
    case CreateSkills = 'create_skills';
    case EditSkills = 'edit_skills';
    case StartTaskRun = 'start_task_run';
    case ChangeTaskRun = 'change_task_run';
    case ChangeShellRequest = 'change_shell_request';
    case AnswerQuestion = 'answer_question';
    case ApproveRule = 'approve_rule';
    case RetireSkills = 'retire_skills';

    /**
     * @throws UnknownAccessType
     */
    public static function fromKey(string $key): self
    {
        return self::tryFrom($key) ?? throw UnknownAccessType::forKey($key);
    }

    /**
     * The access whose ability the Gate is asked, or none for an ability of another kind.
     *
     * @return Option<self>
     */
    public static function ofAbility(string $ability): Option
    {
        $value = Str::snake($ability);

        return Option::fromValue(self::tryFrom($value))->filter(fn (self $access): bool => $access->ability() === $ability);
    }

    /**
     * The name Laravel's Gate asks this access by: its policy method.
     */
    public function ability(): string
    {
        return Str::camel($this->value);
    }

    /**
     * Whether this access changes files or runs what changes them, which a read-only subagent's workspace never allows.
     */
    public function changesFiles(): bool
    {
        return in_array($this->baseAccess(), [self::Create, self::Edit, self::Delete, self::Test, self::Build], true);
    }

    /**
     * Which built-in agent profiles this access is for on an ordinary policy: journal work for anyone, running tests
     * and builds for a profile that may change its workspace, delegating and deleting for a coordinator, and
     * administration for the owner.
     */
    public function audience(): ProfileAudience
    {
        if ($this->isOwnerOnly()) {
            return ProfileAudience::Owner;
        }

        if ($this === self::ChangeDock) {
            return ProfileAudience::Writable;
        }

        return match ($this->baseAccess()) {
            self::Read, self::Search, self::Create, self::Edit,
            self::Execute, self::Network, self::Publish => ProfileAudience::Anyone,
            self::Test, self::Build => ProfileAudience::Writable,
            self::Delegate, self::Delete => ProfileAudience::Main,
            self::Admin => ProfileAudience::Owner,
            default => ProfileAudience::Owner,
        };
    }

    public function baseAccess(): self
    {
        return match ($this) {
            self::InspectAgentCleanup,
            self::ReadMessages,
            self::ReadAllMessages => self::Read,
            self::CreateAgentCleanup,
            self::SendMessages,
            self::TakeAssignment,
            self::ConfigureAgentStart,
            self::RequestShare,
            self::CreateShares,
            self::ConfigureProcesses,
            self::CreateSkills,
            self::StartTaskRun,
            self::AnswerQuestion => self::Create,
            self::ChangeAgentCleanup,
            self::ControlAgentTerminal,
            self::ConfigureAgentDispatch,
            self::AdministerDocuments,
            self::RecoverDrafts,
            self::MarkMessagesRead,
            self::PinMessages,
            self::ChangeDock,
            self::RecordPresence,
            self::ChangeStartWaits,
            self::AdministerMessages,
            self::AdministerProfiles,
            self::EditShares,
            self::AdministerProcesses,
            self::EditSkills,
            self::ChangeTaskRun,
            self::ChangeShellRequest,
            self::ApproveRule,
            self::RetireSkills => self::Edit,
            self::RunAgentCleanup => self::Execute,
            self::VerifyRestoredOutput => self::Test,
            default => $this,
        };
    }

    public function isOwnerOnly(): bool
    {
        return match ($this) {
            self::InspectAgentCleanup,
            self::CreateAgentCleanup,
            self::ChangeAgentCleanup,
            self::RunAgentCleanup,
            self::ControlAgentTerminal,
            self::ConfigureAgentDispatch,
            self::AdministerDocuments,
            self::RecordPresence,
            self::ReadAllMessages,
            self::AdministerMessages,
            self::ConfigureAgentStart,
            self::AdministerProfiles,
            self::CreateShares,
            self::EditShares,
            self::ConfigureProcesses,
            self::AdministerProcesses,
            self::VerifyRestoredOutput,
            self::CreateSkills,
            self::EditSkills => true,
            default => false,
        };
    }
}

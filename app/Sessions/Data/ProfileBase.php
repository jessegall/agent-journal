<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Access\Data\AccessPolicy;
use App\Access\Data\HostAccess;
use App\Agents\Enums\AccessType;
use App\Agents\Enums\ExecutionModeType;
use App\Agents\Enums\ModelTier;
use App\Processes\Data\ExecutionBudget;
use App\Sessions\Enums\OfflineReplyMode;
use App\Sessions\Exceptions\BuiltInProfileMissing;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Data;

/**
 * The built-in profile a profile starts from, as data: its access defaults, where it runs, its first stop conditions,
 * its offline reply and whether it may do what only a coordinator may. A profile's own fields only override it, and
 * no code branches on which base it is; it is told apart by its key, which is also the built-in profile's key.
 */
final class ProfileBase extends Data
{
    /**
     * @param  list<AccessType>  $grants  the accesses its built-in profile may be granted on any policy that accepts them
     * @param  list<HostAccess>  $paths  the roots its profiles work in on the host, with the accesses each permits
     * @param  list<StopCondition>  $stopConditions
     * @param  ExecutionBudget  $containedBudgets  What its sessions may use in a container on a server; locally every
     *                                             start keeps the defaults.
     * @param  bool  $isAttachable  Whether its driver is its container's own terminal process, which the host attaches
     *                              to, again after a restart: the agent's is; a subagent runs without a terminal.
     * @param  bool  $isSystem  Whether only the journal itself runs it, such as the script editor: no page or picker
     *                          lists it.
     */
    private function __construct(
        public readonly StartProfileKey $key,
        public readonly string $label,
        public readonly string $description,
        public readonly ModelTier $tier,
        public readonly array $grants,
        public readonly array $paths,
        public readonly ExecutionModeType $executionMode,
        public readonly bool $isContainerRequired,
        public readonly array $stopConditions,
        public readonly OfflineReplyMode $offlineReply,
        public readonly bool $isMain,
        public readonly ExecutionBudget $containedBudgets,
        public readonly bool $isAttachable,
        public readonly bool $isSystem = false,
    ) {}

    /**
     * The agent the owner starts: it reads, changes and runs anything in its project, coordinates the journal's work
     * and keeps working while the journal is away.
     */
    public static function agent(): self
    {
        return new self(
            StartProfileKey::fromString('agent'),
            'Main agent',
            'Reads, changes and runs anything in its project, and talks with you.',
            ModelTier::Inventive,
            self::agentAccess(),
            [self::workspaceHostAccess()],
            ExecutionModeType::ProtectedHost,
            false,
            [],
            OfflineReplyMode::Neutral,
            true,
            ExecutionBudget::agent(),
            true,
        );
    }

    /**
     * A subagent that reads and runs commands in a container and changes no workspace file.
     */
    public static function readOnlySubagent(): self
    {
        return new self(
            StartProfileKey::fromString('read-only-subagent'),
            'Read-only subagent',
            'Reads, searches and runs commands in a container, and changes no file of the project.',
            ModelTier::General,
            [...self::journalWork(), AccessType::Execute],
            [HostAccess::root('.', [...self::looking(), AccessType::Execute])],
            ExecutionModeType::RequiredContainer,
            false,
            [],
            OfflineReplyMode::Refuse,
            false,
            ExecutionBudget::defaults(),
            false,
        );
    }

    /**
     * A subagent that changes the workspace, always in a required container, and leaves a clean worktree.
     */
    public static function writingSubagent(): self
    {
        return new self(
            StartProfileKey::fromString('writing-subagent'),
            'Writing subagent',
            'Changes the project\'s files for one bounded job, in a container of its own.',
            ModelTier::General,
            self::workerAccess(),
            [self::workspaceHostAccess()],
            ExecutionModeType::RequiredContainer,
            true,
            [],
            OfflineReplyMode::Refuse,
            false,
            ExecutionBudget::defaults(),
            false,
        );
    }

    /**
     * @return list<self>
     */
    public static function every(): array
    {
        return [
            self::agent(),
            self::writingSubagent(),
            self::readOnlySubagent(),
            self::scriptEditor(),
            self::reporter(),
        ];
    }

    public static function scriptEditor(): self
    {
        return new self(
            StartProfileKey::fromString('script-editor'),
            'Script editor',
            'Edits and rehearses the working script of the profile you opened.',
            ModelTier::General,
            [AccessType::Read, AccessType::Edit, AccessType::Create, AccessType::Execute, AccessType::Test],
            [],
            ExecutionModeType::RequiredContainer,
            true,
            [],
            OfflineReplyMode::Refuse,
            false,
            ExecutionBudget::defaults(),
            true,
            isSystem: true,
        );
    }

    /**
     * The agent the journal starts on a schedule to read what changed and file an update report: it reads and files
     * reports in the journal only, and changes no project.
     */
    public static function reporter(): self
    {
        return new self(
            StartProfileKey::fromString('reporter'),
            'Reporter',
            'Reads what changed in the journal and files an update report on a schedule.',
            ModelTier::General,
            self::journalWork(),
            [],
            ExecutionModeType::RequiredContainer,
            true,
            [],
            OfflineReplyMode::Refuse,
            false,
            ExecutionBudget::defaults(),
            true,
            isSystem: true,
        );
    }

    /**
     * The keys of the built-in profiles only the journal runs, which no page or picker lists.
     *
     * @return list<StartProfileKey>
     */
    public static function systemKeys(): array
    {
        $keys = [];

        foreach (self::every() as $base) {
            if (self::isSystemProfile($base)) {
                $keys[] = $base->key;
            }
        }

        return $keys;
    }

    public function isScriptEditor(): bool
    {
        return $this->is(self::scriptEditor());
    }

    /**
     * @throws BuiltInProfileMissing when no built-in profile has the key
     */
    public static function of(StartProfileKey $key): self
    {
        foreach (self::every() as $base) {
            if ($base->key->equals($key)) {
                return $base;
            }
        }

        throw BuiltInProfileMissing::forKey($key);
    }

    public function is(self $other): bool
    {
        return $this->key->equals($other->key);
    }

    /**
     * Whether a contained start's driver is its container's own terminal process, which the host attaches to.
     */
    public function isAttachable(): bool
    {
        return $this->isAttachable;
    }

    /**
     * Whether starts from this base must stay in a required container whatever their profile says.
     */
    public function isContainerRequired(): bool
    {
        return $this->isContainerRequired;
    }

    /**
     * The stop conditions a profile from this base starts with.
     *
     * @return list<StopCondition>
     */
    public function defaultStopConditions(): array
    {
        return $this->stopConditions;
    }

    /**
     * The global access defaults; a project and a profile only override them. A base that
     * changes no workspace file runs reading commands only.
     */
    public function defaultAccess(): AccessPolicy
    {
        if ($this->isScriptEditor()) {
            return AccessPolicy::forPaths([], ProcessGrant::none());
        }

        $processes = $this->processGrants();

        return AccessPolicy::forPaths($this->paths, $processes);
    }

    /**
     * Whether a profile from this base may change workspace files at all; its overrides never pass this ceiling.
     */
    public function canChangeWorkspaceFiles(): bool
    {
        return array_any($this->paths, fn (HostAccess $scope) => $scope->changesFiles());
    }

    /**
     * How a start answers while the journal is unreachable.
     */
    public function offlineReply(): OfflineReplyMode
    {
        return $this->offlineReply;
    }

    /**
     * Whether profiles from this base hold the accesses only a coordinator holds, such as dispatching work.
     */
    public function isMain(): bool
    {
        return $this->isMain;
    }

    /**
     * Whether profiles from this base change nothing in the workspace, so a policy's not-for-read-only accesses
     * stay out of their built-in grants.
     */
    public function isReadOnly(): bool
    {
        return ! $this->canChangeWorkspaceFiles();
    }

    public function allows(AccessType $access): bool
    {
        return in_array($access->baseAccess(), $this->grants, true);
    }

    /**
     * @return list<AccessType>
     */
    private static function looking(): array
    {
        return [
            AccessType::Read,
            AccessType::Search,
        ];
    }

    /**
     * @return list<AccessType>
     */
    private static function changing(): array
    {
        return [
            AccessType::Create,
            AccessType::Edit,
            AccessType::Delete,
        ];
    }

    /**
     * @return list<AccessType>
     */
    private static function running(): array
    {
        return [
            AccessType::Execute,
            AccessType::Test,
            AccessType::Build,
        ];
    }

    /**
     * @return list<AccessType>
     */
    private static function journalWork(): array
    {
        return [
            AccessType::Read,
            AccessType::Search,
            AccessType::Create,
            AccessType::Edit,
        ];
    }

    /**
     * @return list<AccessType>
     */
    private static function agentAccess(): array
    {
        return [
            ...self::looking(),
            ...self::changing(),
            AccessType::Delegate,
            ...self::running(),
        ];
    }

    /**
     * @return list<AccessType>
     */
    private static function workerAccess(): array
    {
        return [
            ...self::journalWork(),
            ...self::running(),
        ];
    }

    private static function workspaceHostAccess(): HostAccess
    {
        $access = [
            ...self::looking(),
            ...self::changing(),
            ...self::running(),
        ];

        return HostAccess::root('.', $access);
    }

    private function processGrants(): ProcessGrant
    {
        if ($this->canChangeWorkspaceFiles()) {
            return ProcessGrant::everything();
        }

        return ProcessGrant::readingOnly();
    }

    private static function isSystemProfile(ProfileBase $base): bool
    {
        return (bool) ($base->isSystem);
    }
}

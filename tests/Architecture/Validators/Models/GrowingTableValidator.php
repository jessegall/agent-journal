<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model whose table nobody decided on: it neither implements Prunable, so only its newest rows are kept, nor stands
 * here among the models that keep every row, with the reason. A Prunable model must also be registered, or its rows are
 * never deleted. Each fault is "file<TAB>fault".
 *
 * @extends CodeValidator<array{fact: string, name: string, file: string}>
 */
final readonly class GrowingTableValidator extends CodeValidator
{
    /**
     * Why the texts of the journal stay, which only get more.
     */
    private const string WRITTEN = 'what a user or an agent wrote, or what came of it';

    /**
     * Why the agents and their runs stay, which only get more.
     */
    private const string WORKERS = 'who works in the journal, and each run they made: messages, steps and commands name them';

    /**
     * The models that keep every row, by the reason they do.
     */
    private const array KEPT = [
        self::WRITTEN => [
            'AddressRequest',
            'Artifact',
            'ArtifactVisitor',
            'ArtifactVisitorComment',
            'PluginProposal',
            'AutomationDraft',
            'Book',
            'BookChapter',
            'BookPage',
            'BookPageReading',
            'BookPageRevision',
            'Comment',
            'CommentReceipt',
            'ChatStartReceipt',
            'ChatAccount',
            'ChatProject',
            'ChatRepository',
            'RepositoryGrant',
            'RepositoryRequest',
            'ServiceIcon',
            'DescribedService',
            'Document',
            'DocumentRevision',
            'Draft',
            'FindingTask',
            'Inbox',
            'InboxMember',
            'IntegrationVersion',
            'Link',
            'LinkedMessage',
            'Memory',
            'Metric',
            'MetricPoint',
            'MetricPointChange',
            'Message',
            'MessageReaction',
            'MessageReader',
            'MessageReceipt',
            'Note',
            'Notification',
            'Phase',
            'PhaseTask',
            'Plan',
            'Question',
            'RecordShare',
            'RecordTransfer',
            'RemovedText',
            'Script',
            'ScriptRevision',
            'ScriptStoreValue',
            'Skill',
            'SkillRevision',
            'WorkMessage',
            'Tag',
            'TaggedRecord',
            'Task',
            'TaskLog',
            'TaskProjectChoice',
            'Upload',
            'UserInstruction',
            'UserInstructionRevision',
        ],
        'a choice of a user, or what they set up' => [
            'Account',
            'AgentProfile',
            'Automation',
            'ChatCardPlacement',
            'ChatPin',
            'ChatPinOpening',
            'ChatPreference',
            'ChatSettings',
            'DomainSwitch',
            'Extension',
            'PendingExtensionChange',
            'IntegrationAccount',
            'JournalInvite',
            'JournalLink',
            'JournalTunnel',
            'MachineKeys',
            'MachineOffer',
            'MachineProgram',
            'LearnedClassification',
            'Plugin',
            'PluginDashboard',
            'PluginRelease',
            'Profile',
            'Project',
            'ProjectCheckout',
            'ProjectGithubAccount',
            'ProjectLink',
            'ProjectPlugin',
            'Secret',
            'SettingValue',
            'SetupRun',
            'ToolkitEntry',
            'ToolkitImage',
            'ToolkitImageChoice',
            'ToolkitRevision',
            'User',
        ],
        self::WORKERS => [
            'Actor',
            'ActorPresence',
            'Agent',
            'AgentServiceLimit',
            'AgentAssignment',
            'AgentSession',
            'AgentStart',
            'DriverRun',
            'DriverRunSubject',
            'NativeOccurrence',
            'ProcessSubject',
            'RemoteMember',
            'TerminalChat',
            'WorkScope',
        ],
        'rows that go with the record they belong to, of which only the newest are kept' => [
            'AutomationRun',
            'PluginFinding',
            'PluginReview',
        ],
        'rows that go by themselves once they are handled' => [
            'AgentActivity',
            'SharedCopy',
            'ActorFrame',
            'ArtifactFile',
            'ArtifactFileRemoval',
            'ArtifactPlayTicket',
            'ArtifactRelease',
            'DemoTicket',
            'ToolCard',
            'DriverImageUse',
            'HealthAlert',
            'HealthPoint',
            'IntegrationChange',
            'LinkChange',
            'StorageLock',
        ],
        'one row for each thing a user starts, which says how that thing stands now' => [
            'SharedLinkLease',
            'SharedLink',
            'AccountLogin',
            'AgentPublication',
            'ArtifactLink',
            'ArtifactLinkLease',
            'ArtifactPlaying',
            'DriverImage',
            'FolderDocker',
            'MachineLineRequest',
            'ProjectBackup',
            'ProjectFolderAgent',
            'ProjectLeftover',
            'ProjectStorage',
            'ProjectTransfer',
            'PublicationVersion',
            'RepositoryImport',
            'RepositoryPublication',
            'ScratchVolume',
            'StorageOperation',
            'ToolkitArchive',
            'ToolkitAttempt',
            'ToolkitBuild',
            'ToolkitProbe',
            'UnusedVolume',
        ],
    ];

    /**
     * The fact of a model that keeps every row.
     */
    private const string TABLE = 'table';

    /**
     * The fact of a model of which only the newest rows are kept.
     */
    private const string PRUNABLE = 'prunable';

    /**
     * The fact of a class a registry adds.
     */
    private const string REGISTERED = 'registered';

    /**
     * The argument in which a registry names its extensions.
     */
    private const string EXTENSIONS = 'extensions';

    /**
     * @param  array<string, list<string>>  $kept  the models that keep every row, by the reason they do
     */
    public function __construct(private array $kept = self::KEPT) {}

    // ----------[ Getters ]----------

    /**
     * The models that keep every row and get more of them for as long as the journal is used.
     *
     * @return list<string>
     */
    public static function growing(): array
    {
        return [...self::KEPT[self::WRITTEN], ...self::KEPT[self::WORKERS]];
    }

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'growing-tables:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::hasAttribute($class, 'Table')) {
                $fact = self::isPrunable($class) ? self::PRUNABLE : self::TABLE;

                $facts[] = [
                    'fact' => $fact,
                    'name' => (string) $class->name,
                    'file' => self::relative($file->path),
                ];
            }

            if (self::hasAttribute($class, 'Registers')) {
                $facts = [...$facts, ...self::registeredIn($class, self::relative($file->path))];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge(...array_values($facts));
        $registered = array_column(array_filter($all, self::isRegistration(...)), 'name');
        $kept = array_merge(...array_values($this->kept));
        $faults = [];

        foreach ($all as ['fact' => $fact, 'name' => $name, 'file' => $file]) {
            $isListed = in_array($name, $kept, true);

            if ($fact === self::TABLE && ! $isListed) {
                $faults[] = "{$file}\tkeeps every row for no given reason";
            }

            if ($fact === self::PRUNABLE && ! in_array($name, $registered, true)) {
                $faults[] = "{$file}\tis Prunable but not registered";
            }

            if ($fact === self::PRUNABLE && $isListed) {
                $faults[] = "{$file}\tis Prunable and listed as kept";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let a model whose table grows by itself implement Prunable, and name it among the extensions of its '
            .'domain. A model that keeps every row goes in GrowingTableValidator::KEPT under its reason.';
    }

    // ----------[ Internals ]----------

    /**
     * Whether the fact names a class a registry adds.
     *
     * @param  array{fact: string, name: string, file: string}  $fact
     * @return bool
     */
    private static function isRegistration(array $fact): bool
    {
        return $fact['fact'] === self::REGISTERED;
    }

    /**
     * The path of the file from the project's folder.
     */
    private static function relative(string $path): string
    {
        return Str::after($path, base_path().'/');
    }

    /**
     * The classes a registry adds as an extension, in its attribute or in the lists it spreads there. A class it names
     * for anything else, such as a model, is not among them: only an extension that is Prunable is ever cleaned up.
     *
     * @param  Class_  $registry
     * @param  string  $file
     * @return list<array{fact: string, name: string, file: string}>
     */
    private static function registeredIn(Class_ $registry, string $file): array
    {
        $registered = [];

        foreach (self::namesIn($registry, self::extensionsOf($registry)) as $name) {
            $registered[] = [
                'fact' => self::REGISTERED,
                'name' => $name,
                'file' => $file,
            ];
        }

        return $registered;
    }

    /**
     * The values the registry's attribute gives as extensions.
     *
     * @param  Class_  $registry
     * @return list<Arg>
     */
    private static function extensionsOf(Class_ $registry): array
    {
        return array_values(array_filter(
            NodeIndex::findInstanceOf($registry->attrGroups, Arg::class),
            static fn (Arg $argument): bool => $argument->name?->toString() === self::EXTENSIONS,
        ));
    }

    /**
     * The short names of the classes in the nodes, with those of each constant of the registry they spread.
     *
     * @param  Class_  $registry
     * @param  list<Node>  $nodes
     * @return list<string>
     */
    private static function namesIn(Class_ $registry, array $nodes): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($nodes, ClassConstFetch::class) as $fetch) {
            $constant = $fetch->name instanceof Identifier ? $fetch->name->toString() : '';

            if ($constant !== 'class') {
                $names = [...$names, ...self::namesIn($registry, self::valuesOf($registry, $constant))];
            } elseif ($fetch->class instanceof Name) {
                $names[] = $fetch->class->getLast();
            }
        }

        return $names;
    }

    /**
     * The value of the registry's constant of the name.
     *
     * @param  Class_  $registry
     * @param  string  $constant
     * @return list<Node>
     */
    private static function valuesOf(Class_ $registry, string $constant): array
    {
        $values = [];

        foreach (NodeIndex::findInstanceOf($registry->stmts, Const_::class) as $declared) {
            if ($declared->name->toString() === $constant) {
                $values[] = $declared->value;
            }
        }

        return $values;
    }

    /**
     * Whether the class implements Prunable.
     */
    private static function isPrunable(Class_ $class): bool
    {
        return array_any($class->implements, static fn (Name $contract): bool => $contract->getLast() === 'Prunable');
    }

    /**
     * Whether the class carries the attribute of the short name.
     */
    private static function hasAttribute(Class_ $class, string $attribute): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $found) {
                if ($found->name->getLast() === $attribute) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a table nobody decided on and a Prunable model registered as anything but an extension are found',
                        ['tests/Fixtures/GrowingTables'],
                        [
                            "tests/Fixtures/GrowingTables/ForgottenLine.php\tis Prunable but not registered",
                            "tests/Fixtures/GrowingTables/LooseLine.php\tkeeps every row for no given reason",
                        ],
                        configuredValidator: new GrowingTableValidator(['what a user wrote' => ['KeptLine']]),
                    ),
                ];
            }
        };
    }
}

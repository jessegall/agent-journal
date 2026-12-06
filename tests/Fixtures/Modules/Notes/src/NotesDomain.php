<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssignableContributor;
use App\Bus\CommandScope;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\Contracts\CommandProvider;
use App\Bus\Contracts\CommandRuleProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Concerns\HasAssignableRecords;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\StateProvider;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\ShellClass;
use App\Skills\Contracts\SkillConditionProvider;
use App\Skills\Contracts\SkillProvider;
use App\Skills\Dtos\SkillConditionDefinition;
use Domain\Rules\RulesDomain;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\CommandMiddleware\AuditNote;
use Tests\Fixtures\Modules\Notes\CommandMiddleware\AuditRule;
use Tests\Fixtures\Modules\Notes\CommandMiddleware\RecordAll;
use Tests\Fixtures\Modules\Notes\CommandMiddleware\RecordWriteNote;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand;
use Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand;
use Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectCommand;
use Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailCommand;
use Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Links\NoteLinkSource;
use Tests\Fixtures\Modules\Notes\Links\NotePageLinkSource;
use Tests\Fixtures\Modules\Notes\Links\NoteSnapshotLinkSource;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\Models\NotePage;
use Tests\Fixtures\Modules\Notes\Models\NoteSnapshot;
use Tests\Fixtures\Modules\Notes\Policies\NotePolicy;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;
use Tests\Fixtures\Modules\Notes\Resolvers\CollectionChildren;
use Tests\Fixtures\Modules\Notes\Skills\HasNoteParameter;
use Tests\Fixtures\Modules\Notes\Skills\HasNotesCondition;
use Tests\Fixtures\Modules\Notes\Skills\NotesSkill;
use Tests\Fixtures\Modules\Notes\Support\NoteAssignmentSource;

/**
 * A module installed outside the domain folder, registered beside the domains only in the architecture fixtures.
 */
final class NotesDomain extends Domain implements
    AssignableContributor,
    CommandMiddlewareProvider,
    CommandProvider,
    CommandRuleProvider,
    LinkRecordProvider,
    NavigationProvider,
    PolicyProvider,
    SkillConditionProvider,
    SkillProvider,
    StateProvider
{
    use HasAssignableRecords;
    use HasLinkRecords;
    use HasStates;

    public function description(): string
    {
        return 'Notes an agent writes while it works: a module outside the domain folder.';
    }

    public function requires(): array
    {
        return [DispatchFixtureDomain::class, RulesDomain::class];
    }

    public function linkRecords(): array
    {
        return [
            Note::linkType() => NoteLinkSource::class,
            NotePage::linkType() => NotePageLinkSource::class,
            NoteSnapshot::linkType() => NoteSnapshotLinkSource::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                NotePolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
            ),
            new PolicyDefinition(
                NoteWorkPolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
            ),
        ];
    }

    public function states(): array
    {
        return [
            WriteNoteState::class,
            WatchNoteState::class,
            GuideNoteState::class,
        ];
    }

    public function assignableRecords(): array
    {
        return [Note::linkType() => NoteAssignmentSource::class];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('index', 'Notes', 'notes.index', Icon::Documents, position: 50)->children([
                NavigationItem::heading('collections', 'Collections', childrenResolver: CollectionChildren::class),
            ]),
        ];
    }

    public function commands(): array
    {
        return [
            WriteNoteCommand::class,
            AuditNoteCommand::class,
            PinNoteCommand::class,
            CopyNoteCommand::class,
            RefuseNoteCommand::class,
            RecordNoteEffectCommand::class,
            IgnoreFailedNoteCommand::class,
            OpenTransactionNoteCommand::class,
            UserNoteCommand::class,
            SystemNoteCommand::class,
            ClearNotesCommand::class,
            EngineNoteCommand::class,
            EngineCopyNoteCommand::class,
            KeepNoteCommand::class,
            RetainNoteCommand::class,
            LimitNoteCommand::class,
            CopyLimitNoteCommand::class,
            SetIntegerSettingThenFailCommand::class,
            CapacityNoteCommand::class,
            TwoRoomsNoteCommand::class,
            QueueNotesCommand::class,
            CatchNoteCommand::class,
        ];
    }

    public function skills(): array
    {
        return [NotesSkill::class];
    }

    public function skillConditions(): array
    {
        return [
            new SkillConditionDefinition('notes.has-notes', 1, HasNoteParameter::class, HasNotesCondition::class),
        ];
    }

    public function commandMiddleware(): array
    {
        return [
            MiddlewareDeclaration::around(RecordAll::class, CommandScope::all()),
            MiddlewareDeclaration::around(RecordWriteNote::class, CommandScope::command(WriteNoteCommand::class)),
            MiddlewareDeclaration::inside(AuditNote::class, CommandScope::ownedBy(self::class)),
            MiddlewareDeclaration::inside(AuditRule::class, CommandScope::ownedBy(RulesDomain::class)),
        ];
    }

    /**
     * The module's own command-line tool: notes-cli list only reads notes.
     *
     * @return list<ShellRule>
     */
    public function commandRules(): array
    {
        return [
            ShellRule::forProgram(
                'notes.notes-cli.list',
                new ProgramSpelling('notes-cli'),
                ['list'],
                ArgumentGrammar::options(['--all']),
                ShellClassSet::of(ShellClass::Read),
            ),
        ];
    }
}

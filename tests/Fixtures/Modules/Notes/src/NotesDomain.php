<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Assignments\Contracts\AssignableContributor;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\Contracts\CommandMiddlewareProvider;
use App\Deprecated\Bus\Contracts\CommandProvider;
use App\Deprecated\Bus\Contracts\CommandRuleProvider;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Deprecated\Domains\Concerns\HasAssignableRecords;
use App\Deprecated\Domains\Concerns\HasLinkRecords;
use App\Deprecated\Domains\Concerns\HasStates;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Deprecated\Records\Contracts\LinkRecordProvider;
use App\Deprecated\Records\Contracts\StateProvider;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Skills\Contracts\SkillConditionProvider;
use App\Deprecated\Skills\Contracts\SkillProvider;
use App\Deprecated\Skills\Dtos\SkillConditionDefinition;
use Domain\Rules\RulesDomain;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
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
use Tests\Fixtures\Modules\Notes\Middleware\AuditNote;
use Tests\Fixtures\Modules\Notes\Middleware\AuditRule;
use Tests\Fixtures\Modules\Notes\Middleware\RecordAll;
use Tests\Fixtures\Modules\Notes\Middleware\RecordWriteNote;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\Models\NotePage;
use Tests\Fixtures\Modules\Notes\Models\NoteSnapshot;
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

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [DispatchFixtureDomain::class, RulesDomain::class],
        );
    }

    public function linkRecords(): array
    {
        return [
            Note::linkType() => NoteLinkSource::class,
            NotePage::linkType() => NotePageLinkSource::class,
            NoteSnapshot::linkType() => NoteSnapshotLinkSource::class,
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

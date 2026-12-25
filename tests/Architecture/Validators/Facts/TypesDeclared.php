<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use App\Engine\Domains\DomainFolder;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The classes, interfaces, traits and enums a file declares, by full name, each marked whether it is an enum.
 *
 * @extends CodeValidator<array{name: string, enum: bool}>
 */
final readonly class TypesDeclared extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'types-declared-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $types = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $name = $type->namespacedName?->toString();

            if ($name !== null) {
                $types[] = [
                    'name' => $name,
                    'enum' => $type instanceof Enum_,
                ];
            }
        }

        return $types;
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('every class in a commands folder is a registered command', ['tests/Fixtures/Modules'], [
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Middleware\RecordFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Models\DispatchRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Api\NoteValue',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Contracts\NoteResolver',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Data\NoteSectionData',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteAudited',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NotePublished',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteRemoved',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteWritten',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteQuotaReached',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\GuideNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Controllers\NotesPageController',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Requests\CollectionRequest',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NotePageLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteSnapshotLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditTask',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\CallsNextTwice',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ChangesResult',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\LimitPlanStart',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordDispatcher',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordWriteNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefuseNoteAtQuota',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAfterRetirement',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesTasksCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SendsToUnknownInbox',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SkipsCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SwallowsFailure',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\TrimMessage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\UppercasesText',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\WriteRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\Note',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NotePage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteSnapshot',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NoteRecordReader',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NotesDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Providers\NotesServiceProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Resolvers\CollectionChildren',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNoteParameter',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNotesCondition',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\NotesSkill',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\AuditCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\CommandStepLog',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteAssignmentSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteEffectRecorder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteSummaryProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchesRemovedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WriteNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Tests\Fixtures\NoteFixtureBuilder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Exceptions\EntryRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedEntry',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain',
                            'enum' => false,
                        ],
                    ]),
                    new FixtureCase('the command attributes sit only on registered commands', ['tests/Fixtures/Modules'], [
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Middleware\RecordFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Models\DispatchRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Api\NoteValue',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Contracts\NoteResolver',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Data\NoteSectionData',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteAudited',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NotePublished',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteRemoved',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteWritten',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteQuotaReached',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\GuideNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Controllers\NotesPageController',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Requests\CollectionRequest',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NotePageLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteSnapshotLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditTask',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\CallsNextTwice',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ChangesResult',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\LimitPlanStart',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordDispatcher',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordWriteNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefuseNoteAtQuota',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAfterRetirement',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesTasksCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SendsToUnknownInbox',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SkipsCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SwallowsFailure',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\TrimMessage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\UppercasesText',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\WriteRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\Note',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NotePage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteSnapshot',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NoteRecordReader',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NotesDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Providers\NotesServiceProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Resolvers\CollectionChildren',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNoteParameter',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNotesCondition',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\NotesSkill',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\AuditCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\CommandStepLog',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteAssignmentSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteEffectRecorder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteSummaryProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchesRemovedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WriteNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Tests\Fixtures\NoteFixtureBuilder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Exceptions\EntryRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedEntry',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain',
                            'enum' => false,
                        ],
                    ]),
                    new FixtureCase('no handler or command middleware keeps static state', ['tests/Fixtures/Modules'], [
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Middleware\RecordFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\DispatchFixture\Models\DispatchRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Api\NoteValue',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CatchNote\CatchNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote\EngineCopyNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\EngineNote\EngineNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\KeepNote\KeepNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\QueueNotes\QueueNotesHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect\RecordNoteEffectHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RetainNote\RetainNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail\SetIntegerSettingThenFailHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\SystemNote\SystemNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote\TwoRoomsNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\UserNote\UserNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Contracts\NoteResolver',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Data\NoteSectionData',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteAudited',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NotePublished',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteRemoved',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Events\NoteWritten',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteQuotaReached',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\GuideNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Controllers\NotesPageController',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Http\Requests\CollectionRequest',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NotePageLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Links\NoteSnapshotLinkSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\AuditTask',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\CallsNextTwice',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ChangesResult',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\LimitPlanStart',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordDispatcher',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RecordWriteNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefuseNoteAtQuota',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAfterRetirement',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\RefusesAll',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesFixtureDispatch',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\ReplacesTasksCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SendsToUnknownInbox',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SkipsCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\SwallowsFailure',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\TrimMessage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\UppercasesText',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Middleware\WriteRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\Note',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NotePage',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Models\NoteSnapshot',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NoteRecordReader',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\NotesDomain',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Providers\NotesServiceProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Resolvers\CollectionChildren',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNoteParameter',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\HasNotesCondition',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Skills\NotesSkill',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\AuditCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\CommandStepLog',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteAssignmentSource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteEffectRecorder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Support\NoteSummaryProvider',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WatchesRemovedNote',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\WriteNoteState',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\Notes\Tests\Fixtures\NoteFixtureBuilder',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupHandler',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Exceptions\EntryRefused',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedEntry',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain',
                            'enum' => false,
                        ],
                    ]),
                    new FixtureCase('five shared fields and most of a resource are found', ['tests/Fixtures/DataOverlap'], [
                        [
                            'name' => 'Tests\Fixtures\DataOverlap\FirstPayload',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\DataOverlap\SecondPayload',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\DataOverlap\EntryResource',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\DataOverlap\EntryPreview',
                            'enum' => false,
                        ],
                        [
                            'name' => 'Tests\Fixtures\DataOverlap\EntryLabel',
                            'enum' => false,
                        ],
                    ]),
                ];
            }

            private const int SHARED_FIELD_MINIMUM = 5;

            private const int RESOURCE_FIELD_MINIMUM = 4;

            #[TimeLimit(seconds: 25, reason: 'It compares the declared fields of concrete Data, Dto and Resource classes.')]
            public function test_data_classes_share_fields_through_a_value_class(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];
                $found = self::mayFindAPairIn($folders) ? $this->overlaps($folders) : [];

                $findings = array_map(fn (array $pair) => implode(' and ', array_map(self::locationOf(...), $pair)), $found);

                $this->assertNoResults($findings, 'Extract the repeated properties into a shared value.');
            }

            public function test_five_shared_fields_and_most_of_a_resource_are_found(): void
            {
                $folder = 'tests/Fixtures/DataOverlap';

                require_once base_path($folder.'/ExamplePayloads.php');

                $overlaps = $this->overlaps([base_path($folder)]);

                $pairs = array_map(fn (array $pair) => array_map(class_basename(...), $pair), $overlaps);

                $this->assertSame([['FirstPayload', 'SecondPayload'], ['EntryResource', 'EntryPreview']], $pairs);
            }

            /**
             * @param  list<string>  $folders
             * @return list<array{class-string, class-string}>
             */
            private function overlaps(array $folders): array
            {
                /**
                 * @var list<class-string> $classes
                 */
                $classes = array_column(
                    array_merge(
                        ...array_values(CodeValidatorRegistry::findingsInFolders(TypesDeclared::class, $folders)),
                    ),
                    'name',
                );

                $fields = [];
                $resources = [];

                foreach ($classes as $class) {
                    if (! Reflector::isStrictSubtype($class, BaseData::class)) {
                        continue;
                    }

                    $type = Reflector::of($class);

                    if ($type->isAbstract()) {
                        continue;
                    }

                    $fields[$class] = self::fields($type);

                    if (Reflector::matchesType($class, Resource::class) && str_ends_with($type->shortName(), 'Resource')) {
                        $resources[$class] = substr($type->shortName(), 0, -strlen('Resource'));
                    }
                }

                $findings = [];
                $types = array_keys($fields);

                foreach (self::alikePairsOf(array_values($fields)) as $index => $alikeIndexes) {
                    foreach ($alikeIndexes as $alikeIndex) {
                        $first = $types[$index];
                        $second = $types[$alikeIndex];

                        if (self::isSharedByDesign($first, $second, $resources)) {
                            continue;
                        }

                        $shared = array_intersect_assoc($fields[$first], $fields[$second]);
                        $overlap = count(array_diff_key($shared, self::contractFieldsOf($first, $second)));

                        if ($overlap >= self::SHARED_FIELD_MINIMUM
                            || self::sharesResource($first, $second, $overlap, $resources, $fields)
                            || self::sharesResource($second, $first, $overlap, $resources, $fields)) {
                            $findings[] = [$first, $second];
                        }
                    }
                }

                return $findings;
            }

            /**
             * Whether a run that names changed files can report a pair: one of those files declares a class with fields
             * to compare. A run that names none reports them all.
             *
             * @param  list<string>  $folders
             * @return bool
             */
            private static function mayFindAPairIn(array $folders): bool
            {
                $changed = array_map(base_path(...), self::changedFiles());

                if ($changed === []) {
                    return true;
                }

                $facts = CodeValidatorRegistry::findingsInFolders(TypesDeclared::class, $folders);
                $declared = array_merge(...array_values(array_intersect_key($facts, array_flip($changed))));

                return array_any(
                    array_column($declared, 'name'),
                    static fn (string $class): bool => Reflector::isStrictSubtype($class, BaseData::class),
                );
            }

            /**
             * The types after each type that share enough fields with it to look at, both by their place in the list.
             *
             * @param  list<array<string, string>>  $fields  the type of each field, by its name, of each type
             * @return array<int, list<int>>
             */
            private static function alikePairsOf(array $fields): array
            {
                $holders = [];
                $pairs = [];

                foreach ($fields as $index => $typesByName) {
                    $sharedCounts = [];

                    foreach ($typesByName as $name => $type) {
                        foreach ($holders["{$name} {$type}"] ?? [] as $holder) {
                            $sharedCounts[$holder] = ($sharedCounts[$holder] ?? 0) + 1;
                        }

                        $holders["{$name} {$type}"][] = $index;
                    }

                    foreach ($sharedCounts as $holder => $count) {
                        if ($count >= self::RESOURCE_FIELD_MINIMUM) {
                            $pairs[$holder][] = $index;
                        }
                    }
                }

                ksort($pairs);

                return $pairs;
            }

            /**
             * Whether the two stand apart on purpose: they belong to two domains, or both follow their model.
             *
             * @param  class-string  $first
             * @param  class-string  $second
             * @param  array<string, string>  $resources
             * @return bool
             */
            private static function isSharedByDesign(string $first, string $second, array $resources): bool
            {
                return self::areInSeparateDomains($first, $second)
                    || self::followTheirModels($first, $second, $resources);
            }

            /**
             * The fields an interface both classes fill in asks of them, so the interface already states those once.
             *
             * @param  class-string  $first
             * @param  class-string  $second
             * @return array<string, true>
             */
            private static function contractFieldsOf(string $first, string $second): array
            {
                $fields = [];

                foreach (Reflector::of($first)->interfaces() as $interface) {
                    if (! Reflector::matchesType($second, $interface->name())) {
                        continue;
                    }

                    foreach ($interface->properties() as $property) {
                        $fields[$property->name()] = true;
                    }
                }

                return $fields;
            }

            /**
             * Whether the two repeat a model's columns because they have to: two Resources written from their models, or a
             * model's Resource and the values one of its methods takes.
             *
             * @param  class-string  $first
             * @param  class-string  $second
             * @param  array<string, string>  $resources
             * @return bool
             */
            private static function followTheirModels(string $first, string $second, array $resources): bool
            {
                if (isset($resources[$first], $resources[$second])) {
                    return true;
                }

                return self::isChangeOf($first, $second) || self::isChangeOf($second, $first);
            }

            /**
             * Whether a method of the Resource's model takes the values.
             *
             * @param  class-string  $values
             * @param  class-string  $resource
             * @return bool
             */
            private static function isChangeOf(string $values, string $resource): bool
            {
                $model = str_replace('\\Resources\\', '\\Models\\', substr($resource, 0, -strlen('Resource')));

                if (! Reflector::exists($model)) {
                    return false;
                }

                return array_any(Reflector::of($model)->methods(), self::takes(?, $values));
            }

            /**
             * Whether the method has a parameter of the class.
             *
             * @param  ReflectedMethod  $method
             * @param  class-string  $class
             * @return bool
             */
            private static function takes(ReflectedMethod $method, string $class): bool
            {
                $isOfClass = static fn (DeclaredType $type): bool => $type->isNamedAs($class);

                return array_any(
                    $method->parameters(),
                    static fn (ReflectedParameter $parameter): bool => $parameter->type()->filter(
                        $isOfClass,
                    )->isDefined(),
                );
            }

            /**
             * Whether the classes belong to two domains: a domain stands alone, so no class of one may hold what
             * another domain also declares.
             */
            private static function areInSeparateDomains(string $first, string $second): bool
            {
                $firstDomain = DomainFolder::nameOf($first);
                $secondDomain = DomainFolder::nameOf($second);
                $isDomain = str_starts_with($first, 'Domain\\') && str_starts_with($second, 'Domain\\');

                return $isDomain && $firstDomain !== $secondDomain;
            }

            /** @param Reflector<object> $type
             * @return array<string, string>
             */
            private static function fields(Reflector $type): array
            {
                $fields = [];

                foreach ($type->declaredProperties() as $property) {
                    $isField = $property->isPublic()
                        && ! $property->isStatic()
                        && ! $property->isMarkedWith(Computed::class);

                    if ($isField && ! self::isRelation($property)) {
                        $fields[$property->name()] = self::propertyType($property);
                    }
                }

                return $fields;
            }

            /**
             * Whether the property holds a relation the resource generator writes: a collection of resources, or
             * a resource; two resources of related models share those by design.
             */
            private static function isRelation(ReflectedProperty $property): bool
            {
                $type = self::propertyType($property);

                return $property->isMarkedWith(DataCollectionOf::class) || preg_match('/\w+Resource\b/', $type) === 1;
            }

            /**
             * @param  ReflectedProperty  $property
             * @return string
             */
            private static function propertyType(ReflectedProperty $property): string
            {
                return $property->type()->map(fn (DeclaredType $type) => $type->text)->getOrElse('');
            }

            /**
             * @param  class-string  $class
             */
            private static function locationOf(string $class): string
            {
                $file = Reflector::of($class)->fileName()->get();

                return substr($file, strlen(base_path()) + 1)." ({$class})";
            }

            /**
             * @param  string  $resource
             * @param  string  $other
             * @param  int  $overlap
             * @param  array<string, string>  $resources
             * @param  array<string, array<string, string>>  $fields
             * @return bool
             */
            private static function sharesResource(
                string $resource,
                string $other,
                int $overlap,
                array $resources,
                array $fields,
            ): bool {
                return $overlap >= self::RESOURCE_FIELD_MINIMUM && isset($resources[$resource])
                    && str_starts_with(class_basename($other), $resources[$resource])
                    && $overlap * 2 > count($fields[$resource]);
            }
        };
    }
}

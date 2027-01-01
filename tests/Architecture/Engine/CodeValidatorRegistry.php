<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;
use PHPUnit\TextUI\Configuration\Registry;
use RuntimeException;
use Tests\Architecture\Support\ExtensionNameWords;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Architecture\Validators\Architecture\AgentNoticeValidator;
use Tests\Architecture\Validators\Architecture\BaselineScan;
use Tests\Architecture\Validators\Architecture\BindingDefinitionScan;
use Tests\Architecture\Validators\Architecture\ClosedHookPointScan;
use Tests\Architecture\Validators\Architecture\CodeReadScan;
use Tests\Architecture\Validators\Architecture\ConfigKeyScan;
use Tests\Architecture\Validators\Architecture\ContainerTagScan;
use Tests\Architecture\Validators\Architecture\ContextMenuKeysValidator;
use Tests\Architecture\Validators\Architecture\CopyingFactoryScan;
use Tests\Architecture\Validators\Architecture\FileFunctionValidator;
use Tests\Architecture\Validators\Architecture\GeneratedCodeValidator;
use Tests\Architecture\Validators\Architecture\GlobalEventValidator;
use Tests\Architecture\Validators\Architecture\GuessedStatusValidator;
use Tests\Architecture\Validators\Architecture\HttpContainerAccessScan;
use Tests\Architecture\Validators\Architecture\JournalCallScan;
use Tests\Architecture\Validators\Architecture\KeptServiceValidator;
use Tests\Architecture\Validators\Architecture\ListenerRecordWriteValidator;
use Tests\Architecture\Validators\Architecture\LockFreeValidator;
use Tests\Architecture\Validators\Architecture\MenuActionParityValidator;
use Tests\Architecture\Validators\Architecture\MessageLineValidator;
use Tests\Architecture\Validators\Architecture\MethodEffectScan;
use Tests\Architecture\Validators\Architecture\ParserMakingScan;
use Tests\Architecture\Validators\Architecture\QueuedListenerValidator;
use Tests\Architecture\Validators\Architecture\RawNavigationScan;
use Tests\Architecture\Validators\Architecture\RawReflectionScan;
use Tests\Architecture\Validators\Architecture\RawSqlScan;
use Tests\Architecture\Validators\Architecture\RequestServiceScan;
use Tests\Architecture\Validators\Architecture\SharedCodeValidator;
use Tests\Architecture\Validators\Architecture\SharedServiceValidator;
use Tests\Architecture\Validators\Architecture\SilentMutationScan;
use Tests\Architecture\Validators\Architecture\StateBehaviourScan;
use Tests\Architecture\Validators\Architecture\StateEffectScan;
use Tests\Architecture\Validators\Architecture\StateEventActorValidator;
use Tests\Architecture\Validators\Architecture\StatePushValidator;
use Tests\Architecture\Validators\Architecture\StateSectionValidator;
use Tests\Architecture\Validators\Architecture\StaticCacheScan;
use Tests\Architecture\Validators\Architecture\StaticFactoryScan;
use Tests\Architecture\Validators\Architecture\StatusNamedStateScan;
use Tests\Architecture\Validators\Architecture\TableScan;
use Tests\Architecture\Validators\Architecture\ToolRuleStateValidator;
use Tests\Architecture\Validators\Architecture\TransactionSqlScan;
use Tests\Architecture\Validators\Architecture\TurnLineValidator;
use Tests\Architecture\Validators\Architecture\UndocumentedMutationScan;
use Tests\Architecture\Validators\Architecture\UniqueJobValidator;
use Tests\Architecture\Validators\CodeStyle\ArrayLineValidator;
use Tests\Architecture\Validators\CodeStyle\AttributeOrderValidator;
use Tests\Architecture\Validators\CodeStyle\BindingRulesValidator;
use Tests\Architecture\Validators\CodeStyle\ChoiceChainValidator;
use Tests\Architecture\Validators\CodeStyle\CollectionArrayScan;
use Tests\Architecture\Validators\CodeStyle\CollectionValuesValidator;
use Tests\Architecture\Validators\CodeStyle\ComparedValueScan;
use Tests\Architecture\Validators\CodeStyle\ConstantDocumentationValidator;
use Tests\Architecture\Validators\CodeStyle\ConstructorShapeScan;
use Tests\Architecture\Validators\CodeStyle\ConstructorThrowScan;
use Tests\Architecture\Validators\CodeStyle\EmptyDefaultScan;
use Tests\Architecture\Validators\CodeStyle\EnumComparisonValidator;
use Tests\Architecture\Validators\CodeStyle\FilledOptionValidator;
use Tests\Architecture\Validators\CodeStyle\FindAttributeValidator;
use Tests\Architecture\Validators\CodeStyle\FluentChainValidator;
use Tests\Architecture\Validators\CodeStyle\ForwardingClosureValidator;
use Tests\Architecture\Validators\CodeStyle\ForwardingConstantScan;
use Tests\Architecture\Validators\CodeStyle\GeneratorReturnValidator;
use Tests\Architecture\Validators\CodeStyle\GlobalImportValidator;
use Tests\Architecture\Validators\CodeStyle\ImportAliasValidator;
use Tests\Architecture\Validators\CodeStyle\InlineArgumentScan;
use Tests\Architecture\Validators\CodeStyle\InlineLocalValidator;
use Tests\Architecture\Validators\CodeStyle\MappedCollectionScan;
use Tests\Architecture\Validators\CodeStyle\MethodBodyRunValidator;
use Tests\Architecture\Validators\CodeStyle\MixedDocumentationValidator;
use Tests\Architecture\Validators\CodeStyle\NamedIfScan;
use Tests\Architecture\Validators\CodeStyle\NegatedConditionScan;
use Tests\Architecture\Validators\CodeStyle\NegatedFilterScan;
use Tests\Architecture\Validators\CodeStyle\NestedCallScan;
use Tests\Architecture\Validators\CodeStyle\NestedClosureScan;
use Tests\Architecture\Validators\CodeStyle\NoneArgumentValidator;
use Tests\Architecture\Validators\CodeStyle\NullableOptionScan;
use Tests\Architecture\Validators\CodeStyle\OptionalInterfaceScan;
use Tests\Architecture\Validators\CodeStyle\OptionComparisonValidator;
use Tests\Architecture\Validators\CodeStyle\OptionImportValidator;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tests\Architecture\Validators\CodeStyle\OptionTernaryValidator;
use Tests\Architecture\Validators\CodeStyle\OverrideAttributeValidator;
use Tests\Architecture\Validators\CodeStyle\ParameterTagValidator;
use Tests\Architecture\Validators\CodeStyle\PositiveQuestionValidator;
use Tests\Architecture\Validators\CodeStyle\PublicMethodDeclarationScan;
use Tests\Architecture\Validators\CodeStyle\PublicMethodStoryScan;
use Tests\Architecture\Validators\CodeStyle\ReadTimeTypeTestScan;
use Tests\Architecture\Validators\CodeStyle\RenamingToArrayScan;
use Tests\Architecture\Validators\CodeStyle\RepeatedInterfaceValidator;
use Tests\Architecture\Validators\CodeStyle\ReturnedCallLayoutValidator;
use Tests\Architecture\Validators\CodeStyle\ReturnTagValidator;
use Tests\Architecture\Validators\CodeStyle\ScriptShapeValidator;
use Tests\Architecture\Validators\CodeStyle\SectionDividerValidator;
use Tests\Architecture\Validators\CodeStyle\SingleKeySpreadValidator;
use Tests\Architecture\Validators\CodeStyle\SingleUseIfConditionScan;
use Tests\Architecture\Validators\CodeStyle\SourceShapedValueScan;
use Tests\Architecture\Validators\CodeStyle\StandaloneAttributeValidator;
use Tests\Architecture\Validators\CodeStyle\StandaloneTernaryValidator;
use Tests\Architecture\Validators\CodeStyle\StatementSpacingValidator;
use Tests\Architecture\Validators\CodeStyle\StateQuestionValidator;
use Tests\Architecture\Validators\CodeStyle\StringLiteralScan;
use Tests\Architecture\Validators\CodeStyle\SureOptionFilterValidator;
use Tests\Architecture\Validators\CodeStyle\SwallowedFailureScan;
use Tests\Architecture\Validators\CodeStyle\TernaryReturnValidator;
use Tests\Architecture\Validators\CodeStyle\TernaryWorkScan;
use Tests\Architecture\Validators\CodeStyle\TestedFallbackValidator;
use Tests\Architecture\Validators\CodeStyle\ThrowOnlyGuardScan;
use Tests\Architecture\Validators\CodeStyle\TrailingNullScan;
use Tests\Architecture\Validators\CodeStyle\UnpackedObjectValidator;
use Tests\Architecture\Validators\CodeStyle\UntypedConstantScan;
use Tests\Architecture\Validators\CodeStyle\UnusedParameterValidator;
use Tests\Architecture\Validators\Data\BlankStringValidator;
use Tests\Architecture\Validators\Data\BooleanOptionValidator;
use Tests\Architecture\Validators\Data\BuildableValueValidator;
use Tests\Architecture\Validators\Data\CommandDataValidator;
use Tests\Architecture\Validators\Data\ConstructorValidationValidator;
use Tests\Architecture\Validators\Data\ContextualDataValidator;
use Tests\Architecture\Validators\Data\DataClassScan;
use Tests\Architecture\Validators\Data\DataExitScan;
use Tests\Architecture\Validators\Data\DataExitValidator;
use Tests\Architecture\Validators\Data\EmptyBuildValidator;
use Tests\Architecture\Validators\Data\EnumValueStringValidator;
use Tests\Architecture\Validators\Data\EnvironmentArrayValidator;
use Tests\Architecture\Validators\Data\FormattedDatesValidator;
use Tests\Architecture\Validators\Data\HandBuiltValueValidator;
use Tests\Architecture\Validators\Data\IdPropertyRuleValidator;
use Tests\Architecture\Validators\Data\InstanceComparisonValidator;
use Tests\Architecture\Validators\Data\JournalBaseValidator;
use Tests\Architecture\Validators\Data\JsonDecodeScan;
use Tests\Architecture\Validators\Data\KeyedDtoValidator;
use Tests\Architecture\Validators\Data\KeyedReadValidator;
use Tests\Architecture\Validators\Data\ManualDataMappingValidator;
use Tests\Architecture\Validators\Data\NullableTypeValidator;
use Tests\Architecture\Validators\Data\OmittedValueValidator;
use Tests\Architecture\Validators\Data\OneValueBuildValidator;
use Tests\Architecture\Validators\Data\OptionCastAttributeValidator;
use Tests\Architecture\Validators\Data\OptionUnionValidator;
use Tests\Architecture\Validators\Data\ReferenceStringValidator;
use Tests\Architecture\Validators\Data\StoredOptionCastValidator;
use Tests\Architecture\Validators\Data\TypeShapeScan;
use Tests\Architecture\Validators\Data\ValidationAttributeListValidator;
use Tests\Architecture\Validators\Data\ValueConstructorScan;
use Tests\Architecture\Validators\Data\ValueRulesValidator;
use Tests\Architecture\Validators\Data\WireArrayScan;
use Tests\Architecture\Validators\Domains\AgentColumnValidator;
use Tests\Architecture\Validators\Domains\AgentStartValidator;
use Tests\Architecture\Validators\Domains\AgentWaitValidator;
use Tests\Architecture\Validators\Domains\ApiCommandValidator;
use Tests\Architecture\Validators\Domains\ApiMethodValidator;
use Tests\Architecture\Validators\Domains\ApiModelReturnValidator;
use Tests\Architecture\Validators\Domains\ApiOrFailValidator;
use Tests\Architecture\Validators\Domains\AppLayerValidator;
use Tests\Architecture\Validators\Domains\AuthenticatedActorValidator;
use Tests\Architecture\Validators\Domains\CommandDataIdsValidator;
use Tests\Architecture\Validators\Domains\CommandHandlerPairValidator;
use Tests\Architecture\Validators\Domains\CommandIdReadValidator;
use Tests\Architecture\Validators\Domains\CommandIdScan;
use Tests\Architecture\Validators\Domains\CommandReturnValidator;
use Tests\Architecture\Validators\Domains\CoreDomainRequirementValidator;
use Tests\Architecture\Validators\Domains\CoreNamesDomainValidator;
use Tests\Architecture\Validators\Domains\DeadCodeValidator;
use Tests\Architecture\Validators\Domains\DomainApiValidator;
use Tests\Architecture\Validators\Domains\DomainBoundaryValidator;
use Tests\Architecture\Validators\Domains\DomainCommandYieldValidator;
use Tests\Architecture\Validators\Domains\DomainCycleValidator;
use Tests\Architecture\Validators\Domains\DomainEventListenerValidator;
use Tests\Architecture\Validators\Domains\DomainListValidator;
use Tests\Architecture\Validators\Domains\DomainRequirementValidator;
use Tests\Architecture\Validators\Domains\EngineQueryValidator;
use Tests\Architecture\Validators\Domains\EventGroupValidator;
use Tests\Architecture\Validators\Domains\ExtensionNamedInJournalValidator;
use Tests\Architecture\Validators\Domains\ExtensionNameValidator;
use Tests\Architecture\Validators\Domains\ExtensionShapeValidator;
use Tests\Architecture\Validators\Domains\ExtensionShorteningValidator;
use Tests\Architecture\Validators\Domains\FixedFactMethodValidator;
use Tests\Architecture\Validators\Domains\ForeignCommandValidator;
use Tests\Architecture\Validators\Domains\ForeignCreationValidator;
use Tests\Architecture\Validators\Domains\ForeignMessageValidator;
use Tests\Architecture\Validators\Domains\ForeignUseValidator;
use Tests\Architecture\Validators\Domains\ForeignWriteValidator;
use Tests\Architecture\Validators\Domains\HandlerAssertValidator;
use Tests\Architecture\Validators\Domains\HandlerChildReadValidator;
use Tests\Architecture\Validators\Domains\HandlerCommandFirstValidator;
use Tests\Architecture\Validators\Domains\HandlerReturnsRecordValidator;
use Tests\Architecture\Validators\Domains\InboxOwnershipScan;
use Tests\Architecture\Validators\Domains\JoinedCommandValidator;
use Tests\Architecture\Validators\Domains\KeyPermitValidator;
use Tests\Architecture\Validators\Domains\ListedProviderValidator;
use Tests\Architecture\Validators\Domains\OptionalCoreDomainValidator;
use Tests\Architecture\Validators\Domains\OptionalDomainReturnValidator;
use Tests\Architecture\Validators\Domains\OptionalDomainValidator;
use Tests\Architecture\Validators\Domains\OutsideWorkValidator;
use Tests\Architecture\Validators\Domains\PolicyDeclarationValidator;
use Tests\Architecture\Validators\Domains\QueueOnlyCommandValidator;
use Tests\Architecture\Validators\Domains\RecordCommandCopyValidator;
use Tests\Architecture\Validators\Domains\RecordTypeNameValidator;
use Tests\Architecture\Validators\Domains\RecordVerbValidator;
use Tests\Architecture\Validators\Domains\RelayCommandValidator;
use Tests\Architecture\Validators\Domains\RequiredDomainUseValidator;
use Tests\Architecture\Validators\Domains\ScriptWordValidator;
use Tests\Architecture\Validators\Domains\SingleDomainUseValidator;
use Tests\Architecture\Validators\Domains\StoreContractValidator;
use Tests\Architecture\Validators\Domains\StoreQueryValidator;
use Tests\Architecture\Validators\Domains\ToolCommandValidator;
use Tests\Architecture\Validators\Domains\ToolDataValidator;
use Tests\Architecture\Validators\Domains\ToolPolicyValidator;
use Tests\Architecture\Validators\Domains\UnlistedStateValidator;
use Tests\Architecture\Validators\Domains\UnusedCommandPropertyValidator;
use Tests\Architecture\Validators\Domains\UserTableValidator;
use Tests\Architecture\Validators\Facts\CallGraphScan;
use Tests\Architecture\Validators\Facts\CallScan;
use Tests\Architecture\Validators\Facts\InterfacesDeclared;
use Tests\Architecture\Validators\Facts\NamespacesDeclared;
use Tests\Architecture\Validators\Facts\TraitsUsed;
use Tests\Architecture\Validators\Frontend\AddressQueryReadValidator;
use Tests\Architecture\Validators\Frontend\BareReloadValidator;
use Tests\Architecture\Validators\Frontend\BrowserEventValidator;
use Tests\Architecture\Validators\Frontend\ButtonElementValidator;
use Tests\Architecture\Validators\Frontend\CodeColouringValidator;
use Tests\Architecture\Validators\Frontend\ComponentSectionValidator;
use Tests\Architecture\Validators\Frontend\ConditionChainValidator;
use Tests\Architecture\Validators\Frontend\ConstantNameValidator;
use Tests\Architecture\Validators\Frontend\CopiedFunctionValidator;
use Tests\Architecture\Validators\Frontend\DerivedPropertyValidator;
use Tests\Architecture\Validators\Frontend\FrontendDeliveryValidator;
use Tests\Architecture\Validators\Frontend\FrontendFolderValidator;
use Tests\Architecture\Validators\Frontend\FrontendGlobScan;
use Tests\Architecture\Validators\Frontend\FrontendImportScan;
use Tests\Architecture\Validators\Frontend\FrontendImportValidator;
use Tests\Architecture\Validators\Frontend\FrontendInventedValueValidator;
use Tests\Architecture\Validators\Frontend\HandWrittenScreenValidator;
use Tests\Architecture\Validators\Frontend\InlineValueValidator;
use Tests\Architecture\Validators\Frontend\LibraryLookValidator;
use Tests\Architecture\Validators\Frontend\LibraryReuseValidator;
use Tests\Architecture\Validators\Frontend\MenuKeyActionValidator;
use Tests\Architecture\Validators\Frontend\NullComparisonValidator;
use Tests\Architecture\Validators\Frontend\PaddedSlotValidator;
use Tests\Architecture\Validators\Frontend\PageChangeListenerValidator;
use Tests\Architecture\Validators\Frontend\PagePollValidator;
use Tests\Architecture\Validators\Frontend\PageTabsValidator;
use Tests\Architecture\Validators\Frontend\PreservedTextValidator;
use Tests\Architecture\Validators\Frontend\RouterWriteValidator;
use Tests\Architecture\Validators\Frontend\ScreenWriteValidator;
use Tests\Architecture\Validators\Frontend\ScriptChoiceValidator;
use Tests\Architecture\Validators\Frontend\ScriptKeyValidator;
use Tests\Architecture\Validators\Frontend\SettingsPageLookValidator;
use Tests\Architecture\Validators\Frontend\SharedMarkupValidator;
use Tests\Architecture\Validators\Frontend\TemplateDepthValidator;
use Tests\Architecture\Validators\Frontend\TerminalMenuComponentValidator;
use Tests\Architecture\Validators\Infrastructure\ApiBuiltImageValidator;
use Tests\Architecture\Validators\Infrastructure\AwkUseValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeAgentDaemonIdRangeValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeAgentDaemonSubnetValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeCredentialValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeDevelopmentValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeDockerMarksValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeEnvironmentValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeRestartPolicyValidator;
use Tests\Architecture\Validators\Infrastructure\DockerCreationValidator;
use Tests\Architecture\Validators\Infrastructure\DockerfileCacheValidator;
use Tests\Architecture\Validators\Infrastructure\DockerImportValidator;
use Tests\Architecture\Validators\Infrastructure\DriverKeyValidator;
use Tests\Architecture\Validators\Infrastructure\EnvironmentVariableValidator;
use Tests\Architecture\Validators\Infrastructure\GatewayDriversImageValidator;
use Tests\Architecture\Validators\Infrastructure\HandBuiltRequestValidator;
use Tests\Architecture\Validators\Infrastructure\HookAttributeValidator;
use Tests\Architecture\Validators\Infrastructure\ImageInstructionValidator;
use Tests\Architecture\Validators\Infrastructure\MigrationBesideOldVersionValidator;
use Tests\Architecture\Validators\Infrastructure\PublishedPortValidator;
use Tests\Architecture\Validators\Infrastructure\ScriptDockerMarksValidator;
use Tests\Architecture\Validators\Infrastructure\ShellFunctionCallValidator;
use Tests\Architecture\Validators\Infrastructure\ShellJqHomeValidator;
use Tests\Architecture\Validators\Infrastructure\ShellScriptValidator;
use Tests\Architecture\Validators\Infrastructure\ShippedMigrationValidator;
use Tests\Architecture\Validators\Models\AccessorReadValidator;
use Tests\Architecture\Validators\Models\ArrayCastValidator;
use Tests\Architecture\Validators\Models\ChangeEventValidator;
use Tests\Architecture\Validators\Models\CheckedRecordsValidator;
use Tests\Architecture\Validators\Models\ChildCreationValidator;
use Tests\Architecture\Validators\Models\ClearableOptionValidator;
use Tests\Architecture\Validators\Models\ClearRunValidator;
use Tests\Architecture\Validators\Models\ColumnJsonValidator;
use Tests\Architecture\Validators\Models\ConstructorOrderValidator;
use Tests\Architecture\Validators\Models\EnumColumnValueValidator;
use Tests\Architecture\Validators\Models\FirstWrappedInOptionValidator;
use Tests\Architecture\Validators\Models\ForeignEventValidator;
use Tests\Architecture\Validators\Models\GivenDataValidator;
use Tests\Architecture\Validators\Models\GrowingTableValidator;
use Tests\Architecture\Validators\Models\HandedActorValidator;
use Tests\Architecture\Validators\Models\HandedModelValidator;
use Tests\Architecture\Validators\Models\HandedPieceValidator;
use Tests\Architecture\Validators\Models\HandWrittenFindByIdValidator;
use Tests\Architecture\Validators\Models\HandWrittenLinkTypeValidator;
use Tests\Architecture\Validators\Models\IdColumnValidator;
use Tests\Architecture\Validators\Models\IdRelationValidator;
use Tests\Architecture\Validators\Models\JoinedCastValidator;
use Tests\Architecture\Validators\Models\LinkAssignmentValidator;
use Tests\Architecture\Validators\Models\LinkSetterValidator;
use Tests\Architecture\Validators\Models\LooseValueOrderValidator;
use Tests\Architecture\Validators\Models\ModelAccessorValidator;
use Tests\Architecture\Validators\Models\ModelAssignCallValidator;
use Tests\Architecture\Validators\Models\ModelChangeCallerValidator;
use Tests\Architecture\Validators\Models\ModelClauseValidator;
use Tests\Architecture\Validators\Models\ModelCommandBoundaryValidator;
use Tests\Architecture\Validators\Models\ModelConstructorArgumentValidator;
use Tests\Architecture\Validators\Models\ModelConstructorValidator;
use Tests\Architecture\Validators\Models\ModelCreateDefaultValidator;
use Tests\Architecture\Validators\Models\ModelCreateThenReadScan;
use Tests\Architecture\Validators\Models\ModelMutationArgumentValidator;
use Tests\Architecture\Validators\Models\ModelReadValidator;
use Tests\Architecture\Validators\Models\ModelResourceScan;
use Tests\Architecture\Validators\Models\ModelSectionValidator;
use Tests\Architecture\Validators\Models\ModelThrowValidator;
use Tests\Architecture\Validators\Models\ModelTimestampCastValidator;
use Tests\Architecture\Validators\Models\ModelWriteScan;
use Tests\Architecture\Validators\Models\MorphKeyScan;
use Tests\Architecture\Validators\Models\NullAttributeValidator;
use Tests\Architecture\Validators\Models\NullColumnValidator;
use Tests\Architecture\Validators\Models\OptionCastNameValidator;
use Tests\Architecture\Validators\Models\OutsideQueryValidator;
use Tests\Architecture\Validators\Models\PrivateStepValidator;
use Tests\Architecture\Validators\Models\PruningThroughModelScan;
use Tests\Architecture\Validators\Models\RawRecordAccess;
use Tests\Architecture\Validators\Models\RecordDataValidator;
use Tests\Architecture\Validators\Models\RedundantScopeValidator;
use Tests\Architecture\Validators\Models\RelationConditionValidator;
use Tests\Architecture\Validators\Models\RelationHasValidator;
use Tests\Architecture\Validators\Models\RelationIdsValidator;
use Tests\Architecture\Validators\Models\RelationQueryScan;
use Tests\Architecture\Validators\Models\RepeatedConditionValidator;
use Tests\Architecture\Validators\Models\ResourceBuildScan;
use Tests\Architecture\Validators\Models\ResourceShapeValidator;
use Tests\Architecture\Validators\Models\ScopeIndexValidator;
use Tests\Architecture\Validators\Models\SequenceNumberValidator;
use Tests\Architecture\Validators\Models\SiblingChangeValidator;
use Tests\Architecture\Validators\Models\SingleEventValidator;
use Tests\Architecture\Validators\Models\TableModelValidator;
use Tests\Architecture\Validators\Models\TimeTextValidator;
use Tests\Architecture\Validators\Models\UnusedScopeValidator;
use Tests\Architecture\Validators\Models\WrappedOptionValueValidator;
use Tests\Architecture\Validators\Pages\BroadPageChangeValidator;
use Tests\Architecture\Validators\Pages\ChangingChoiceValidator;
use Tests\Architecture\Validators\Pages\ChildPageRouteValidator;
use Tests\Architecture\Validators\Pages\ChildPageScan;
use Tests\Architecture\Validators\Pages\EagerPageValueScan;
use Tests\Architecture\Validators\Pages\EndpointRequestValidator;
use Tests\Architecture\Validators\Pages\FormattedDateArgumentScan;
use Tests\Architecture\Validators\Pages\HttpRequestScan;
use Tests\Architecture\Validators\Pages\InertiaHeaderScan;
use Tests\Architecture\Validators\Pages\ListItemScan;
use Tests\Architecture\Validators\Pages\ListPageLayoutValidator;
use Tests\Architecture\Validators\Pages\LiveValueScan;
use Tests\Architecture\Validators\Pages\OptionalInputReadScan;
use Tests\Architecture\Validators\Pages\OwnPasswordCheckValidator;
use Tests\Architecture\Validators\Pages\PageClassRoleScan;
use Tests\Architecture\Validators\Pages\PageComponentFileScan;
use Tests\Architecture\Validators\Pages\PageComponentLoadScan;
use Tests\Architecture\Validators\Pages\PageComponentScan;
use Tests\Architecture\Validators\Pages\PageLayoutBaseValidator;
use Tests\Architecture\Validators\Pages\PageLayoutNameValidator;
use Tests\Architecture\Validators\Pages\PagePathValidator;
use Tests\Architecture\Validators\Pages\PageReadScan;
use Tests\Architecture\Validators\Pages\PageRequestReadValidator;
use Tests\Architecture\Validators\Pages\PageRouteValidator;
use Tests\Architecture\Validators\Pages\PageSelectionValidator;
use Tests\Architecture\Validators\Pages\PageTextValidator;
use Tests\Architecture\Validators\Pages\PasswordMarkValidator;
use Tests\Architecture\Validators\Pages\ReloadSignalMethodValidator;
use Tests\Architecture\Validators\Pages\ReservedPagePropValidator;
use Tests\Architecture\Validators\Pages\RulesMethodScan;
use Tests\Architecture\Validators\Pages\ScopedRequestValidator;
use Tests\Architecture\Validators\Rebuild\DeprecatedUseValidator;
use Tests\Architecture\Validators\Rebuild\MethodDescriptionValidator;
use Tests\Architecture\Validators\Rebuild\PropertyAttributeValidator;
use Tests\Architecture\Validators\Tests\ArchitectureTestValidator;
use Tests\Architecture\Validators\Tests\AssertableJournalDomainValidator;
use Tests\Architecture\Validators\Tests\ClockJobCallValidator;
use Tests\Architecture\Validators\Tests\CommandTestRequestScan;
use Tests\Architecture\Validators\Tests\DomainTestSuiteValidator;
use Tests\Architecture\Validators\Tests\LiteralSentenceAssertionScan;
use Tests\Architecture\Validators\Tests\PureValidatorValidator;
use Tests\Architecture\Validators\Tests\RefactorToolValidator;
use Tests\Architecture\Validators\Tests\TestBaseValidator;
use Tests\Architecture\Validators\Tests\TestClassMethodScan;
use Tests\Architecture\Validators\Tests\TestCodeFolderValidator;
use Tests\Architecture\Validators\Tests\TestedSubjectsValidator;
use Tests\Architecture\Validators\Tests\TestNameValidator;
use Tests\Architecture\Validators\Tests\TestOverlapValidator;
use Tests\Architecture\Validators\Tests\TestRecordWriteValidator;
use Tests\Architecture\Validators\Tests\WaitingTestValidator;
use Tests\Architecture\Validators\Tests\WholeCodebaseReadValidator;
use Tests\Architecture\Validators\Tests\WireTestsValidator;
use Tests\Architecture\Validators\Wording\AgentTextToolNameValidator;
use Tests\Architecture\Validators\Wording\ClassTermValidator;
use Tests\Architecture\Validators\Wording\CommentValidator;
use Tests\Architecture\Validators\Wording\CoreDomainNameValidator;
use Tests\Architecture\Validators\Wording\CoreTextValidator;
use Tests\Architecture\Validators\Wording\DocumentCommentWordsValidator;
use Tests\Architecture\Validators\Wording\ForScopeNameValidator;
use Tests\Architecture\Validators\Wording\FrontendNamesValidator;
use Tests\Architecture\Validators\Wording\ImportedNameScan;
use Tests\Architecture\Validators\Wording\JournalReferenceValidator;
use Tests\Architecture\Validators\Wording\LanguageFileValidator;
use Tests\Architecture\Validators\Wording\LocalArgumentNameValidator;
use Tests\Architecture\Validators\Wording\NamedTwiceScan;
use Tests\Architecture\Validators\Wording\NameGrammarValidator;
use Tests\Architecture\Validators\Wording\OldCodeWordsValidator;
use Tests\Architecture\Validators\Wording\ParameterCommentScan;
use Tests\Architecture\Validators\Wording\PhpNamesValidator;
use Tests\Architecture\Validators\Wording\PluginNameValidator;
use Tests\Architecture\Validators\Wording\PromptTextValidator;
use Tests\Architecture\Validators\Wording\RawTextValidator;
use Tests\Architecture\Validators\Wording\ReaderShapeValidator;
use Tests\Architecture\Validators\Wording\RelationScopeNameScan;
use Tests\Architecture\Validators\Wording\RemovedAuthorizationNameValidator;
use Tests\Architecture\Validators\Wording\RepositoryNameScan;
use Tests\Architecture\Validators\Wording\ScreenTextValidator;
use Tests\Architecture\Validators\Wording\ScriptCommentValidator;
use Tests\Architecture\Validators\Wording\ScriptTextValidator;
use Tests\Architecture\Validators\Wording\ServiceNamesValidator;
use Tests\Architecture\Validators\Wording\SharedPrefixNamesValidator;
use Tests\Architecture\Validators\Wording\SingleImplementationValidator;
use Tests\Architecture\Validators\Wording\TranslationKeyValidator;
use Tests\Architecture\Validators\Wording\UserWordValidator;
use Tests\Architecture\Validators\Wording\VerbNamedTypeScan;
use Tests\Support\ScanCache\DeprecatedFile;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\Exceptions\FilesNotHanded;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\FolderFileIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\ScanCache\WalkTimer;

/**
 * Runs every architecture rule of the project in one walk: each PHP file is read once and its one tree is handed to
 * every validator whose paths hold it, then each validator judges what it kept. The walk runs once a process, on the
 * first finding asked for, and every rule after it reads from memory.
 */
final class CodeValidatorRegistry
{
    /**
     * How much of a file's head is read to find its `@deprecated` tag.
     */
    /**
     * Every architecture rule that judges the project itself, each run by ArchitectureTest from the one walk.
     *
     * @var list<class-string<CodeValidator<mixed>>>
     */
    /**
     * The seconds between two progress lines of the walk.
     */
    private const float NOTIFY_SECONDS = 2.0;

    /**
     * The environment value that names a run's test filter, so a walk covers only the rules the run reads.
     */
    public const string WALK_FILTER = 'ARCHITECTURE_FILTER';

    /**
     * The rules that stay put off for an extension, each with the reason.
     *
     * @var array<class-string<CodeValidator<mixed>>, string>
     */
    private const array EXTENSION_EXCLUSIONS = [
        DeadCodeValidator::class => 'Consumers of a published extension may live in other repositories.',
        ShippedMigrationValidator::class => 'The journal migration list does not track migrations published by a package.',
        MigrationBesideOldVersionValidator::class => 'The last pushed version of the journal says nothing of a package.',
        DomainTestSuiteValidator::class => 'An extension runs its own suite without an entry in the journal PHPUnit file.',
        DomainListValidator::class => 'Each installation lists the packages it enables in its own configuration.',
        TableModelValidator::class => 'The migrated schema check depends on which packages the test installation enables.',
        AgentTextToolNameValidator::class => 'The journal judges none of its own files by it either.',
        BaselineScan::class => 'It holds the journal’s architecture tests to a promise, and a package has none.',
        CodeReadScan::class => 'It holds the journal’s architecture tests to a promise, and a package has none.',
        CoreTextValidator::class => 'It judges the folder app, which no package has.',
        ExtensionNamedInJournalValidator::class => 'It judges the code of the journal, which no package holds.',
        EnvironmentVariableValidator::class => 'It compares what the journal’s setup writes with what the journal reads.',
        InboxOwnershipScan::class => 'It judges the journal’s inboxes alone.',
        PageComponentScan::class => 'PageComponentFileScan judges the same of a package.',
        SingleUseIfConditionScan::class => 'The journal judges none of its own files by it either.',
        StringLiteralScan::class => 'Its verdict reads the screen files itself, which a package check does not do yet.',
        PureValidatorValidator::class => 'It judges the journal’s own tooling under tools and tests, which no package holds.',
        RefactorToolValidator::class => 'It judges the journal’s own tooling under tools and tests, which no package holds.',
        WholeCodebaseReadValidator::class => 'It judges the journal’s own tooling under tools and tests, which no package holds.',
        WireTestsValidator::class => 'It judges where the journal keeps its own tests of what crosses the wire.',
        FluentChainValidator::class => 'It judges the engine and the support of the journal’s tests.',
        AppLayerValidator::class => 'It judges the folder app, which no package has.',
        CoreNamesDomainValidator::class => 'It judges the code of the engine and the core domains, which no package holds.',
        DockerImportValidator::class => 'It judges named folders of the journal alone.',
        DockerfileCacheValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        GatewayDriversImageValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeAgentDaemonIdRangeValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeAgentDaemonSubnetValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeCredentialValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeDevelopmentValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeEnvironmentValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeRestartPolicyValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ComposeDockerMarksValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        ScriptDockerMarksValidator::class => 'It judges the scripts of the journal, which no package holds.',
        PublishedPortValidator::class => 'It judges the services the journal’s own setup starts, which a package does not change.',
        TerminalMenuComponentValidator::class => 'It judges the terminal scripts of the journal, which no package holds.',
        ScreenWriteValidator::class => 'It judges the terminal scripts of the journal, which no package holds.',
        ScriptChoiceValidator::class => 'It judges the terminal scripts of the journal, which no package holds.',
        ScriptKeyValidator::class => 'It judges the terminal scripts of the journal, which no package holds.',
        ScriptTextValidator::class => 'It judges the terminal scripts of the journal, which no package holds.',
        RawNavigationScan::class => 'It reads the journal’s own screen files; a package’s screens are not read by it yet.',
    ];

    /**
     * The rules ArchitectureTest judges.
     *
     * @var list<class-string<CodeValidator<mixed>>>
     */
    private const array VALIDATORS = [
        ExtensionShapeValidator::class,
        ExtensionNameValidator::class,
        ExtensionShorteningValidator::class,
        ExtensionNamedInJournalValidator::class,
        UnlistedStateValidator::class,
        FileFunctionValidator::class,
        PureValidatorValidator::class,
        AddressQueryReadValidator::class,
        AgentTextToolNameValidator::class,
        DeadCodeValidator::class,
        DockerImportValidator::class,
        CallScan::class,
        BindingRulesValidator::class,
        SharedServiceValidator::class,
        KeptServiceValidator::class,
        ChildPageScan::class,
        ClosedHookPointScan::class,
        CommandTestRequestScan::class,
        ComposeAgentDaemonIdRangeValidator::class,
        ComposeAgentDaemonSubnetValidator::class,
        ComposeCredentialValidator::class,
        ComposeDevelopmentValidator::class,
        ComposeEnvironmentValidator::class,
        ComposeRestartPolicyValidator::class,
        ComposeDockerMarksValidator::class,
        ScriptDockerMarksValidator::class,
        DockerCreationValidator::class,
        PublishedPortValidator::class,
        ConfigKeyScan::class,
        ConstructorValidationValidator::class,
        ContainerTagScan::class,
        FrontendImportValidator::class,
        CoreTextValidator::class,
        DataClassScan::class,
        DataExitValidator::class,
        AgentColumnValidator::class,
        IdColumnValidator::class,
        ApiCommandValidator::class,
        OptionalDomainReturnValidator::class,
        EmptyDefaultScan::class,
        EnvironmentVariableValidator::class,
        EventGroupValidator::class,
        EngineQueryValidator::class,
        OutsideWorkValidator::class,
        AgentStartValidator::class,
        AgentWaitValidator::class,
        ListedProviderValidator::class,
        RecordTypeNameValidator::class,
        RecordVerbValidator::class,
        ForeignUseValidator::class,
        ForeignCommandValidator::class,
        ForeignWriteValidator::class,
        GlobalEventValidator::class,
        FluentChainValidator::class,
        FormattedDatesValidator::class,
        FrontendInventedValueValidator::class,
        GatewayDriversImageValidator::class,
        RemovedAuthorizationNameValidator::class,
        HttpContainerAccessScan::class,
        HttpRequestScan::class,
        IdPropertyRuleValidator::class,
        ImageInstructionValidator::class,
        InboxOwnershipScan::class,
        InertiaHeaderScan::class,
        JournalReferenceValidator::class,
        JsonDecodeScan::class,
        EagerPageValueScan::class,
        LibraryReuseValidator::class,
        ListItemScan::class,
        ListPageLayoutValidator::class,
        LiveValueScan::class,
        ChangingChoiceValidator::class,
        ReloadSignalMethodValidator::class,
        StringLiteralScan::class,
        ModelCommandBoundaryValidator::class,
        ModelConstructorValidator::class,
        ModelCreateThenReadScan::class,
        ModelTimestampCastValidator::class,
        IdRelationValidator::class,
        LinkSetterValidator::class,
        EnumValueStringValidator::class,
        EnumComparisonValidator::class,
        RecordCommandCopyValidator::class,
        QueueOnlyCommandValidator::class,
        ModelCreateDefaultValidator::class,
        EnumColumnValueValidator::class,
        ModelAssignCallValidator::class,
        LinkAssignmentValidator::class,
        SequenceNumberValidator::class,
        ForScopeNameValidator::class,
        StateQuestionValidator::class,
        MethodBodyRunValidator::class,
        SureOptionFilterValidator::class,
        ChoiceChainValidator::class,
        PositiveQuestionValidator::class,
        GuessedStatusValidator::class,
        ForwardingClosureValidator::class,
        SiblingChangeValidator::class,
        JoinedCastValidator::class,
        OneValueBuildValidator::class,
        EmptyBuildValidator::class,
        BlankStringValidator::class,
        InstanceComparisonValidator::class,
        KeyedDtoValidator::class,
        KeyedReadValidator::class,
        CommandDataValidator::class,
        ApiMethodValidator::class,
        AppLayerValidator::class,
        KeyPermitValidator::class,
        ApiOrFailValidator::class,
        JoinedCommandValidator::class,
        ConstructorOrderValidator::class,
        RelationConditionValidator::class,
        OptionCastNameValidator::class,
        TimeTextValidator::class,
        NullColumnValidator::class,
        ClearableOptionValidator::class,
        ClearRunValidator::class,
        NullAttributeValidator::class,
        ForeignEventValidator::class,
        SingleEventValidator::class,
        ChangeEventValidator::class,
        ModelConstructorArgumentValidator::class,
        HandedActorValidator::class,
        HandedModelValidator::class,
        ModelChangeCallerValidator::class,
        ModelMutationArgumentValidator::class,
        LooseValueOrderValidator::class,
        CheckedRecordsValidator::class,
        HandWrittenLinkTypeValidator::class,
        NamedIfScan::class,
        NegatedFilterScan::class,
        CoreDomainNameValidator::class,
        LocalArgumentNameValidator::class,
        PaddedSlotValidator::class,
        PagePollValidator::class,
        PageTabsValidator::class,
        MenuActionParityValidator::class,
        ContextMenuKeysValidator::class,
        ContextualDataValidator::class,
        NullableOptionScan::class,
        OldCodeWordsValidator::class,
        DeprecatedUseValidator::class,
        TestedSubjectsValidator::class,
        MethodDescriptionValidator::class,
        DocumentCommentWordsValidator::class,
        CoreNamesDomainValidator::class,
        DomainTestSuiteValidator::class,
        ClassTermValidator::class,
        ReaderShapeValidator::class,
        OptionalInputReadScan::class,
        PageRequestReadValidator::class,
        ScopedRequestValidator::class,
        EndpointRequestValidator::class,
        OwnPasswordCheckValidator::class,
        PasswordMarkValidator::class,
        OptionalInterfaceScan::class,
        PageChangeListenerValidator::class,
        BrowserEventValidator::class,
        BroadPageChangeValidator::class,
        PageClassRoleScan::class,
        PageComponentLoadScan::class,
        PageComponentFileScan::class,
        PageComponentScan::class,
        PageLayoutBaseValidator::class,
        PageLayoutNameValidator::class,
        PageReadScan::class,
        PageSelectionValidator::class,
        PageTextValidator::class,
        ReservedPagePropValidator::class,
        FrontendDeliveryValidator::class,
        ParameterCommentScan::class,
        RawNavigationScan::class,
        RawReflectionScan::class,
        RawSqlScan::class,
        ReadTimeTypeTestScan::class,
        StaticFactoryScan::class,
        RequestServiceScan::class,
        CollectionArrayScan::class,
        ServiceNamesValidator::class,
        SettingsPageLookValidator::class,
        SharedMarkupValidator::class,
        PreservedTextValidator::class,
        ButtonElementValidator::class,
        CodeColouringValidator::class,
        LibraryLookValidator::class,
        CopiedFunctionValidator::class,
        ComponentSectionValidator::class,
        InlineValueValidator::class,
        DerivedPropertyValidator::class,
        ConditionChainValidator::class,
        ConstantNameValidator::class,
        FrontendFolderValidator::class,
        NullComparisonValidator::class,
        TemplateDepthValidator::class,
        ScriptShapeValidator::class,
        ShellScriptValidator::class,
        ShellJqHomeValidator::class,
        ShippedMigrationValidator::class,
        MigrationBesideOldVersionValidator::class,
        AwkUseValidator::class,
        HandBuiltRequestValidator::class,
        TerminalMenuComponentValidator::class,
        HandWrittenScreenValidator::class,
        ScreenWriteValidator::class,
        RouterWriteValidator::class,
        BareReloadValidator::class,
        MenuKeyActionValidator::class,
        ScriptChoiceValidator::class,
        ScriptKeyValidator::class,
        ShellFunctionCallValidator::class,
        ScriptTextValidator::class,
        SourceShapedValueScan::class,
        StateBehaviourScan::class,
        StateEventActorValidator::class,
        SwallowedFailureScan::class,
        TableModelValidator::class,
        TestClassMethodScan::class,
        ThrowOnlyGuardScan::class,
        TrailingNullScan::class,
        VerbNamedTypeScan::class,
        UserWordValidator::class,
        PluginNameValidator::class,
        ValueConstructorScan::class,
        ValueRulesValidator::class,
        WireArrayScan::class,
        TestBaseValidator::class,
        AssertableJournalDomainValidator::class,
        ClockJobCallValidator::class,
        TestRecordWriteValidator::class,
        WaitingTestValidator::class,
        WireTestsValidator::class,
        CommentValidator::class,
        ScriptCommentValidator::class,
        TransactionSqlScan::class,
        LockFreeValidator::class,
        AccessorReadValidator::class,
        CodeReadScan::class,
        ArrayCastValidator::class,
        ColumnJsonValidator::class,
        ManualDataMappingValidator::class,
        FirstWrappedInOptionValidator::class,
        GrowingTableValidator::class,
        HandWrittenFindByIdValidator::class,
        WrappedOptionValueValidator::class,
        NullableTypeValidator::class,
        OptionCastAttributeValidator::class,
        StoredOptionCastValidator::class,
        BooleanOptionValidator::class,
        OptionUnionValidator::class,
        RelationIdsValidator::class,
        RelationHasValidator::class,
        ScriptWordValidator::class,
        SingleDomainUseValidator::class,
        StoreQueryValidator::class,
        ApiModelReturnValidator::class,
        DomainBoundaryValidator::class,
        DomainApiValidator::class,
        CoreDomainRequirementValidator::class,
        FixedFactMethodValidator::class,
        TestCodeFolderValidator::class,
        OptionalCoreDomainValidator::class,
        ChildPageRouteValidator::class,
        PagePathValidator::class,
        QueuedListenerValidator::class,
        ListenerRecordWriteValidator::class,
        TurnLineValidator::class,
        MessageLineValidator::class,
        UniqueJobValidator::class,
        PageRouteValidator::class,
        DomainCycleValidator::class,
        ForeignCreationValidator::class,
        EnvironmentArrayValidator::class,
        ForeignMessageValidator::class,
        HandlerAssertValidator::class,
        RelayCommandValidator::class,
        DomainCommandYieldValidator::class,
        UserTableValidator::class,
        CommandHandlerPairValidator::class,
        PolicyDeclarationValidator::class,
        DomainEventListenerValidator::class,
        ToolCommandValidator::class,
        ToolDataValidator::class,
        ToolPolicyValidator::class,
        AuthenticatedActorValidator::class,
        DomainListValidator::class,
        DomainRequirementValidator::class,
        OptionalDomainValidator::class,
        RequiredDomainUseValidator::class,
        StoreContractValidator::class,
        RepeatedInterfaceValidator::class,
        HandlerCommandFirstValidator::class,
        CommandReturnValidator::class,
        HandlerReturnsRecordValidator::class,
        CommandDataIdsValidator::class,
        UnusedCommandPropertyValidator::class,
        PropertyAttributeValidator::class,
        ReturnTagValidator::class,
        ParameterTagValidator::class,
        MixedDocumentationValidator::class,
        ConstantDocumentationValidator::class,
        CollectionValuesValidator::class,
        FindAttributeValidator::class,
        InlineLocalValidator::class,
        StatementSpacingValidator::class,
        ReturnedCallLayoutValidator::class,
        StandaloneTernaryValidator::class,
        FilledOptionValidator::class,
        CommandIdReadValidator::class,
        HandlerChildReadValidator::class,
        UnpackedObjectValidator::class,
        AttributeOrderValidator::class,
        OverrideAttributeValidator::class,
        GeneratorReturnValidator::class,
        StandaloneAttributeValidator::class,
        TernaryReturnValidator::class,
        OptionTernaryValidator::class,
        ArrayLineValidator::class,
        JournalBaseValidator::class,
        ValidationAttributeListValidator::class,
        HandBuiltValueValidator::class,
        StateSectionValidator::class,
        RecordDataValidator::class,
        GeneratedCodeValidator::class,
        SharedCodeValidator::class,
        BuildableValueValidator::class,
        OmittedValueValidator::class,
        ReferenceStringValidator::class,
        SectionDividerValidator::class,
        DriverKeyValidator::class,
        HookAttributeValidator::class,
        LanguageFileValidator::class,
        PromptTextValidator::class,
        RawTextValidator::class,
        TranslationKeyValidator::class,
        NameGrammarValidator::class,
        ImportAliasValidator::class,
        GlobalImportValidator::class,
        OptionImportValidator::class,
        OptionComparisonValidator::class,
        OptionParameterValidator::class,
        NoneArgumentValidator::class,
        UnusedParameterValidator::class,
        TestedFallbackValidator::class,
        RedundantScopeValidator::class,
        RepeatedConditionValidator::class,
        UnusedScopeValidator::class,
        ResourceShapeValidator::class,
        ChildCreationValidator::class,
        ModelReadValidator::class,
        PrivateStepValidator::class,
        GivenDataValidator::class,
        HandedPieceValidator::class,
        ConstructorShapeScan::class,
        ApiBuiltImageValidator::class,
        DockerfileCacheValidator::class,
        ComparedValueScan::class,
        ForwardingConstantScan::class,
        InlineArgumentScan::class,
        LiteralSentenceAssertionScan::class,
        ModelAccessorValidator::class,
        ModelClauseValidator::class,
        ModelSectionValidator::class,
        ModelThrowValidator::class,
        SilentMutationScan::class,
        NegatedConditionScan::class,
        NestedCallScan::class,
        NestedClosureScan::class,
        BaselineScan::class,
        RepositoryNameScan::class,
        OutsideQueryValidator::class,
        PruningThroughModelScan::class,
        PublicMethodStoryScan::class,
        RefactorToolValidator::class,
        WholeCodebaseReadValidator::class,
        RelationQueryScan::class,
        RelationScopeNameScan::class,
        SingleImplementationValidator::class,
        SingleKeySpreadValidator::class,
        SingleUseIfConditionScan::class,
        StatePushValidator::class,
        AgentNoticeValidator::class,
        ToolRuleStateValidator::class,
        StateEffectScan::class,
        StaticCacheScan::class,
        StatusNamedStateScan::class,
        TernaryWorkScan::class,
        TestNameValidator::class,
        TestOverlapValidator::class,
        UntypedConstantScan::class,
    ];

    /**
     * Every scan whose facts a named architecture test judges, kept from the same one walk. A scan whose facts are as
     * big as a catalogue of the project, such as every identifier or every string, stays out: it is walked only when
     * its own test asks.
     *
     * @var list<class-string<CodeValidator<mixed>>>
     */
    private const array FACT_SCANS = [
        CommandIdScan::class,
        ImportedNameScan::class,
        BindingDefinitionScan::class,
        CallGraphScan::class,
        ConstructorThrowScan::class,
        CopyingFactoryScan::class,
        DataExitScan::class,
        FormattedDateArgumentScan::class,
        FrontendGlobScan::class,
        FrontendImportScan::class,
        ScopeIndexValidator::class,
        FrontendNamesValidator::class,
        ArchitectureTestValidator::class,
        ScreenTextValidator::class,
        PhpNamesValidator::class,
        SharedPrefixNamesValidator::class,
        InterfacesDeclared::class,
        JournalCallScan::class,
        MappedCollectionScan::class,
        MethodEffectScan::class,
        ModelResourceScan::class,
        ModelWriteScan::class,
        MorphKeyScan::class,
        NamedTwiceScan::class,
        NamespacesDeclared::class,
        ParserMakingScan::class,
        PublicMethodDeclarationScan::class,
        RawRecordAccess::class,
        RenamingToArrayScan::class,
        ResourceBuildScan::class,
        RulesMethodScan::class,
        TableScan::class,
        TraitsUsed::class,
        TypeShapeScan::class,
        UndocumentedMutationScan::class,
    ];

    /**
     * Each validator's findings by its class, kept once it was judged.
     *
     * @var array<class-string<CodeValidator<mixed>>, list<mixed>>
     */
    private static array $findings = [];

    /**
     * Whether this process walked every registered rule, so the fact cache holds each rule's facts of its files.
     */
    private static bool $isWalked = false;

    /**
     * What each configured scan kept from the files it was asked about, by its class and key.
     *
     * @var array<string, array<string, list<mixed>>>
     */
    private static array $configuredFacts = [];

    /**
     * The paths each rule may ask for files of, by its class and paths.
     *
     * @var array<string, list<string>>
     */
    private static array $pathsRead = [];

    /**
     * The files of the change that is judged, the only ones a rule may read then; empty while the project is judged.
     *
     * @var list<string>
     */
    private static array $onlyFiles = [];

    /**
     * @var array<class-string<CodeValidator<mixed>>, CodeValidator<mixed>>
     */
    private static array $validators = [];

    /**
     * When the walk last printed its progress.
     */
    private static float $notifiedAt = 0.0;

    /**
     * The PHP files of each set of paths, listed once a process.
     *
     * @var array<string, list<string>>
     */
    private static array $fileLists = [];

    /**
     * The files of each set of paths that a rule judges, listed once a process.
     *
     * @var array<string, list<string>>
     */
    private static array $judgedFiles = [];

    /**
     * The migrations that were shipped, none while nobody asked for them.
     */
    private static ShippedMigrationList|null $shippedMigrations = null;

    /**
     * The files of each folder for each set of file names, listed once a process.
     *
     * @var array<string, list<string>>
     */
    private static array $folderFiles = [];

    /**
     * Every registered rule.
     *
     * @return list<class-string<CodeValidator<mixed>>>
     */
    public static function validators(): array
    {
        return self::VALIDATORS;
    }

    /**
     * The rule built once a process, as the walk uses it.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return CodeValidator<mixed>
     */
    public static function validatorFor(string $validator): CodeValidator
    {
        return self::validatorOf($validator);
    }

    /**
     * The rule of that short class name, as a finding shows it.
     *
     * @param  string  $name
     * @return class-string<CodeValidator<mixed>>
     */
    public static function validatorNamed(string $name): string
    {
        return array_find(self::VALIDATORS, static fn (string $rule): bool => class_basename($rule) === $name)
            ?? throw new RuntimeException("No architecture rule is named {$name}.");
    }

    /**
     * The fixtures the rule proves itself on.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return list<FixtureCase>
     */
    public static function fixturesOf(string $validator): array
    {
        return self::validatorOf($validator)->tests()->fixtures();
    }

    /**
     * Walks every file once for every registered rule, the first time a process asks; an architecture test calls it
     * while it is prepared, so the walk counts against the preparation's time and never against one rule's. A run that
     * names changed files walks only those, for the rules that judge files apart.
     *
     * @param  list<string>  $changed
     */
    public static function walk(array $changed = []): void
    {
        if (! self::$isWalked) {
            self::warmAll($changed);

            self::$isWalked = true;
        }
    }

    /**
     * Whether this process walked the project already.
     */
    public static function hasWalked(): bool
    {
        // A test process of a run that walked before it started needs no walk of its own: a rule reads its facts.
        return self::$isWalked;
    }

    /**
     * What the rule finds in the project, judged the first time it is asked: it reads only its own facts, the cached
     * ones and those it collects for files no walk covered yet.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return list<mixed>
     */
    public static function findingsOf(string $validator): array
    {
        return self::$findings[$validator] ??= self::judged(self::validatorOf($validator), self::factsOf($validator));
    }

    /**
     * The rules that judge at least one of the files and need no other. A rule that compares files is not asked for its
     * paths, as some find those in the whole project.
     *
     * @param  list<string>  $files
     * @return list<class-string<CodeValidator<mixed>>>
     */
    public static function judgingApart(array $files): array
    {
        $judging = [];

        foreach (self::validators() as $validator) {
            if (self::judgesFilesApart($validator) && self::coversAny(self::validatorOf($validator), $files)) {
                $judging[] = $validator;
            }
        }

        return $judging;
    }

    /**
     * How many rules compare files, and so judge only the whole project.
     */
    public static function comparingCount(): int
    {
        $apart = array_filter(self::validators(), self::judgesFilesApart(...));

        return count(self::validators()) - count($apart);
    }

    /**
     * Whether the rule can judge a file without any other: it compares no files, has no test of its own that looks at
     * the project and reads none beside those it judges.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return bool
     */
    public static function judgesFilesApart(string $validator): bool
    {
        $rule = self::validatorOf($validator);
        $declaringClass = Reflector::of($rule)->method('validate')->declaringClass();

        return $declaringClass->name() === CodeValidator::class
            && ! $rule->tests()->hasTests()
            && $rule->alsoReads() === [];
    }

    /**
     * What a rule that judges files apart finds about these files. Reading any other file of the project is refused.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @param  list<string>  $files
     * @return list<mixed>
     */
    public static function findingsIn(string $validator, array $files): array
    {
        $rule = self::validatorOf($validator);
        $judged = self::judgedAmong($rule, $files);

        self::$onlyFiles = $files;

        try {
            return self::judged($rule, ScanCache::walkScoped([$rule], [$judged])[0]);
        } finally {
            self::$onlyFiles = [];
        }
    }

    /**
     * Checks the named extension paths with the ordinary rules, beside the facts of the journal's own code, which it
     * collects where the cache has none.
     *
     * @param  string  $folder
     * @param  string  $namespace
     * @param  list<string>  $files
     * @param  list<string>  $domainDeclarations
     * @param  array<string, non-empty-string>  $retainedModels
     * @param  array<string, non-empty-string>  $ownedWords
     * @param  list<class-string<CodeValidator<mixed>>>  $only  the rules to apply, every rule when empty
     * @param  (\Closure(int, int): void)|null  $onBatch  told the journal files collected so far and in all
     * @return array{files: int, findings: array<string, list<mixed>>, excluded: array<string, string>}
     */
    public static function extensionFindings(
        string $folder,
        string $namespace,
        array $files,
        array $domainDeclarations = [],
        array $retainedModels = [],
        array $ownedWords = [],
        array $only = [],
        \Closure|null $onBatch = null,
    ): array {
        [$rules, $paths] = DomainFileReader::inExtension(
            $folder,
            self::extensionRules($files, $domainDeclarations, $only),
            $namespace,
        );

        $gathered = DomainFileReader::inExtension(
            $folder,
            static fn (): array => ScanCache::walkScoped($rules, $paths),
            $namespace,
        );

        $findings = [];
        $nameWords = ExtensionNameWords::of($folder);

        self::collectJournalFacts($rules, $onBatch);

        foreach ($rules as $index => $rule) {
            $name = $rule::class;
            $packageFacts = $gathered[$index];

            if ($rule instanceof GrowingTableValidator) {
                self::addPackageRetentionFindings($findings, $packageFacts, $retainedModels);

                continue;
            }

            $context = self::journalFactsFor($rule);
            $facts = $packageFacts + $context;

            $reported = $rule instanceof SharedCodeValidator
                ? $rule->findingsNear($packageFacts, $context)
                : ExtensionVerdicts::of($rule, $facts, $folder, $namespace, $ownedWords, $nameWords);

            if ($context !== []) {
                $identify = self::namesExtension(?, $folder, $namespace);
                $reported = array_values(array_filter($reported, $identify));
            }

            if ($reported !== []) {
                $findings[$name] = $reported;
            }
        }

        return [
            'files' => count(array_unique(array_merge([], ...$paths))),
            'findings' => $findings,
            'excluded' => self::EXTENSION_EXCLUSIONS,
        ];
    }

    /**
     * The rules that are not put off for an extension and still get none of these files of one.
     *
     * @param  string  $folder
     * @param  string  $namespace
     * @param  list<string>  $files
     * @return list<class-string<CodeValidator<mixed>>>
     */
    public static function rulesJudgingNothingOf(string $folder, string $namespace, array $files): array
    {
        [$rules] = DomainFileReader::inExtension($folder, self::extensionRules($files, [], []), $namespace);
        $judging = array_map(static fn (CodeValidator $rule): string => $rule::class, $rules);

        return array_values(array_diff(self::validators(), $judging, array_keys(self::EXTENSION_EXCLUSIONS)));
    }

    /**
     * The repair instructions for a finding in a package.
     *
     * @param  class-string<CodeValidator<mixed>>  $rule
     * @return string
     */
    public static function messageForExtension(string $rule): string
    {
        return match ($rule) {
            GrowingTableValidator::class => 'Register any Prunable model as a domain extension. For a table that '
                .'keeps every row, give the model name and reason in extra.journal.retained-models in composer.json.',
            NameGrammarValidator::class => 'Rename at the source with php tools/refactor rename --map=<word>:<new-word>. '
                .'Give any term the package owns and its reason in extra.journal.owned-words in composer.json.',
            UserWordValidator::class => self::messageOf($rule)
                .' Does the word name something else in the package? Give it and its reason in extra.journal.owned-words '
                .'in composer.json.',
            default => self::messageOf($rule),
        };
    }

    /**
     * Adds retention findings using the extension's declared reasons and registrations.
     *
     * @param  array<string, list<mixed>>  $findings
     * @param  array<string, list<array{fact: string, name: string, file: string}>>  $facts
     * @param  array<string, non-empty-string>  $retainedModels
     * @return void
     */
    private static function addPackageRetentionFindings(array &$findings, array $facts, array $retainedModels): void
    {
        $kept = [];

        foreach ($retainedModels as $model => $reason) {
            $kept[$reason][] = $model;
        }

        $reported = new GrowingTableValidator($kept)->validate($facts);

        if ($reported !== []) {
            $findings[GrowingTableValidator::class] = $reported;
        }
    }

    /**
     * The rules with paths that cover the extension, alongside the files each receives.
     *
     * @param  list<string>  $files
     * @param  list<string>  $domainDeclarations
     * @param  list<class-string<CodeValidator<mixed>>>  $only
     * @return \Closure(): array{list<CodeValidator<mixed>>, list<list<string>>}
     */
    private static function extensionRules(array $files, array $domainDeclarations, array $only): \Closure
    {
        return static function () use ($files, $domainDeclarations, $only): array {
            $rules = [];
            $paths = [];

            $files = array_values(array_filter($files, static fn (string $file): bool => DomainFileReader::isCheckedExtensionFile($file)
                && (! str_ends_with($file, '.php') || DomainFileReader::isHandWrittenPhp($file))));

            $domainDeclarations = array_values(array_filter(
                $domainDeclarations,
                DomainFileReader::isCheckedExtensionFile(...),
            ));

            foreach ($only === [] ? self::validators() : $only as $validator) {
                if (isset(self::EXTENSION_EXCLUSIONS[$validator])) {
                    continue;
                }

                $rule = self::validatorOf($validator);

                $judged = ExtensionVerdicts::judgesFolders($validator)
                    ? ExtensionVerdicts::filesJudged($rule, $files)
                    : self::judgedAmong($rule, $files);

                if ($judged === []) {
                    continue;
                }

                $rules[] = $rule;

                $paths[] = in_array($validator, [DomainRequirementValidator::class, GrowingTableValidator::class], true)
                    ? array_values(array_unique([...$judged, ...$domainDeclarations]))
                    : $judged;
            }

            return [$rules, $paths];
        };
    }

    /**
     * Collects what the cache lacks of the journal's own files for the rules that compare files, in one walk.
     *
     * @param  list<CodeValidator<mixed>>  $rules
     * @param  (\Closure(int, int): void)|null  $onBatch
     */
    private static function collectJournalFacts(array $rules, \Closure|null $onBatch): void
    {
        $comparing = array_values(array_filter($rules, self::needsJournalFacts(...)));
        $files = array_map(self::filesOf(...), $comparing);

        if ($comparing !== []) {
            ScanCache::warmScoped($comparing, $files, $onBatch);
        }
    }

    /**
     * What a comparing rule keeps of the journal's own files, nothing for a rule that judges the extension alone.
     *
     * @param  CodeValidator<mixed>  $rule
     * @return array<string, list<mixed>>
     */
    private static function journalFactsFor(CodeValidator $rule): array
    {
        if (! self::needsJournalFacts($rule)) {
            return [];
        }

        return ScanCache::walkScoped([$rule], [self::filesOf($rule)])[0];
    }

    /**
     * Whether the rule's verdict on the extension depends on the journal's own code. A rule that reports its facts as
     * they are judges each file alone.
     *
     * @param  CodeValidator<mixed>  $rule
     * @return bool
     */
    private static function needsJournalFacts(CodeValidator $rule): bool
    {
        if ($rule instanceof GrowingTableValidator) {
            return false;
        }

        return Reflector::of($rule)->method('validate')->declaringClass()->name() !== CodeValidator::class
            || ExtensionVerdicts::compares($rule::class);
    }

    /**
     * Whether a comparing rule's finding identifies the extension by path or namespace.
     */
    private static function namesExtension(mixed $finding, string $folder, string $namespace): bool
    {
        if (is_array($finding)) {
            return array_any($finding, self::namesExtension(?, $folder, $namespace));
        }

        if (! is_string($finding)) {
            return false;
        }

        $relative = str_starts_with($folder, base_path().'/') ? substr($folder, strlen(base_path()) + 1) : $folder;

        return str_contains($finding, $relative.'/') || str_contains($finding, $namespace);
    }

    /**
     * The files the rule judges: its paths hold them, and they are no fixtures and no old code.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function judgedAmong(CodeValidator $rule, array $files): array
    {
        $patterns = $rule->fileNames();

        $judged = array_filter(
            self::coveredAmong($rule, $files),
            static fn (string $file): bool => self::judgedFilesAt([$file], $patterns) !== [],
        );

        return self::withoutShipped($rule, array_values($judged));
    }

    /**
     * Whether the rule reads one of the files.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  list<string>  $files
     * @return bool
     */
    private static function coversAny(CodeValidator $rule, array $files): bool
    {
        return self::coveredAmong($rule, $files) !== [];
    }

    /**
     * The files the rule reads: they are named like its files and lie at its paths, which some rules find by a walk
     * through a whole folder.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function coveredAmong(CodeValidator $rule, array $files): array
    {
        $named = array_values(array_filter($files, self::isNamedLikeAny(?, $rule->fileNames())));

        if ($named === []) {
            return [];
        }

        return array_values(array_filter($named, self::liesAtAny(?, $rule->paths())));
    }

    /**
     * Whether the file is one of the paths or lies in one.
     *
     * @param  string  $file
     * @param  list<string>  $paths
     * @return bool
     */
    private static function liesAtAny(string $file, array $paths): bool
    {
        if (DomainFileReader::isCheckedExtensionFile($file) && in_array(base_path('domain'), $paths, true)) {
            return true;
        }

        return array_any(
            $paths,
            static fn (string $path): bool => $file === $path || str_starts_with($file, rtrim($path, '/').'/'),
        );
    }

    /**
     * Whether the file's name fits one of the patterns.
     *
     * @param  string  $file
     * @param  list<string>  $patterns
     * @return bool
     */
    private static function isNamedLikeAny(string $file, array $patterns): bool
    {
        return array_any($patterns, static fn (string $pattern): bool => fnmatch($pattern, basename($file)));
    }

    /**
     * What the rule kept from each PHP file under the paths, by absolute path, read from the one walk; a file the walk
     * did not cover is walked for this rule alone. A rule built with settings of its own is passed as the scan itself.
     *
     * @template TFinding
     *
     * @param  class-string<CodeValidator<TFinding>>|FileScan<TFinding>  $validator
     * @param  list<string>  $paths  absolute folders and files
     * @return array<string, list<TFinding>>
     */
    public static function findingsByFile(string|FileScan $validator, array $paths): array
    {
        $memoKey = self::memoKeyOf($validator);
        $files = self::withoutDeprecated(self::filesAt($paths, self::fileNamesOf($validator)));

        sort($files);

        self::assertHanded(is_string($validator) ? self::validatorOf($validator) : $validator, $files);

        $known = is_string($validator) ? [] : self::$configuredFacts[$memoKey] ?? [];
        $missing = array_values(array_diff($files, array_keys($known)));

        if ($missing !== []) {
            $walked = ScanCache::walkScoped([self::scanOf($validator)], [$missing]);
            $known = array_replace($known, $walked[0]);

            self::keep($memoKey, $known, is_string($validator));
        }

        /**
         * @var array<string, list<TFinding>> $findings
         */
        $findings = array_filter(array_replace(array_fill_keys($files, null), $known), is_array(...));
        $findings = array_intersect_key($findings, array_flip($files));

        return $findings;
    }

    /**
     * Refuses a rule that asks for project files it was not handed; a fixture is its own to read.
     *
     * @param  FileScan<mixed>  $scan
     * @param  list<string>  $files
     */
    private static function assertHanded(FileScan $scan, array $files): void
    {
        if (! $scan instanceof CodeValidator) {
            return;
        }

        $ofProject = array_values(array_filter($files, self::isOfProject(...)));

        // Only a rule that asks for files of the project is held against its paths, as some find those by a walk.
        if ($ofProject === []) {
            return;
        }

        $foreign = array_values(array_diff($ofProject, self::handedAmong($scan, $ofProject)));

        if ($foreign !== []) {
            throw FilesNotHanded::to($scan::class, $foreign);
        }
    }

    /**
     * Whether the file is code of the project, and no fixture.
     */
    private static function isOfProject(string $file): bool
    {
        return str_starts_with($file, base_path().'/') && ! self::isFixture($file);
    }

    /**
     * Those of the files the rule may ask for: the ones of the change while only a change is judged, otherwise those at
     * the paths it names. The files are told by their paths, so no other file is listed or read for it.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function handedAmong(CodeValidator $rule, array $files): array
    {
        if (self::$onlyFiles !== []) {
            return array_values(array_intersect($files, self::$onlyFiles));
        }

        $paths = self::pathsReadBy($rule);

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => self::isNamedLikeAny($file, $rule->fileNames()) && self::liesAtAny($file, $paths),
        ));
    }

    /**
     * What the rule kept from every PHP file under the folders, by absolute file path.
     *
     * @template TFinding
     *
     * @param  class-string<CodeValidator<TFinding>>|FileScan<TFinding>  $validator
     * @param  list<string>  $folders
     * @return array<string, list<TFinding>>
     */
    public static function findingsInFolders(string|FileScan $validator, array $folders): array
    {
        return self::findingsByFile($validator, $folders);
    }

    /**
     * What the rule kept from the PHP files under the paths, as one list in file order.
     *
     * @template TFinding
     *
     * @param  class-string<CodeValidator<TFinding>>|FileScan<TFinding>  $validator
     * @param  list<string>  $paths
     * @return list<TFinding>
     */
    public static function findings(string|FileScan $validator, array $paths): array
    {
        return array_merge([], ...array_values(self::findingsByFile($validator, $paths)));
    }

    /**
     * What a failure of the rule asks the reader to do.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return string
     */
    public static function messageOf(string $validator): string
    {
        return self::validatorOf($validator)->message();
    }

    /**
     * Walks every file, or only the changed ones, once for every registered rule, each file handed to the rules whose
     * paths hold it.
     *
     * @param  list<string>  $changed
     */
    private static function warmAll(array $changed): void
    {
        if ($changed !== []) {
            self::warmChanged($changed);

            return;
        }

        $selection = new RuleSelection(self::filterOfRun());
        /**
         * @var list<class-string<CodeValidator<mixed>>> $classes
         */
        $classes = array_values(array_filter([...self::VALIDATORS, ...self::FACT_SCANS], $selection->includes(...)));

        if ($classes === []) {
            return;
        }

        $validators = array_map(self::validatorOf(...), $classes);
        $filesByValidator = array_map(self::filesOf(...), $validators);

        $fileCount = count(array_unique(array_merge(...$filesByValidator)));
        $ruleCount = count($classes);

        self::notify("Architecture walk: {$ruleCount} rules over {$fileCount} files");

        $started = microtime(true);
        $isWalked = ScanCache::warmUnlessDone($validators, $filesByValidator, self::notifyProgress(...));

        if (! $isWalked) {
            self::notify('Architecture walk: skipped, the facts of every rule are cached for these files');

            return;
        }

        $seconds = round(microtime(true) - $started, 1);

        self::notify("Architecture walk: done in {$seconds}s");

        foreach (WalkTimer::lines(25) as $line) {
            self::notify("Architecture walk time: {$line}");
        }

    }

    /**
     * The paths the rule judges, those it names in alsoReads() and, for a rule with tests of its own, the project's test
     * code.
     *
     * @param  CodeValidator<mixed>  $rule
     * @return list<string>
     */
    private static function pathsReadBy(CodeValidator $rule): array
    {
        $ruleKey = implode("\0", [$rule::class, ...$rule->paths()]);

        return self::$pathsRead[$ruleKey] ??= [
            ...$rule->paths(),
            ...$rule->alsoReads(),
            ...($rule->tests()->hasTests() ? [base_path('tests'), ...DomainFileReader::domainFolders('tests')] : []),
        ];
    }

    /**
     * Parses the changed files once for all the rules that judge a file apart.
     *
     * @param  non-empty-list<string>  $changed
     */
    private static function warmChanged(array $changed): void
    {
        $rules = array_map(self::validatorOf(...), self::judgingApart($changed));
        $filesByRule = [];

        foreach ($rules as $rule) {
            $filesByRule[] = self::judgedAmong($rule, $changed);
        }

        ScanCache::warmScoped($rules, $filesByRule);
    }

    /**
     * Prints the walk's progress about every two seconds, so a run shows where it is.
     */
    private static function notifyProgress(int $walked, int $total): void
    {
        $now = microtime(true);
        $isDue = $now - self::$notifiedAt >= self::NOTIFY_SECONDS || $walked === $total;

        if ($isDue) {
            self::$notifiedAt = $now;

            self::notify("Architecture walk: {$walked}/{$total} files");
        }
    }

    /**
     * Writes one progress line where a test run shows it, beside the tests' own output.
     */
    public static function notify(string $line): void
    {
        $process = getenv('TEST_TOKEN');
        $worker = $process === false ? '' : " (worker {$process})";

        fwrite(STDERR, $line.$worker.PHP_EOL);

        file_put_contents(self::progressFile(), $line.$worker.PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * The one file every test process of a run appends its walk progress to, so a run can show all of them as they go.
     */
    public static function progressFile(): string
    {
        return storage_path('framework/architecture-progress.log');
    }

    /**
     * The filter applied to this run.
     *
     * @return Option<string>
     */
    private static function filterOfRun(): Option
    {
        $filter = getenv(self::WALK_FILTER);

        if ($filter !== false) {
            return Option::fromValue($filter);
        }

        $configuration = Registry::get();

        if ($configuration->hasFilter()) {
            return new Some($configuration->filter());
        }

        return new None();
    }

    /**
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return array<string, list<mixed>>
     */
    private static function factsOf(string $validator): array
    {
        $rule = self::validatorOf($validator);

        return ScanCache::walkScoped([$rule], [self::filesOf($rule)])[0];
    }

    /**
     * The files under the folders whose names match the patterns, and the files named.
     *
     * @param  list<string>  $paths
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private static function filesAt(array $paths, array $fileNames): array
    {
        $listKey = implode("\0", [...$paths, '|', ...$fileNames]);

        return self::$fileLists[$listKey] ??= self::listedFilesAt($paths, $fileNames);
    }

    /**
     * The names of the files a scan reads: a validator names its own, any other scan reads PHP.
     *
     * @param  class-string<CodeValidator<mixed>>|FileScan<mixed>  $scan
     * @return non-empty-list<string>
     */
    private static function fileNamesOf(string|FileScan $scan): array
    {
        $built = is_string($scan) ? self::validatorOf($scan) : $scan;

        if ($built instanceof CodeValidator) {
            return $built->fileNames();
        }

        return ['*.php'];
    }

    /**
     * @param  list<string>  $paths
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private static function listedFilesAt(array $paths, array $fileNames): array
    {
        $files = array_merge(...array_map(self::listedFilesIn(?, $fileNames), $paths));

        sort($files);

        return array_values(array_unique($files));
    }

    /**
     * The file itself, or the files under the folder whose names match the patterns, listed once a process however many
     * rules read the folder.
     *
     * @param  string  $path
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private static function listedFilesIn(string $path, array $fileNames): array
    {
        if (is_file($path)) {
            return [$path];
        }

        $folderKey = implode("\0", [$path, ...$fileNames]);

        return self::$folderFiles[$folderKey] ??= FolderFileIndex::matching($path, $fileNames);
    }

    /**
     * Keeps what a rule kept from its files for the rest of the process: a registered rule beside the walk's facts, a
     * configured scan apart, so asking for one never starts the walk of every rule.
     *
     * @param  string  $memoKey
     * @param  array<string, list<mixed>>  $known
     * @param  bool  $isRegistered
     */
    private static function keep(string $memoKey, array $known, bool $isRegistered): void
    {
        if ($isRegistered) {
            return;
        }

        self::$configuredFacts[$memoKey] = $known;
    }

    /**
     * The registered rule of the class, or the configured scan itself.
     *
     * @param  class-string<CodeValidator<mixed>>|FileScan<mixed>  $validator
     * @return FileScan<mixed>
     */
    private static function scanOf(string|FileScan $validator): FileScan
    {
        if (is_string($validator)) {
            return self::validatorOf($validator);
        }

        return $validator;
    }

    /**
     * A registered rule is kept by its class, a configured scan by its class and key.
     *
     * @param  class-string<CodeValidator<mixed>>|FileScan<mixed>  $validator
     * @return string
     */
    private static function memoKeyOf(string|FileScan $validator): string
    {
        if (is_string($validator)) {
            return $validator;
        }

        return $validator::class.'#'.$validator->key();
    }

    /**
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return CodeValidator<mixed>
     */
    private static function validatorOf(string $validator): CodeValidator
    {
        return self::$validators[$validator] ??= self::madeValidator($validator);
    }

    /**
     * The rule, handed what it needs to know of the whole project.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @return CodeValidator<mixed>
     */
    private static function madeValidator(string $validator): CodeValidator
    {
        if ($validator === ExtensionNamedInJournalValidator::class) {
            return new $validator(ParsedFile::filesMatching(base_path('tests/Fixtures/Packages/*')));
        }

        return new $validator();
    }

    /**
     * The PHP files under the validator's paths.
     *
     * @param  CodeValidator<mixed>  $validator
     * @return list<string>
     */
    private static function filesOf(CodeValidator $validator): array
    {
        $files = self::judgedFilesAt($validator->paths(), $validator->fileNames());

        return self::withoutShipped($validator, $files);
    }

    /**
     * The files without the migrations that were shipped, which nobody may edit, for a rule that judges a file apart. A
     * rule that compares files still reads them.
     *
     * @param  CodeValidator<mixed>  $validator
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function withoutShipped(CodeValidator $validator, array $files): array
    {
        if ($validator->judgesShippedMigrations() || ! in_array($validator::class, self::VALIDATORS, true)
            || ! self::judgesFilesApart($validator::class)) {
            return $files;
        }

        $shipped = self::shippedMigrations();

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => ! ShippedMigrationList::isMigration($file) || ! $shipped->names($file),
        ));
    }

    /**
     * The migrations of the journal that were shipped, read once a process.
     */
    private static function shippedMigrations(): ShippedMigrationList
    {
        return self::$shippedMigrations ??= ShippedMigrationList::fromText(
            ScanCache::contentsOf(base_path(ShippedMigrationList::PATH)),
        );
    }

    /**
     * The files under the paths whose names match the patterns, without old code and fixtures.
     *
     * @param  list<string>  $paths
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private static function judgedFilesAt(array $paths, array $fileNames): array
    {
        $listKey = implode("\0", [...$paths, '|', ...$fileNames]);

        return self::$judgedFiles[$listKey] ??= array_values(array_filter(
            self::withoutDeprecated(self::filesAt($paths, $fileNames)),
            static fn (string $file) => ! self::isFixture($file),
        ));
    }

    /**
     * Whether the file is a fixture, which keeps its faults and is judged only by the rule it proves.
     */
    private static function isFixture(string $file): bool
    {
        return str_contains($file, '/tests/Fixtures/') && ! DomainFileReader::isCheckedExtensionFile($file);
    }

    /**
     * The files a rule judges: every file but those marked `@deprecated`, which no rule judges.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function withoutDeprecated(array $files): array
    {
        return array_values(array_filter($files, static fn (string $file) => ! self::isOldCode($file)));
    }

    /**
     * Whether the file is marked as old code, by the code the walk reads of it anyway.
     */
    private static function isOldCode(string $file): bool
    {
        return str_ends_with($file, '.php') && DeprecatedFile::isOldCode($file, ScanCache::contentsOf($file));
    }

    /**
     * What the rule finds in the facts; each finding of a rule that reports its facts as they are names its file.
     *
     * @param  CodeValidator<mixed>  $validator
     * @param  array<string, list<mixed>>  $facts
     * @return list<mixed>
     */
    public static function judged(CodeValidator $validator, array $facts): array
    {
        $findings = $validator->validate($facts);

        if ($findings !== array_merge([], ...array_values($facts))) {
            return $findings;
        }

        $named = [];

        foreach ($facts as $path => $found) {
            array_push($named, ...array_map(self::withFile($path, ?), $found));
        }

        return $named;
    }

    /**
     * The finding with its file in front when it opens on a line number; any other finding as it is.
     */
    private static function withFile(string $path, mixed $finding): mixed
    {
        if (! is_string($finding) || ! ctype_digit(strtok($finding, "\t"))) {
            return $finding;
        }

        return self::relativePathOf($path).':'.$finding;
    }

    /**
     * The path below the project's root.
     */
    public static function relativePathOf(string $path): string
    {
        return Str::after($path, dirname(__DIR__, 3).'/');
    }
}

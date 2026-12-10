<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Tests\Architecture\Support\AccessNeedleScan;
use Tests\Architecture\Support\ActorCategoryScan;
use Tests\Architecture\Support\ActorReferenceCopyScan;
use Tests\Architecture\Support\AfterCommitByHandScan;
use Tests\Architecture\Support\AssignmentWriteScan;
use Tests\Architecture\Support\BaselineScan;
use Tests\Architecture\Support\BindingDefinitionScan;
use Tests\Architecture\Support\BusDispatchScan;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\ChildPageScan;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\ClosedHookPointScan;
use Tests\Architecture\Support\CodeReadScan;
use Tests\Architecture\Support\CollectionArrayScan;
use Tests\Architecture\Support\CommandDeclarationScan;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Architecture\Support\CommandParameterOrder;
use Tests\Architecture\Support\CommandResultTypeScan;
use Tests\Architecture\Support\CommandTestRequestScan;
use Tests\Architecture\Support\ComparedValueScan;
use Tests\Architecture\Support\ConfigKeyScan;
use Tests\Architecture\Support\ConstructorShapeScan;
use Tests\Architecture\Support\ConstructorThrowScan;
use Tests\Architecture\Support\ContainerTagScan;
use Tests\Architecture\Support\CopyingFactoryScan;
use Tests\Architecture\Support\DataClassScan;
use Tests\Architecture\Support\DataExitScan;
use Tests\Architecture\Support\DependsOnResultScan;
use Tests\Architecture\Support\DomainSwitchQuestionScan;
use Tests\Architecture\Support\EagerPageValueScan;
use Tests\Architecture\Support\EmptyDefaultScan;
use Tests\Architecture\Support\EventCallScan;
use Tests\Architecture\Support\FileFunctionScan;
use Tests\Architecture\Support\FormattedDateArgumentScan;
use Tests\Architecture\Support\ForwardingConstantScan;
use Tests\Architecture\Support\ForwardingPipeScan;
use Tests\Architecture\Support\FrontendGlobScan;
use Tests\Architecture\Support\FrontendImportScan;
use Tests\Architecture\Support\HandBuiltRequestValueScan;
use Tests\Architecture\Support\HandledByScan;
use Tests\Architecture\Support\HandlerJobDispatchScan;
use Tests\Architecture\Support\HandlerNullScan;
use Tests\Architecture\Support\HandlerRecordWriteScan;
use Tests\Architecture\Support\HandlerReplyTypeScan;
use Tests\Architecture\Support\HandlerStepSpacing;
use Tests\Architecture\Support\HandlerStringResultScan;
use Tests\Architecture\Support\HandlerStyleScan;
use Tests\Architecture\Support\HandlerYieldScan;
use Tests\Architecture\Support\HookMethodNameScan;
use Tests\Architecture\Support\HookReplyScan;
use Tests\Architecture\Support\HttpContainerAccessScan;
use Tests\Architecture\Support\HttpOnlyServiceScan;
use Tests\Architecture\Support\HttpRequestScan;
use Tests\Architecture\Support\HttpServiceQueryScan;
use Tests\Architecture\Support\IdOnlyReadScan;
use Tests\Architecture\Support\ImportedNameScan;
use Tests\Architecture\Support\InboxOwnershipScan;
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Architecture\Support\InterfaceOptionScan;
use Tests\Architecture\Support\InterfacesDeclared;
use Tests\Architecture\Support\JournalCallScan;
use Tests\Architecture\Support\JsonDecodeScan;
use Tests\Architecture\Support\ListenerResultScan;
use Tests\Architecture\Support\ListItemScan;
use Tests\Architecture\Support\LiteralSentenceAssertionScan;
use Tests\Architecture\Support\LiveValueScan;
use Tests\Architecture\Support\LockReadScan;
use Tests\Architecture\Support\MappedCollectionScan;
use Tests\Architecture\Support\MethodEffectScan;
use Tests\Architecture\Support\ModelCreateThenReadScan;
use Tests\Architecture\Support\ModelFieldScan;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\ModelReadScan;
use Tests\Architecture\Support\ModelResolverUseScan;
use Tests\Architecture\Support\ModelResourceScan;
use Tests\Architecture\Support\ModelWriteScan;
use Tests\Architecture\Support\MorphKeyScan;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Architecture\Support\NamedTwiceScan;
use Tests\Architecture\Support\NamespacesDeclared;
use Tests\Architecture\Support\NegatedConditionScan;
use Tests\Architecture\Support\NegatedFilterScan;
use Tests\Architecture\Support\NestedCallScan;
use Tests\Architecture\Support\NestedClosureScan;
use Tests\Architecture\Support\NullableOptionScan;
use Tests\Architecture\Support\OptionalInputReadScan;
use Tests\Architecture\Support\OptionalInterfaceScan;
use Tests\Architecture\Support\PageClassRoleScan;
use Tests\Architecture\Support\PageComponentFileScan;
use Tests\Architecture\Support\PageComponentLoadScan;
use Tests\Architecture\Support\PageComponentScan;
use Tests\Architecture\Support\PageDataResolverNameScan;
use Tests\Architecture\Support\PageDeclarationScan;
use Tests\Architecture\Support\PageReadScan;
use Tests\Architecture\Support\PageRendersByHand;
use Tests\Architecture\Support\ParameterCommentScan;
use Tests\Architecture\Support\ParserMakingScan;
use Tests\Architecture\Support\PassThroughHandlerScan;
use Tests\Architecture\Support\PermissionDecisionScan;
use Tests\Architecture\Support\PipelineUseScan;
use Tests\Architecture\Support\PolicyModelScan;
use Tests\Architecture\Support\PrivateRootFolderScan;
use Tests\Architecture\Support\PruningThroughModelScan;
use Tests\Architecture\Support\PublicMethodDeclarationScan;
use Tests\Architecture\Support\PublicMethodStoryScan;
use Tests\Architecture\Support\RawLockScan;
use Tests\Architecture\Support\RawNavigationScan;
use Tests\Architecture\Support\RawRecordAccess;
use Tests\Architecture\Support\RawReflectionScan;
use Tests\Architecture\Support\RawSqlScan;
use Tests\Architecture\Support\ReadClassScan;
use Tests\Architecture\Support\ReadTimeTypeTestScan;
use Tests\Architecture\Support\RecordIdentityScan;
use Tests\Architecture\Support\RelationQueryScan;
use Tests\Architecture\Support\RelationScopeNameScan;
use Tests\Architecture\Support\RenamingToArrayScan;
use Tests\Architecture\Support\ReplyPieceTextScan;
use Tests\Architecture\Support\RepositoryNameScan;
use Tests\Architecture\Support\RequestScopeScan;
use Tests\Architecture\Support\RequestServiceScan;
use Tests\Architecture\Support\ResolverClassScan;
use Tests\Architecture\Support\ResolverConstructorScan;
use Tests\Architecture\Support\ResolverInstantiationScan;
use Tests\Architecture\Support\ResolverNameScan;
use Tests\Architecture\Support\ResolverOnlyMethodScan;
use Tests\Architecture\Support\ResolverRelationshipScan;
use Tests\Architecture\Support\ResolverShapeScan;
use Tests\Architecture\Support\ResolverUseScan;
use Tests\Architecture\Support\ResolverValueScan;
use Tests\Architecture\Support\ResourceBuildScan;
use Tests\Architecture\Support\RestoredScopeScan;
use Tests\Architecture\Support\RouteNameCallsScan;
use Tests\Architecture\Support\RulesMethodScan;
use Tests\Architecture\Support\SilentMutationScan;
use Tests\Architecture\Support\SingleUseIfConditionScan;
use Tests\Architecture\Support\SourceShapedValueScan;
use Tests\Architecture\Support\StackWriteScan;
use Tests\Architecture\Support\StateBehaviourScan;
use Tests\Architecture\Support\StateEffectScan;
use Tests\Architecture\Support\StatePushScan;
use Tests\Architecture\Support\StateReturnScan;
use Tests\Architecture\Support\StaticCacheScan;
use Tests\Architecture\Support\StaticFactoryScan;
use Tests\Architecture\Support\StaticModelCallScan;
use Tests\Architecture\Support\StatusNamedStateScan;
use Tests\Architecture\Support\StringValueWrapScan;
use Tests\Architecture\Support\SwallowedFailureScan;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\TernaryWorkScan;
use Tests\Architecture\Support\TestClassMethodScan;
use Tests\Architecture\Support\ThinControllerScan;
use Tests\Architecture\Support\ThrowOnlyGuardScan;
use Tests\Architecture\Support\TrailingNullScan;
use Tests\Architecture\Support\TraitsUsed;
use Tests\Architecture\Support\TransactionSqlScan;
use Tests\Architecture\Support\TypesDeclared;
use Tests\Architecture\Support\TypeShapeScan;
use Tests\Architecture\Support\UncheckedOptionScan;
use Tests\Architecture\Support\UndocumentedMutationScan;
use Tests\Architecture\Support\UntypedConstantScan;
use Tests\Architecture\Support\UnusedChildReplyScan;
use Tests\Architecture\Support\ValueConstructorScan;
use Tests\Architecture\Support\VerbNamedTypeScan;
use Tests\Architecture\Support\WireArrayScan;
use Tests\Architecture\Support\WrappedTextKeyScan;
use Tests\Architecture\Validators\AccessorReadValidator;
use Tests\Architecture\Validators\AgentColumnValidator;
use Tests\Architecture\Validators\AgentModelMethodValidator;
use Tests\Architecture\Validators\AgentTextKeyValidator;
use Tests\Architecture\Validators\AgentTextToolNameValidator;
use Tests\Architecture\Validators\ArrayCastValidator;
use Tests\Architecture\Validators\AuthoredModelValidator;
use Tests\Architecture\Validators\CodedRefusalValidator;
use Tests\Architecture\Validators\ColumnJsonValidator;
use Tests\Architecture\Validators\CommentValidator;
use Tests\Architecture\Validators\ComposeAgentDaemonSubnetValidator;
use Tests\Architecture\Validators\ComposeCredentialValidator;
use Tests\Architecture\Validators\ComposeEnvironmentValidator;
use Tests\Architecture\Validators\ComposeRestartPolicyValidator;
use Tests\Architecture\Validators\CoreChatValidator;
use Tests\Architecture\Validators\CoreNamesDomainValidator;
use Tests\Architecture\Validators\CoreTextValidator;
use Tests\Architecture\Validators\DockerfileCacheValidator;
use Tests\Architecture\Validators\DockerImportValidator;
use Tests\Architecture\Validators\DomainDatabaseFolderValidator;
use Tests\Architecture\Validators\DomainHandlerBaseValidator;
use Tests\Architecture\Validators\DomainTestCaseValidator;
use Tests\Architecture\Validators\DriverImplementationsValidator;
use Tests\Architecture\Validators\EnvironmentVariableValidator;
use Tests\Architecture\Validators\EventMarkerValidator;
use Tests\Architecture\Validators\FilterContractValidator;
use Tests\Architecture\Validators\FluentChainValidator;
use Tests\Architecture\Validators\GatewayProgramsImageValidator;
use Tests\Architecture\Validators\HandlerStaticMethodsValidator;
use Tests\Architecture\Validators\FrontendInventedValueValidator;
use Tests\Architecture\Validators\FrontendDeliveryValidator;
use Tests\Architecture\Validators\ScriptShapeValidator;
use Tests\Architecture\Validators\FrontendNamesValidator;
use Tests\Architecture\Validators\UserWordValidator;
use Tests\Architecture\Validators\DriverWordValidator;
use Tests\Architecture\Validators\NamesOutsideSitesValidator;
use Tests\Architecture\Validators\BindingRulesValidator;
use Tests\Architecture\Validators\DomainDeclarationValidator;
use Tests\Architecture\Validators\LibraryReuseValidator;
use Tests\Architecture\Validators\EventGroupValidator;
use Tests\Architecture\Validators\RaiseCallerValidator;
use Tests\Architecture\Validators\PageLayoutBaseValidator;
use Tests\Architecture\Validators\AddressQueryReadValidator;
use Tests\Architecture\Validators\PageChangeListenerValidator;
use Tests\Architecture\Validators\TableUseValidator;
use Tests\Architecture\Validators\TestNameValidator;
use Tests\Architecture\Validators\TestDatabaseTraitValidator;
use Tests\Architecture\Validators\SupportCodeValidator;
use Tests\Architecture\Validators\CoreCodeOfOneDomainValidator;
use Tests\Architecture\Validators\InterfaceLocationValidator;
use Tests\Architecture\Validators\ExceptionLocationValidator;
use Tests\Architecture\Validators\FormattedDatesValidator;
use Tests\Architecture\Validators\ValueRulesValidator;
use Tests\Architecture\Validators\ConstructorValidationValidator;
use Tests\Architecture\Validators\TestsBoundaryValidator;
use Tests\Architecture\Validators\DomainModelConventionValidator;
use Tests\Architecture\Validators\DomainBoundaryValidator;
use Tests\Architecture\Validators\RuleLocationValidator;
use Tests\Architecture\Validators\DirectFileAccessValidator;
use Tests\Architecture\Validators\EventOwnerValidator;
use Tests\Architecture\Validators\IdPropertyRuleValidator;
use Tests\Architecture\Validators\UnitTestDatabaseTraitValidator;
use Tests\Architecture\Validators\FrontendImportValidator;
use Tests\Architecture\Validators\DataExitValidator;
use Tests\Architecture\Validators\ModelChangeCallerValidator;
use Tests\Architecture\Validators\UnknownReceiverValidator;
use Tests\Architecture\Validators\CommandChangeValidator;
use Tests\Architecture\Validators\ArchitectureTestValidator;
use Tests\Architecture\Validators\HandWrittenLinkTypeValidator;
use Tests\Architecture\Validators\ImageInstructionValidator;
use Tests\Architecture\Validators\JournalModelValidator;
use Tests\Architecture\Validators\JournalReferenceValidator;
use Tests\Architecture\Validators\ListPageLayoutValidator;
use Tests\Architecture\Validators\LooseDataValidator;
use Tests\Architecture\Validators\ModelAccessorValidator;
use Tests\Architecture\Validators\ModelClauseValidator;
use Tests\Architecture\Validators\ModelCommandBoundaryValidator;
use Tests\Architecture\Validators\ModelConstructorValidator;
use Tests\Architecture\Validators\ModelSectionValidator;
use Tests\Architecture\Validators\ModelThrowValidator;
use Tests\Architecture\Validators\ModelTimestampCastValidator;
use Tests\Architecture\Validators\OldCodeWordsValidator;
use Tests\Architecture\Validators\OutsideQueryValidator;
use Tests\Architecture\Validators\PackageTestSuiteValidator;
use Tests\Architecture\Validators\PageLayoutNameValidator;
use Tests\Architecture\Validators\PagePollValidator;
use Tests\Architecture\Validators\PageTextValidator;
use Tests\Architecture\Validators\PhpNamesValidator;
use Tests\Architecture\Validators\PipelineRulesValidator;
use Tests\Architecture\Validators\PlacementValidator;
use Tests\Architecture\Validators\ProjectScopeUseValidator;
use Tests\Architecture\Validators\PureValidatorValidator;
use Tests\Architecture\Validators\RefactorToolValidator;
use Tests\Architecture\Validators\RemovedAuthorizationNameValidator;
use Tests\Architecture\Validators\ScopeIndexValidator;
use Tests\Architecture\Validators\ScreenTextValidator;
use Tests\Architecture\Validators\ScriptCommentValidator;
use Tests\Architecture\Validators\ServiceNamesValidator;
use Tests\Architecture\Validators\SharedMarkupValidator;
use Tests\Architecture\Validators\SharedPrefixNamesValidator;
use Tests\Architecture\Validators\ShellScriptValidator;
use Tests\Architecture\Validators\SingleImplementationValidator;
use Tests\Architecture\Validators\SingleKeySpreadValidator;
use Tests\Architecture\Validators\StateTypeKeyValidator;
use Tests\Architecture\Validators\SubjectFolderValidator;
use Tests\Architecture\Validators\SubjectLayoutValidator;
use Tests\Architecture\Validators\TableModelValidator;
use Tests\Architecture\Validators\TestOverlapValidator;
use Tests\Architecture\Validators\VariadicIdsValidator;
use Tests\Architecture\Validators\WireTestsValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Validators\WordLineValidator;
use Tests\Architecture\Support\StringLiteralScan;
use Tests\Architecture\Support\NamesUsed;

/**
 * Runs every architecture rule of the project in one walk: each PHP file is read once and its one tree is handed to
 * every validator whose paths hold it, then each validator judges what it kept. The walk runs once a process, on the
 * first finding asked for, and every rule after it reads from memory.
 */
final class ArchitectureTester
{
    /**
     * Every architecture rule that judges the project itself, each run by ArchitectureTest from the one walk.
     *
     * @var list<class-string<ArchitectureValidator<mixed>>>
     */
    /**
     * The seconds between two progress lines of the walk.
     */
    private const float NOTIFY_SECONDS = 2.0;

    private const array VALIDATORS = [
        AuthoredModelValidator::class,
        PureValidatorValidator::class,
        ActorCategoryScan::class,
        ActorReferenceCopyScan::class,
        AddressQueryReadValidator::class,
        AgentTextKeyValidator::class,
        AgentTextToolNameValidator::class,
        DockerImportValidator::class,
        CallScan::class,
        BindingRulesValidator::class,
        NamesOutsideSitesValidator::class,
        ChildPageScan::class,
        ClosedHookPointScan::class,
        CodedRefusalValidator::class,
        CommandChangeValidator::class,
        UnknownReceiverValidator::class,
        CommandTestRequestScan::class,
        ComposeAgentDaemonSubnetValidator::class,
        ComposeCredentialValidator::class,
        ComposeEnvironmentValidator::class,
        ComposeRestartPolicyValidator::class,
        ConfigKeyScan::class,
        ConstructorValidationValidator::class,
        ContainerTagScan::class,
        PageRendersByHand::class,
        CoreCodeOfOneDomainValidator::class,
        FrontendImportValidator::class,
        CoreTextValidator::class,
        DataClassScan::class,
        DataExitValidator::class,
        LooseDataValidator::class,
        TypesDeclared::class,
        PageDeclarationScan::class,
        DirectFileAccessValidator::class,
        AgentColumnValidator::class,
        AgentModelMethodValidator::class,
        DomainBoundaryValidator::class,
        DomainDeclarationValidator::class,
        EventCallScan::class,
        DomainModelConventionValidator::class,
        DomainDatabaseFolderValidator::class,
        DomainTestCaseValidator::class,
        DriverImplementationsValidator::class,
        DriverWordValidator::class,
        WordLineValidator::class,
        EmptyDefaultScan::class,
        EnvironmentVariableValidator::class,
        EventGroupValidator::class,
        EventMarkerValidator::class,
        ExceptionLocationValidator::class,
        FilterContractValidator::class,
        FluentChainValidator::class,
        FormattedDatesValidator::class,
        FrontendInventedValueValidator::class,
        GatewayProgramsImageValidator::class,
        HandBuiltRequestValueScan::class,
        HandledByScan::class,
        DomainHandlerBaseValidator::class,
        RemovedAuthorizationNameValidator::class,
        HandlerJobDispatchScan::class,
        HandlerReplyTypeScan::class,
        HookReplyScan::class,
        HttpContainerAccessScan::class,
        HttpOnlyServiceScan::class,
        HttpRequestScan::class,
        HttpServiceQueryScan::class,
        IdPropertyRuleValidator::class,
        ImageInstructionValidator::class,
        InboxOwnershipScan::class,
        InterfaceLocationValidator::class,
        JournalModelValidator::class,
        JournalReferenceValidator::class,
        JsonDecodeScan::class,
        EagerPageValueScan::class,
        LibraryReuseValidator::class,
        ListItemScan::class,
        ListPageLayoutValidator::class,
        LiveValueScan::class,
        LockReadScan::class,
        StringLiteralScan::class,
        NamesUsed::class,
        ClassesDeclared::class,
        ModelChangeCallerValidator::class,
        ModelCommandBoundaryValidator::class,
        ModelConstructorValidator::class,
        ModelCreateThenReadScan::class,
        ModelResolverUseScan::class,
        ModelTimestampCastValidator::class,
        HandWrittenLinkTypeValidator::class,
        NamedIfScan::class,
        NegatedFilterScan::class,
        CoreChatValidator::class,
        PagePollValidator::class,
        NullableOptionScan::class,
        OldCodeWordsValidator::class,
        OptionalInputReadScan::class,
        OptionalInterfaceScan::class,
        PackageTestSuiteValidator::class,
        PageChangeListenerValidator::class,
        PageClassRoleScan::class,
        PageComponentLoadScan::class,
        PageComponentFileScan::class,
        PageComponentScan::class,
        PageLayoutBaseValidator::class,
        PageLayoutNameValidator::class,
        PageReadScan::class,
        PageTextValidator::class,
        FrontendDeliveryValidator::class,
        ParameterCommentScan::class,
        PipelineUseScan::class,
        PipelineRulesValidator::class,
        ForwardingPipeScan::class,
        PrivateRootFolderScan::class,
        ProjectScopeUseValidator::class,
        RawLockScan::class,
        RawNavigationScan::class,
        RawReflectionScan::class,
        RawSqlScan::class,
        RecordIdentityScan::class,
        TableUseValidator::class,
        ReadTimeTypeTestScan::class,
        StaticFactoryScan::class,
        RequestScopeScan::class,
        RequestServiceScan::class,
        CollectionArrayScan::class,
        ResolverClassScan::class,
        ResolverNameScan::class,
        ResolverOnlyMethodScan::class,
        ResolverRelationshipScan::class,
        ResolverValueScan::class,
        RestoredScopeScan::class,
        RouteNameCallsScan::class,
        RuleLocationValidator::class,
        ServiceNamesValidator::class,
        SharedMarkupValidator::class,
        ScriptShapeValidator::class,
        ShellScriptValidator::class,
        SourceShapedValueScan::class,
        StateBehaviourScan::class,
        InterfaceOptionScan::class,
        StatePushScan::class,
        SubjectFolderValidator::class,
        SubjectLayoutValidator::class,
        SupportCodeValidator::class,
        SwallowedFailureScan::class,
        TableModelValidator::class,
        TestDatabaseTraitValidator::class,
        TestClassMethodScan::class,
        TestsBoundaryValidator::class,
        ThinControllerScan::class,
        ThrowOnlyGuardScan::class,
        TrailingNullScan::class,
        VerbNamedTypeScan::class,
        UnitTestDatabaseTraitValidator::class,
        UserWordValidator::class,
        ValueConstructorScan::class,
        ValueRulesValidator::class,
        VariadicIdsValidator::class,
        WireArrayScan::class,
        WireTestsValidator::class,
        WrappedTextKeyScan::class,
        CommentValidator::class,
        ScriptCommentValidator::class,
        TransactionSqlScan::class,
        ImportedNameScan::class,
    ];

    /**
     * Every scan whose facts a named architecture test judges, kept from the same one walk. A scan whose facts are as
     * big as a catalogue of the project, such as every identifier or every string, stays out: it is walked only when
     * its own test asks.
     *
     * @var list<class-string<ArchitectureValidator<mixed>>>
     */
    private const array FACT_SCANS = [
        PlacementValidator::class,
        OutsideQueryValidator::class,
        TestOverlapValidator::class,
        SingleKeySpreadValidator::class,
        AccessorReadValidator::class,
        RefactorToolValidator::class,
        SingleImplementationValidator::class,
        ColumnJsonValidator::class,
        ModelClauseValidator::class,
        ModelThrowValidator::class,
        ArrayCastValidator::class,
        AccessNeedleScan::class,
        AfterCommitByHandScan::class,
        AssignmentWriteScan::class,
        BaselineScan::class,
        BindingDefinitionScan::class,
        BusDispatchScan::class,
        CallGraphScan::class,
        CodeReadScan::class,
        CommandDeclarationScan::class,
        CommandIdScan::class,
        CommandParameterOrder::class,
        CommandResultTypeScan::class,
        ComparedValueScan::class,
        ConstructorShapeScan::class,
        ConstructorThrowScan::class,
        CopyingFactoryScan::class,
        DataExitScan::class,
        DependsOnResultScan::class,
        DomainSwitchQuestionScan::class,
        FileFunctionScan::class,
        FormattedDateArgumentScan::class,
        ForwardingConstantScan::class,
        FrontendGlobScan::class,
        FrontendImportScan::class,
        HandlerNullScan::class,
        HandlerRecordWriteScan::class,
        HandlerStaticMethodsValidator::class,
        ScopeIndexValidator::class,
        FrontendNamesValidator::class,
        RaiseCallerValidator::class,
        TestNameValidator::class,
        EventOwnerValidator::class,
        ArchitectureTestValidator::class,
        ScreenTextValidator::class,
        CoreNamesDomainValidator::class,
        StateTypeKeyValidator::class,
        DockerfileCacheValidator::class,
        ModelAccessorValidator::class,
        ModelSectionValidator::class,
        PhpNamesValidator::class,
        SharedPrefixNamesValidator::class,
        HandlerStepSpacing::class,
        HandlerStringResultScan::class,
        HandlerStyleScan::class,
        HandlerYieldScan::class,
        HookMethodNameScan::class,
        IdOnlyReadScan::class,
        InlineArgumentScan::class,
        InterfacesDeclared::class,
        JournalCallScan::class,
        ListenerResultScan::class,
        LiteralSentenceAssertionScan::class,
        MappedCollectionScan::class,
        MethodEffectScan::class,
        ModelFieldScan::class,
        ModelQueryOwnershipScan::class,
        ModelReadScan::class,
        ModelResourceScan::class,
        ModelWriteScan::class,
        MorphKeyScan::class,
        NamedTwiceScan::class,
        NamespacesDeclared::class,
        NegatedConditionScan::class,
        NestedCallScan::class,
        NestedClosureScan::class,
        PageDataResolverNameScan::class,
        ParserMakingScan::class,
        PassThroughHandlerScan::class,
        PermissionDecisionScan::class,
        PolicyModelScan::class,
        PruningThroughModelScan::class,
        PublicMethodDeclarationScan::class,
        PublicMethodStoryScan::class,
        RawRecordAccess::class,
        ReadClassScan::class,
        RelationQueryScan::class,
        RelationScopeNameScan::class,
        RenamingToArrayScan::class,
        ReplyPieceTextScan::class,
        RepositoryNameScan::class,
        ResolverConstructorScan::class,
        ResolverInstantiationScan::class,
        ResolverShapeScan::class,
        ResolverUseScan::class,
        ResourceBuildScan::class,
        RulesMethodScan::class,
        SilentMutationScan::class,
        SingleUseIfConditionScan::class,
        StackWriteScan::class,
        StateEffectScan::class,
        StateReturnScan::class,
        StaticCacheScan::class,
        StaticModelCallScan::class,
        StatusNamedStateScan::class,
        StringValueWrapScan::class,
        TableScan::class,
        TernaryWorkScan::class,
        TraitsUsed::class,
        TypeShapeScan::class,
        UncheckedOptionScan::class,
        UndocumentedMutationScan::class,
        UntypedConstantScan::class,
        UnusedChildReplyScan::class,
    ];

    /**
     * Each validator's findings by its class, once the walk ran.
     *
     * @var array<class-string<ArchitectureValidator<mixed>>, list<mixed>>|null
     */
    private static array|null $findings = null;

    /**
     * What each validator kept from each walked file, by its class (a configured scan by its class and key) and the
     * file's absolute path.
     *
     * @var array<string, array<string, list<mixed>>>|null
     */
    private static array|null $facts = null;

    /**
     * What each configured scan kept from the files it was asked about, by its class and key.
     *
     * @var array<string, array<string, list<mixed>>>
     */
    private static array $configuredFacts = [];

    /**
     * @var array<class-string<ArchitectureValidator<mixed>>, ArchitectureValidator<mixed>>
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
     * Every registered rule.
     *
     * @return list<class-string<ArchitectureValidator<mixed>>>
     */
    public static function validators(): array
    {
        return self::VALIDATORS;
    }

    /**
     * The rule built once a process, as the walk uses it.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return ArchitectureValidator<mixed>
     */
    public static function validatorFor(string $validator): ArchitectureValidator
    {
        return self::validatorOf($validator);
    }

    /**
     * The fixtures the rule proves itself on.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return list<FixtureCase>
     */
    public static function fixtureCasesOf(string $validator): array
    {
        return self::validatorOf($validator)->fixtureCases();
    }

    /**
     * Walks every file once for every registered rule, the first time a process asks; an architecture test calls it
     * while it is prepared, so the walk counts against the preparation's time and never against one rule's.
     */
    public static function walk(): void
    {
        self::$facts ??= self::walkAll();
    }

    /**
     * Whether this process walked the project already.
     */
    public static function hasWalked(): bool
    {
        return self::$facts !== null;
    }

    /**
     * What the rule finds in the project, walking every file once for all rules on the first call of a process; a
     * rule registered for its facts is judged the first time it is asked.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return list<mixed>
     */
    public static function findingsOf(string $validator): array
    {
        self::$findings ??= self::run();

        return self::$findings[$validator] ??= self::judged(self::validatorOf($validator), self::factsOf($validator));
    }

    /**
     * What the rule kept from each PHP file under the paths, by absolute path, read from the one walk; a file the walk
     * did not cover is walked for this rule alone. A rule built with settings of its own is passed as the scan itself.
     *
     * @template TFinding
     *
     * @param  class-string<ArchitectureValidator<TFinding>>|FileScan<TFinding>  $validator
     * @param  list<string>  $paths  absolute folders and files
     * @return array<string, list<TFinding>>
     */
    public static function findingsByFile(string|FileScan $validator, array $paths): array
    {
        if (is_string($validator)) {
            self::walk();
        }

        $memoKey = self::memoKeyOf($validator);
        $files = self::filesAt($paths, self::fileNamesOf($validator));
        $known = self::$facts[$memoKey] ?? self::$configuredFacts[$memoKey] ?? [];
        $missing = array_values(array_diff($files, array_keys($known)));

        if ($missing !== []) {
            $walked = ScanCache::walkScoped([self::scanOf($validator)], [$missing]);
            $known = array_replace($known, $walked[0]);
            self::keep($memoKey, $known, is_string($validator));
        }

        /** @var array<string, list<TFinding>> $findings */
        $findings = array_intersect_key($known, array_flip($files));

        return $findings;
    }

    /**
     * What the rule kept from every PHP file under the folders, by absolute file path.
     *
     * @template TFinding
     *
     * @param  class-string<ArchitectureValidator<TFinding>>|FileScan<TFinding>  $validator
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
     * @param  class-string<ArchitectureValidator<TFinding>>|FileScan<TFinding>  $validator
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
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    public static function messageOf(string $validator): string
    {
        return self::validatorOf($validator)->message();
    }

    /**
     * Walks every file once for every rule and lets each judge the facts it kept.
     *
     * @return array<class-string<ArchitectureValidator<mixed>>, list<mixed>>
     */
    private static function run(): array
    {
        self::$facts ??= self::walkAll();
        $validators = array_map(self::validatorOf(...), self::VALIDATORS);
        $facts = array_map(self::factsOf(...), self::VALIDATORS);
        $findings = array_map(self::judged(...), $validators, $facts);

        return array_combine(self::VALIDATORS, $findings);
    }

    /**
     * Walks every file once for every registered rule, each file handed to the rules whose paths hold it.
     *
     * @return array<string, array<string, list<mixed>>>
     */
    private static function walkAll(): array
    {
        $classes = [...self::VALIDATORS, ...self::FACT_SCANS];
        $validators = array_map(self::validatorOf(...), $classes);
        $filesByValidator = array_map(self::filesOf(...), $validators);
        $fileCount = count(array_unique(array_merge(...$filesByValidator)));
        $ruleCount = count($classes);
        self::notify("Architecture walk: {$ruleCount} rules over {$fileCount} files");
        $started = microtime(true);
        $facts = ScanCache::walkScoped($validators, $filesByValidator, self::notifyProgress(...));
        $seconds = round(microtime(true) - $started, 1);
        self::notify("Architecture walk: done in {$seconds}s");

        return array_combine($classes, $facts);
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
    private static function notify(string $line): void
    {
        $process = getenv('TEST_TOKEN');
        $worker = $process === false ? '' : " (worker {$process})";

        fwrite(STDERR, $line.$worker.PHP_EOL);
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return array<string, list<mixed>>
     */
    private static function factsOf(string $validator): array
    {
        $files = self::filesOf(self::validatorOf($validator));
        $known = self::$facts[$validator] ?? [];

        // A test may have walked the rule over its fixtures too; the rule judges only its own paths.
        return array_intersect_key($known, array_flip($files));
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
     * @param  class-string<ArchitectureValidator<mixed>>|FileScan<mixed>  $scan
     * @return non-empty-list<string>
     */
    private static function fileNamesOf(string|FileScan $scan): array
    {
        $built = is_string($scan) ? self::validatorOf($scan) : $scan;

        return $built instanceof ArchitectureValidator ? $built->fileNames() : ['*.php'];
    }

    /**
     * @param  list<string>  $paths
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private static function listedFilesAt(array $paths, array $fileNames): array
    {
        $files = array_values(array_filter($paths, is_file(...)));
        $listed = DomainFileReader::matching($paths, $fileNames);

        return array_values(array_unique([...$files, ...$listed]));
    }

    /**
     * Keeps what a rule kept from its files for the rest of the process: a registered rule beside the walk's facts, a
     * configured scan apart, so asking for one never starts the walk of every rule.
     *
     * @param  array<string, list<mixed>>  $known
     */
    private static function keep(string $memoKey, array $known, bool $isRegistered): void
    {
        if ($isRegistered) {
            self::$facts[$memoKey] = $known;

            return;
        }

        self::$configuredFacts[$memoKey] = $known;
    }

    /**
     * The registered rule of the class, or the configured scan itself.
     *
     * @param  class-string<ArchitectureValidator<mixed>>|FileScan<mixed>  $validator
     * @return FileScan<mixed>
     */
    private static function scanOf(string|FileScan $validator): FileScan
    {
        return is_string($validator) ? self::validatorOf($validator) : $validator;
    }

    /**
     * A registered rule is kept by its class, a configured scan by its class and key.
     *
     * @param  class-string<ArchitectureValidator<mixed>>|FileScan<mixed>  $validator
     */
    private static function memoKeyOf(string|FileScan $validator): string
    {
        return is_string($validator) ? $validator : $validator::class.'#'.$validator->key();
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return ArchitectureValidator<mixed>
     */
    private static function validatorOf(string $validator): ArchitectureValidator
    {
        return self::$validators[$validator] ??= new $validator();
    }

    /**
     * The PHP files under the validator's paths.
     *
     * @param  ArchitectureValidator<mixed>  $validator
     * @return list<string>
     */
    private static function filesOf(ArchitectureValidator $validator): array
    {
        return self::filesAt($validator->paths(), $validator->fileNames());
    }

    /**
     * @param  ArchitectureValidator<mixed>  $validator
     * @param  array<string, list<mixed>>  $facts
     * @return list<mixed>
     */
    private static function judged(ArchitectureValidator $validator, array $facts): array
    {
        return $validator->validate($facts);
    }
}

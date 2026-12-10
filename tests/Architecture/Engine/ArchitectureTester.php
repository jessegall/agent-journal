<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Tests\Architecture\Support\ActorCategoryScan;
use Tests\Architecture\Support\ActorReferenceCopyScan;
use Tests\Architecture\Support\AssignmentWriteScan;
use Tests\Architecture\Support\BaselineScan;
use Tests\Architecture\Support\BindingDefinitionScan;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\ChildPageScan;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\ClosedHookPointScan;
use Tests\Architecture\Support\CodeReadScan;
use Tests\Architecture\Support\CollectionArrayScan;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Architecture\Support\CommandParameterOrder;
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
use Tests\Architecture\Support\FileFunctionScan;
use Tests\Architecture\Support\FormattedDateArgumentScan;
use Tests\Architecture\Support\ForwardingConstantScan;
use Tests\Architecture\Support\ForwardingPipeScan;
use Tests\Architecture\Support\FrontendGlobScan;
use Tests\Architecture\Support\FrontendImportScan;
use Tests\Architecture\Support\HandBuiltRequestValueScan;
use Tests\Architecture\Support\HandlerStepSpacing;
use Tests\Architecture\Support\HookMethodNameScan;
use Tests\Architecture\Support\HookReplyScan;
use Tests\Architecture\Support\HttpContainerAccessScan;
use Tests\Architecture\Support\HttpOnlyServiceScan;
use Tests\Architecture\Support\HttpRequestScan;
use Tests\Architecture\Support\HttpServiceQueryScan;
use Tests\Architecture\Support\ImportedNameScan;
use Tests\Architecture\Support\InboxOwnershipScan;
use Tests\Architecture\Support\InertiaHeaderScan;
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Architecture\Support\InterfaceOptionScan;
use Tests\Architecture\Support\InterfacesDeclared;
use Tests\Architecture\Support\JournalCallScan;
use Tests\Architecture\Support\JsonDecodeScan;
use Tests\Architecture\Support\ListItemScan;
use Tests\Architecture\Support\LiteralSentenceAssertionScan;
use Tests\Architecture\Support\LiveValueScan;
use Tests\Architecture\Support\MappedCollectionScan;
use Tests\Architecture\Support\MethodEffectScan;
use Tests\Architecture\Support\ModelCreateThenReadScan;
use Tests\Architecture\Support\ModelFieldScan;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\ModelResourceScan;
use Tests\Architecture\Support\ModelWriteScan;
use Tests\Architecture\Support\MorphKeyScan;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Architecture\Support\NamedTwiceScan;
use Tests\Architecture\Support\NamespacesDeclared;
use Tests\Architecture\Support\NamesUsed;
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
use Tests\Architecture\Support\PipelineUseScan;
use Tests\Architecture\Support\PrivateRootFolderScan;
use Tests\Architecture\Support\PruningThroughModelScan;
use Tests\Architecture\Support\PublicMethodDeclarationScan;
use Tests\Architecture\Support\PublicMethodStoryScan;
use Tests\Architecture\Support\RawNavigationScan;
use Tests\Architecture\Support\RawRecordAccess;
use Tests\Architecture\Support\RawReflectionScan;
use Tests\Architecture\Support\RawSqlScan;
use Tests\Architecture\Support\ReadClassScan;
use Tests\Architecture\Support\ReadTimeTypeTestScan;
use Tests\Architecture\Support\RelationQueryScan;
use Tests\Architecture\Support\RelationScopeNameScan;
use Tests\Architecture\Support\RenamingToArrayScan;
use Tests\Architecture\Support\ReplyPieceTextScan;
use Tests\Architecture\Support\RepositoryNameScan;
use Tests\Architecture\Support\RequestScopeScan;
use Tests\Architecture\Support\RequestServiceScan;
use Tests\Architecture\Support\ResolverNameScan;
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
use Tests\Architecture\Support\StringLiteralScan;
use Tests\Architecture\Support\StringValueWrapScan;
use Tests\Architecture\Support\SwallowedFailureScan;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\TernaryWorkScan;
use Tests\Architecture\Support\TestClassMethodScan;
use Tests\Architecture\Support\ThrowOnlyGuardScan;
use Tests\Architecture\Support\TrailingNullScan;
use Tests\Architecture\Support\TraitsUsed;
use Tests\Architecture\Support\TransactionSqlScan;
use Tests\Architecture\Support\TypesDeclared;
use Tests\Architecture\Support\TypeShapeScan;
use Tests\Architecture\Support\UndocumentedMutationScan;
use Tests\Architecture\Support\UntypedConstantScan;
use Tests\Architecture\Support\ValueConstructorScan;
use Tests\Architecture\Support\VerbNamedTypeScan;
use Tests\Architecture\Support\WireArrayScan;
use Tests\Architecture\Support\WrappedTextKeyScan;
use Tests\Architecture\Validators\CodeStyle\BindingRulesValidator;
use Tests\Architecture\Validators\CodeStyle\DirectFileAccessValidator;
use Tests\Architecture\Validators\CodeStyle\FilterContractValidator;
use Tests\Architecture\Validators\CodeStyle\FluentChainValidator;
use Tests\Architecture\Validators\CodeStyle\PipelineRulesValidator;
use Tests\Architecture\Validators\CodeStyle\ScriptShapeValidator;
use Tests\Architecture\Validators\CodeStyle\SingleKeySpreadValidator;
use Tests\Architecture\Validators\CodeStyle\VariadicIdsValidator;
use Tests\Architecture\Validators\Data\ConstructorValidationValidator;
use Tests\Architecture\Validators\Data\DataExitValidator;
use Tests\Architecture\Validators\Data\FormattedDatesValidator;
use Tests\Architecture\Validators\Data\IdPropertyRuleValidator;
use Tests\Architecture\Validators\Data\ValueRulesValidator;
use Tests\Architecture\Validators\Domains\AgentColumnValidator;
use Tests\Architecture\Validators\Domains\CoreNamesDomainValidator;
use Tests\Architecture\Validators\Domains\DomainBoundaryValidator;
use Tests\Architecture\Validators\Domains\EventGroupValidator;
use Tests\Architecture\Validators\Domains\NamesOutsideSitesValidator;
use Tests\Architecture\Validators\Domains\ProjectScopeUseValidator;
use Tests\Architecture\Validators\Domains\StateTypeKeyValidator;
use Tests\Architecture\Validators\Domains\TableUseValidator;
use Tests\Architecture\Validators\Frontend\AddressQueryReadValidator;
use Tests\Architecture\Validators\Frontend\FrontendDeliveryValidator;
use Tests\Architecture\Validators\Frontend\FrontendImportValidator;
use Tests\Architecture\Validators\Frontend\FrontendInventedValueValidator;
use Tests\Architecture\Validators\Frontend\LibraryReuseValidator;
use Tests\Architecture\Validators\Frontend\PageChangeListenerValidator;
use Tests\Architecture\Validators\Frontend\PagePollValidator;
use Tests\Architecture\Validators\Frontend\SharedMarkupValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeAgentDaemonSubnetValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeCredentialValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeEnvironmentValidator;
use Tests\Architecture\Validators\Infrastructure\ComposeRestartPolicyValidator;
use Tests\Architecture\Validators\Infrastructure\DockerfileCacheValidator;
use Tests\Architecture\Validators\Infrastructure\DockerImportValidator;
use Tests\Architecture\Validators\Infrastructure\DriverImplementationsValidator;
use Tests\Architecture\Validators\Infrastructure\EnvironmentVariableValidator;
use Tests\Architecture\Validators\Infrastructure\GatewayProgramsImageValidator;
use Tests\Architecture\Validators\Infrastructure\ImageInstructionValidator;
use Tests\Architecture\Validators\Infrastructure\ShellScriptValidator;
use Tests\Architecture\Validators\Models\AccessorReadValidator;
use Tests\Architecture\Validators\Models\AgentModelMethodValidator;
use Tests\Architecture\Validators\Models\ArrayCastValidator;
use Tests\Architecture\Validators\Models\AuthoredModelValidator;
use Tests\Architecture\Validators\Models\ColumnJsonValidator;
use Tests\Architecture\Validators\Models\DomainModelConventionValidator;
use Tests\Architecture\Validators\Models\HandWrittenLinkTypeValidator;
use Tests\Architecture\Validators\Models\ModelAccessorValidator;
use Tests\Architecture\Validators\Models\ModelClauseValidator;
use Tests\Architecture\Validators\Models\ModelCommandBoundaryValidator;
use Tests\Architecture\Validators\Models\ModelConstructorValidator;
use Tests\Architecture\Validators\Models\ModelSectionValidator;
use Tests\Architecture\Validators\Models\ModelThrowValidator;
use Tests\Architecture\Validators\Models\ModelTimestampCastValidator;
use Tests\Architecture\Validators\Models\OutsideQueryValidator;
use Tests\Architecture\Validators\Models\ScopeIndexValidator;
use Tests\Architecture\Validators\Models\TableModelValidator;
use Tests\Architecture\Validators\Pages\BroadPageChangeValidator;
use Tests\Architecture\Validators\Pages\CodedRefusalValidator;
use Tests\Architecture\Validators\Pages\ListPageLayoutValidator;
use Tests\Architecture\Validators\Pages\PageLayoutBaseValidator;
use Tests\Architecture\Validators\Pages\PageLayoutNameValidator;
use Tests\Architecture\Validators\Pages\PageTextValidator;
use Tests\Architecture\Validators\Rebuild\DeprecatedUseValidator;
use Tests\Architecture\Validators\Rebuild\MethodDescriptionValidator;
use Tests\Architecture\Validators\Rebuild\TestedSubjectsValidator;
use Tests\Architecture\Validators\Tests\ArchitectureTestValidator;
use Tests\Architecture\Validators\Tests\PureValidatorValidator;
use Tests\Architecture\Validators\Tests\RefactorToolValidator;
use Tests\Architecture\Validators\Tests\TestDatabaseTraitValidator;
use Tests\Architecture\Validators\Tests\TestNameValidator;
use Tests\Architecture\Validators\Tests\TestOverlapValidator;
use Tests\Architecture\Validators\Tests\UnitTestDatabaseTraitValidator;
use Tests\Architecture\Validators\Tests\WireTestsValidator;
use Tests\Architecture\Validators\Wording\AgentTextKeyValidator;
use Tests\Architecture\Validators\Wording\AgentTextToolNameValidator;
use Tests\Architecture\Validators\Wording\ClassTermValidator;
use Tests\Architecture\Validators\Wording\CommentValidator;
use Tests\Architecture\Validators\Wording\CoreChatValidator;
use Tests\Architecture\Validators\Wording\CoreTextValidator;
use Tests\Architecture\Validators\Wording\DriverWordValidator;
use Tests\Architecture\Validators\Wording\FrontendNamesValidator;
use Tests\Architecture\Validators\Wording\JournalReferenceValidator;
use Tests\Architecture\Validators\Wording\OldCodeWordsValidator;
use Tests\Architecture\Validators\Wording\PhpNamesValidator;
use Tests\Architecture\Validators\Wording\RemovedAuthorizationNameValidator;
use Tests\Architecture\Validators\Wording\ScreenTextValidator;
use Tests\Architecture\Validators\Wording\ScriptCommentValidator;
use Tests\Architecture\Validators\Wording\ServiceNamesValidator;
use Tests\Architecture\Validators\Wording\SharedPrefixNamesValidator;
use Tests\Architecture\Validators\Wording\SingleImplementationValidator;
use Tests\Architecture\Validators\Wording\UserWordValidator;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\FileScan;
use Tests\Deprecated\Support\ScanCache\ScanCache;
use Tests\Deprecated\Support\ScanCache\WalkTimings;

/**
 * Runs every architecture rule of the project in one walk: each PHP file is read once and its one tree is handed to
 * every validator whose paths hold it, then each validator judges what it kept. The walk runs once a process, on the
 * first finding asked for, and every rule after it reads from memory.
 */
final class ArchitectureTester
{
    /**
     * How much of a file's head is read to find its @deprecated tag.
     */
    private const int DEPRECATED_HEAD_BYTES = 16384;

    /**
     * Every architecture rule that judges the project itself, each run by ArchitectureTest from the one walk.
     *
     * @var list<class-string<ArchitectureValidator<mixed>>>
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
     * The tests ArchitectureTest runs for each rule, as a run's filter names them.
     */
    /**
     * Whether each PHP file carries @deprecated, by its path, read once per run.
     *
     * @var array<string, bool>
     */
    private static array $deprecatedFiles = [];

    private const array RULE_TESTS = [
        'test_the_project_keeps_the_rule',
        'test_the_rule_s_own_tests_pass',
        'test_the_rule_proves_itself',
        'test_the_rule_finds_exactly_what_its_fixtures_hold',
        'test_the_rule_s_tool_fixes_its_fixtures',
    ];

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
        CommandTestRequestScan::class,
        ComposeAgentDaemonSubnetValidator::class,
        ComposeCredentialValidator::class,
        ComposeEnvironmentValidator::class,
        ComposeRestartPolicyValidator::class,
        ConfigKeyScan::class,
        ConstructorValidationValidator::class,
        ContainerTagScan::class,
        PageRendersByHand::class,
        FrontendImportValidator::class,
        CoreTextValidator::class,
        DataClassScan::class,
        DataExitValidator::class,
        TypesDeclared::class,
        PageDeclarationScan::class,
        DirectFileAccessValidator::class,
        AgentColumnValidator::class,
        AgentModelMethodValidator::class,
        DomainBoundaryValidator::class,
        DomainModelConventionValidator::class,
        DriverImplementationsValidator::class,
        DriverWordValidator::class,
        EmptyDefaultScan::class,
        EnvironmentVariableValidator::class,
        EventGroupValidator::class,
        FilterContractValidator::class,
        FluentChainValidator::class,
        FormattedDatesValidator::class,
        FrontendInventedValueValidator::class,
        GatewayProgramsImageValidator::class,
        HandBuiltRequestValueScan::class,
        RemovedAuthorizationNameValidator::class,
        HookReplyScan::class,
        HttpContainerAccessScan::class,
        HttpOnlyServiceScan::class,
        HttpRequestScan::class,
        HttpServiceQueryScan::class,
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
        StringLiteralScan::class,
        NamesUsed::class,
        ClassesDeclared::class,
        ModelCommandBoundaryValidator::class,
        ModelConstructorValidator::class,
        ModelCreateThenReadScan::class,
        ModelTimestampCastValidator::class,
        HandWrittenLinkTypeValidator::class,
        NamedIfScan::class,
        NegatedFilterScan::class,
        CoreChatValidator::class,
        PagePollValidator::class,
        NullableOptionScan::class,
        OldCodeWordsValidator::class,
        DeprecatedUseValidator::class,
        TestedSubjectsValidator::class,
        MethodDescriptionValidator::class,
        CoreNamesDomainValidator::class,
        ClassTermValidator::class,
        OptionalInputReadScan::class,
        OptionalInterfaceScan::class,
        PageChangeListenerValidator::class,
        BroadPageChangeValidator::class,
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
        RawNavigationScan::class,
        RawReflectionScan::class,
        RawSqlScan::class,
        TableUseValidator::class,
        ReadTimeTypeTestScan::class,
        StaticFactoryScan::class,
        RequestScopeScan::class,
        RequestServiceScan::class,
        CollectionArrayScan::class,
        ResolverNameScan::class,
        ResolverValueScan::class,
        RestoredScopeScan::class,
        RouteNameCallsScan::class,
        ServiceNamesValidator::class,
        SharedMarkupValidator::class,
        ScriptShapeValidator::class,
        ShellScriptValidator::class,
        SourceShapedValueScan::class,
        StateBehaviourScan::class,
        InterfaceOptionScan::class,
        StatePushScan::class,
        SwallowedFailureScan::class,
        TableModelValidator::class,
        TestDatabaseTraitValidator::class,
        TestClassMethodScan::class,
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
        AccessorReadValidator::class,
        CodeReadScan::class,
        ArrayCastValidator::class,
        AssignmentWriteScan::class,
        StaticModelCallScan::class,
        ColumnJsonValidator::class,
        CommandParameterOrder::class,
        ConstructorShapeScan::class,
        DockerfileCacheValidator::class,
        ComparedValueScan::class,
        ForwardingConstantScan::class,
        HandlerStepSpacing::class,
        HookMethodNameScan::class,
        InlineArgumentScan::class,
        LiteralSentenceAssertionScan::class,
        ModelAccessorValidator::class,
        ModelClauseValidator::class,
        ModelQueryOwnershipScan::class,
        ModelSectionValidator::class,
        ModelThrowValidator::class,
        SilentMutationScan::class,
        NegatedConditionScan::class,
        NestedCallScan::class,
        NestedClosureScan::class,
        BaselineScan::class,
        RepositoryNameScan::class,
        OutsideQueryValidator::class,
        PageDataResolverNameScan::class,
        PruningThroughModelScan::class,
        PublicMethodStoryScan::class,
        ReadClassScan::class,
        RefactorToolValidator::class,
        RelationQueryScan::class,
        RelationScopeNameScan::class,
        ReplyPieceTextScan::class,
        SingleImplementationValidator::class,
        SingleKeySpreadValidator::class,
        SingleUseIfConditionScan::class,
        StackWriteScan::class,
        StateEffectScan::class,
        StateReturnScan::class,
        StateTypeKeyValidator::class,
        StaticCacheScan::class,
        StatusNamedStateScan::class,
        StringValueWrapScan::class,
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
     * @var list<class-string<ArchitectureValidator<mixed>>>
     */
    private const array FACT_SCANS = [
        CommandIdScan::class,
        ImportedNameScan::class,
        BindingDefinitionScan::class,
        CallGraphScan::class,
        ConstructorThrowScan::class,
        CopyingFactoryScan::class,
        DataExitScan::class,
        DependsOnResultScan::class,
        DomainSwitchQuestionScan::class,
        FileFunctionScan::class,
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
        ModelFieldScan::class,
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
     * @var array<class-string<ArchitectureValidator<mixed>>, list<mixed>>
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
    public static function fixturesOf(string $validator): array
    {
        return self::validatorOf($validator)->tests()->fixtures();
    }

    /**
     * Walks every file once for every registered rule, the first time a process asks; an architecture test calls it
     * while it is prepared, so the walk counts against the preparation's time and never against one rule's.
     */
    public static function walk(): void
    {
        if (! self::$isWalked) {
            self::warmAll();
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
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return list<mixed>
     */
    public static function findingsOf(string $validator): array
    {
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
        $memoKey = self::memoKeyOf($validator);
        $files = self::withoutDeprecated(self::filesAt($paths, self::fileNamesOf($validator)), self::scanOf($validator));
        $known = is_string($validator) ? [] : self::$configuredFacts[$memoKey] ?? [];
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
     * Walks every file once for every registered rule, each file handed to the rules whose paths hold it.
     *
     * @return array<string, array<string, list<mixed>>>
     */
    private static function warmAll(): void
    {
        $classes = array_values(array_filter([...self::VALIDATORS, ...self::FACT_SCANS], self::isAskedFor(...)));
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

        foreach (WalkTimings::lines(25) as $line) {
            self::notify("Architecture walk time: {$line}");
        }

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
        $process = getenv('TEST_TOKEN') ?: getenv('WALK_WORKER');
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
     * Whether a run asks for the rule: every rule, unless the run names a test filter, then the rules one of whose
     * tests the filter matches. Another rule's facts that a rule reads are collected when it reads them.
     */
    private static function isAskedFor(string $rule): bool
    {
        $filter = (string) getenv(self::WALK_FILTER);

        if ($filter === '') {
            return true;
        }

        $pattern = '/'.str_replace('/', '\\/', $filter).'/i';
        $short = class_basename($rule);

        foreach (self::RULE_TESTS as $test) {
            if (@preg_match($pattern, "{$test} {$short}") === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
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
        return self::withoutDeprecated(self::filesAt($validator->paths(), $validator->fileNames()), $validator);
    }

    /**
     * The files a rule judges: every file but those marked @deprecated, which no rule judges (owner 69324), unless the
     * rule reads them on purpose, as the deprecated-use rule does to learn which classes are deprecated.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function withoutDeprecated(array $files, FileScan $scan): array
    {
        return array_values(array_filter($files, static fn (string $file) => ! self::isDeprecatedFile($file)));
    }

    /**
     * Whether a file is old code no rule judges: it lies in a folder named Deprecated, a fixture aside, or its head
     * carries the @deprecated tag.
     */
    private static function isDeprecatedFile(string $file): bool
    {
        if (! str_ends_with($file, '.php')) {
            return false;
        }

        return self::$deprecatedFiles[$file] ??= self::isInDeprecatedFolder($file) || self::headIsDeprecated($file);
    }

    private static function isInDeprecatedFolder(string $file): bool
    {
        return str_contains($file, '/Deprecated/') && ! str_contains($file, '/Fixtures/');
    }

    /**
     * Whether the file's first part, where its type's doc comment stands, carries the @deprecated tag: only that part
     * is read.
     */
    private static function headIsDeprecated(string $file): bool
    {
        $head = (string) file_get_contents($file, length: self::DEPRECATED_HEAD_BYTES);

        return str_contains($head, "\n * @deprecated");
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

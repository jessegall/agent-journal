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
use Tests\Architecture\Support\HandlerStaticMethodScan;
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
use Tests\Architecture\Support\VariadicIdsScan;
use Tests\Architecture\Support\VerbNamedTypeScan;
use Tests\Architecture\Support\WireArrayScan;
use Tests\Architecture\Support\WrappedTextKeyScan;
use Tests\Architecture\Validators\AuthoredModelValidator;
use Tests\Architecture\Validators\PureValidatorValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ScanCache;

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
    ];

    /**
     * Every scan whose facts a named architecture test judges, kept from the same one walk. A scan whose facts are as
     * big as a catalogue of the project, such as every identifier or every string, stays out: it is walked only when
     * its own test asks.
     *
     * @var list<class-string<ArchitectureValidator<mixed>>>
     */
    private const array FACT_SCANS = [
        AccessNeedleScan::class,
        ActorCategoryScan::class,
        ActorReferenceCopyScan::class,
        AfterCommitByHandScan::class,
        AssignmentWriteScan::class,
        BaselineScan::class,
        BindingDefinitionScan::class,
        BusDispatchScan::class,
        CallGraphScan::class,
        ChildPageScan::class,
        ClassesDeclared::class,
        ClosedHookPointScan::class,
        CodeReadScan::class,
        CollectionArrayScan::class,
        CommandDeclarationScan::class,
        CommandIdScan::class,
        CommandParameterOrder::class,
        CommandResultTypeScan::class,
        CommandTestRequestScan::class,
        ComparedValueScan::class,
        ConfigKeyScan::class,
        ConstructorShapeScan::class,
        ConstructorThrowScan::class,
        ContainerTagScan::class,
        CopyingFactoryScan::class,
        DataClassScan::class,
        DataExitScan::class,
        DependsOnResultScan::class,
        DomainSwitchQuestionScan::class,
        EagerPageValueScan::class,
        EmptyDefaultScan::class,
        EventCallScan::class,
        FileFunctionScan::class,
        FormattedDateArgumentScan::class,
        ForwardingConstantScan::class,
        ForwardingPipeScan::class,
        FrontendGlobScan::class,
        FrontendImportScan::class,
        HandBuiltRequestValueScan::class,
        HandledByScan::class,
        HandlerJobDispatchScan::class,
        HandlerNullScan::class,
        HandlerRecordWriteScan::class,
        HandlerReplyTypeScan::class,
        HandlerStaticMethodScan::class,
        HandlerStepSpacing::class,
        HandlerStringResultScan::class,
        HandlerStyleScan::class,
        HandlerYieldScan::class,
        HookMethodNameScan::class,
        HookReplyScan::class,
        HttpContainerAccessScan::class,
        HttpOnlyServiceScan::class,
        HttpRequestScan::class,
        HttpServiceQueryScan::class,
        IdOnlyReadScan::class,
        ImportedNameScan::class,
        InboxOwnershipScan::class,
        InlineArgumentScan::class,
        InterfaceOptionScan::class,
        InterfacesDeclared::class,
        JournalCallScan::class,
        JsonDecodeScan::class,
        ListItemScan::class,
        ListenerResultScan::class,
        LiteralSentenceAssertionScan::class,
        LiveValueScan::class,
        LockReadScan::class,
        MappedCollectionScan::class,
        MethodEffectScan::class,
        ModelCreateThenReadScan::class,
        ModelFieldScan::class,
        ModelQueryOwnershipScan::class,
        ModelReadScan::class,
        ModelResolverUseScan::class,
        ModelResourceScan::class,
        ModelWriteScan::class,
        MorphKeyScan::class,
        NamedIfScan::class,
        NamedTwiceScan::class,
        NamespacesDeclared::class,
        NegatedConditionScan::class,
        NegatedFilterScan::class,
        NestedCallScan::class,
        NestedClosureScan::class,
        NullableOptionScan::class,
        OptionalInputReadScan::class,
        OptionalInterfaceScan::class,
        PageClassRoleScan::class,
        PageComponentFileScan::class,
        PageComponentLoadScan::class,
        PageComponentScan::class,
        PageDataResolverNameScan::class,
        PageDeclarationScan::class,
        PageReadScan::class,
        PageRendersByHand::class,
        ParameterCommentScan::class,
        ParserMakingScan::class,
        PassThroughHandlerScan::class,
        PermissionDecisionScan::class,
        PipelineUseScan::class,
        PolicyModelScan::class,
        PrivateRootFolderScan::class,
        PruningThroughModelScan::class,
        PublicMethodDeclarationScan::class,
        PublicMethodStoryScan::class,
        RawLockScan::class,
        RawNavigationScan::class,
        RawRecordAccess::class,
        RawReflectionScan::class,
        RawSqlScan::class,
        ReadClassScan::class,
        ReadTimeTypeTestScan::class,
        RecordIdentityScan::class,
        RelationQueryScan::class,
        RelationScopeNameScan::class,
        RenamingToArrayScan::class,
        ReplyPieceTextScan::class,
        RepositoryNameScan::class,
        RequestScopeScan::class,
        RequestServiceScan::class,
        ResolverClassScan::class,
        ResolverConstructorScan::class,
        ResolverInstantiationScan::class,
        ResolverNameScan::class,
        ResolverOnlyMethodScan::class,
        ResolverRelationshipScan::class,
        ResolverShapeScan::class,
        ResolverUseScan::class,
        ResolverValueScan::class,
        ResourceBuildScan::class,
        RestoredScopeScan::class,
        RouteNameCallsScan::class,
        RulesMethodScan::class,
        SilentMutationScan::class,
        SingleUseIfConditionScan::class,
        SourceShapedValueScan::class,
        StackWriteScan::class,
        StateBehaviourScan::class,
        StateEffectScan::class,
        StatePushScan::class,
        StateReturnScan::class,
        StaticCacheScan::class,
        StaticFactoryScan::class,
        StaticModelCallScan::class,
        StatusNamedStateScan::class,
        StringValueWrapScan::class,
        SwallowedFailureScan::class,
        TableScan::class,
        TernaryWorkScan::class,
        TestClassMethodScan::class,
        ThinControllerScan::class,
        ThrowOnlyGuardScan::class,
        TrailingNullScan::class,
        TraitsUsed::class,
        TransactionSqlScan::class,
        TypeShapeScan::class,
        TypesDeclared::class,
        UncheckedOptionScan::class,
        UndocumentedMutationScan::class,
        UntypedConstantScan::class,
        UnusedChildReplyScan::class,
        ValueConstructorScan::class,
        VariadicIdsScan::class,
        VerbNamedTypeScan::class,
        WireArrayScan::class,
        WrappedTextKeyScan::class,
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
     * What the rule finds in the project, walking every file once for all rules on the first call of a process.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @return list<mixed>
     */
    public static function findingsOf(string $validator): array
    {
        self::$findings ??= self::run();

        return self::$findings[$validator];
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
        $files = self::filesAt($paths);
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
     * The PHP files under the folders and the files named.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function filesAt(array $paths): array
    {
        $listKey = implode("\0", $paths);

        return self::$fileLists[$listKey] ??= self::listedFilesAt($paths);
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function listedFilesAt(array $paths): array
    {
        $files = array_values(array_filter($paths, is_file(...)));

        return array_values(array_unique([...$files, ...DomainFileReader::in($paths)]));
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
        return self::filesAt($validator->paths());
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

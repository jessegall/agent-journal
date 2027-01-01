<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Tools\Refactoring\PHP\Support\Exceptions\RefactorToolUnknown;
use Tools\Refactoring\PHP\Tools\CodeStyle\ArgumentHoister;
use Tools\Refactoring\PHP\Tools\CodeStyle\ArrayLineWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\AttributeOrderWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\CallArgumentAdder;
use Tools\Refactoring\PHP\Tools\CodeStyle\CallArgumentReorderer;
use Tools\Refactoring\PHP\Tools\CodeStyle\ClassConstantTypeWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\ClosureNamer;
use Tools\Refactoring\PHP\Tools\CodeStyle\CollectionValueRewriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\ConstantDocumentationCleaner;
use Tools\Refactoring\PHP\Tools\CodeStyle\EnumComparisonWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\FilledOptionWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\FindAttribute;
use Tools\Refactoring\PHP\Tools\CodeStyle\GeneratorReturnWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\GlobalImportRemover;
use Tools\Refactoring\PHP\Tools\CodeStyle\IfConditionInliner;
use Tools\Refactoring\PHP\Tools\CodeStyle\IfConditionNamer;
use Tools\Refactoring\PHP\Tools\CodeStyle\LanguageFileFormatter;
use Tools\Refactoring\PHP\Tools\CodeStyle\LocalArgumentRenamer;
use Tools\Refactoring\PHP\Tools\CodeStyle\LocalInliner;
use Tools\Refactoring\PHP\Tools\CodeStyle\LongCallBreaker;
use Tools\Refactoring\PHP\Tools\CodeStyle\LongConditionBreaker;
use Tools\Refactoring\PHP\Tools\CodeStyle\LongStringSplitter;
use Tools\Refactoring\PHP\Tools\CodeStyle\MethodBodyCaller;
use Tools\Refactoring\PHP\Tools\CodeStyle\MethodDocumentationWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\NamespaceImporter;
use Tools\Refactoring\PHP\Tools\CodeStyle\JqHomeSetter;
use Tools\Refactoring\PHP\Tools\CodeStyle\NegatedConditionWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\NoneArgumentDropper;
use Tools\Refactoring\PHP\Tools\CodeStyle\ObjectParameterWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionComparisonWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionConditionWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionDefaultWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionImportSwitcher;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionTernaryWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\OverrideAttributeWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\ParameterTagWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\PartialCallWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\PositiveQuestionWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\PublicMethodWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\RecordReadHoister;
use Tools\Refactoring\PHP\Tools\CodeStyle\ReturnedCallWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\ReturnTagWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\SectionDividerWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\StandaloneAttributeWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\StatementSpacer;
use Tools\Refactoring\PHP\Tools\CodeStyle\StateQuestionWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\TernaryLocalWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\TernaryNamer;
use Tools\Refactoring\PHP\Tools\CodeStyle\TernaryReturnWriter;
use Tools\Refactoring\PHP\Tools\CodeStyle\TestedFallbackRemover;
use Tools\Refactoring\PHP\Tools\CodeStyle\TrailingNullRemover;
use Tools\Refactoring\PHP\Tools\CodeStyle\UnusedParameterRemover;
use Tools\Refactoring\PHP\Tools\Data\BlankStringWriter;
use Tools\Refactoring\PHP\Tools\Data\BuildableValueWriter;
use Tools\Refactoring\PHP\Tools\Data\CommandDataWriter;
use Tools\Refactoring\PHP\Tools\Data\DataBaseSwitcher;
use Tools\Refactoring\PHP\Tools\Data\DataBuilderWriter;
use Tools\Refactoring\PHP\Tools\Data\EmptyBuildWriter;
use Tools\Refactoring\PHP\Tools\Data\EnvironmentBagWriter;
use Tools\Refactoring\PHP\Tools\Data\InstanceComparisonWriter;
use Tools\Refactoring\PHP\Tools\Data\JournalBaseSwitcher;
use Tools\Refactoring\PHP\Tools\Data\KeyedDtoWriter;
use Tools\Refactoring\PHP\Tools\Data\LazyPageValueWriter;
use Tools\Refactoring\PHP\Tools\Data\NullOptionWriter;
use Tools\Refactoring\PHP\Tools\Data\OmittedValueRemover;
use Tools\Refactoring\PHP\Tools\Data\OneValueMethodWriter;
use Tools\Refactoring\PHP\Tools\Data\OptionCastAttributeRemover;
use Tools\Refactoring\PHP\Tools\Data\StoredOptionCastWriter;
use Tools\Refactoring\PHP\Tools\Data\ValidationAttributeListWriter;
use Tools\Refactoring\PHP\Tools\Data\ValueFromWriter;
use Tools\Refactoring\PHP\Tools\DeadCode\DeadClassRemover;
use Tools\Refactoring\PHP\Tools\Domains\ApiOrFailWriter;
use Tools\Refactoring\PHP\Tools\Domains\ApiPlainValueWriter;
use Tools\Refactoring\PHP\Tools\Domains\ApiResourceWriter;
use Tools\Refactoring\PHP\Tools\Domains\AuthenticatedActorMover;
use Tools\Refactoring\PHP\Tools\Domains\CommandIdReadWriter;
use Tools\Refactoring\PHP\Tools\Domains\CommandMerger;
use Tools\Refactoring\PHP\Tools\Domains\CommandReturnWriter;
use Tools\Refactoring\PHP\Tools\Domains\DeleteActionWriter;
use Tools\Refactoring\PHP\Tools\Domains\DriverClassWriter;
use Tools\Refactoring\PHP\Tools\Domains\EndpointRequestWriter;
use Tools\Refactoring\PHP\Tools\Domains\FactAttributeWriter;
use Tools\Refactoring\PHP\Tools\Domains\HandlerChildBinder;
use Tools\Refactoring\PHP\Tools\Domains\HandlerCommandFirst;
use Tools\Refactoring\PHP\Tools\Domains\HookAttributeWriter;
use Tools\Refactoring\PHP\Tools\Domains\PageReaderWriter;
use Tools\Refactoring\PHP\Tools\Domains\PageRouteMover;
use Tools\Refactoring\PHP\Tools\Domains\ReloadSignalWriter;
use Tools\Refactoring\PHP\Tools\Domains\RequiredCoreDomainWriter;
use Tools\Refactoring\PHP\Tools\Domains\ScopedRequestWriter;
use Tools\Refactoring\PHP\Tools\Domains\SharedServiceWriter;
use Tools\Refactoring\PHP\Tools\Domains\StateAttributeWriter;
use Tools\Refactoring\PHP\Tools\Domains\StateSectionSorter;
use Tools\Refactoring\PHP\Tools\Domains\StoreCallInliner;
use Tools\Refactoring\PHP\Tools\Domains\StoreInterfaceWriter;
use Tools\Refactoring\PHP\Tools\Domains\ToolCommandWriter;
use Tools\Refactoring\PHP\Tools\Domains\ToolDataWriter;
use Tools\Refactoring\PHP\Tools\Domains\UnusedCommandPropertyRemover;
use Tools\Refactoring\PHP\Tools\Edits\AddDocumentTag;
use Tools\Refactoring\PHP\Tools\Edits\CallReplacer;
use Tools\Refactoring\PHP\Tools\Edits\CommentTextWriter;
use Tools\Refactoring\PHP\Tools\Edits\ConstructorParameterDropper;
use Tools\Refactoring\PHP\Tools\Edits\EnumCaseReplacer;
use Tools\Refactoring\PHP\Tools\Edits\JournalReferenceRemover;
use Tools\Refactoring\PHP\Tools\Edits\MethodRemover;
use Tools\Refactoring\PHP\Tools\Edits\RemoveAttribute;
use Tools\Refactoring\PHP\Tools\Edits\RemoveDocumentTag;
use Tools\Refactoring\PHP\Tools\Edits\RemoveInterface;
use Tools\Refactoring\PHP\Tools\Edits\RunInboxArgumentWriter;
use Tools\Refactoring\PHP\Tools\Edits\TraitAdder;
use Tools\Refactoring\PHP\Tools\Frontend\ComponentExtractor;
use Tools\Refactoring\PHP\Tools\Frontend\ComponentSectioner;
use Tools\Refactoring\PHP\Tools\Frontend\ComponentSplitter;
use Tools\Refactoring\PHP\Tools\Frontend\ConstantRenamer;
use Tools\Refactoring\PHP\Tools\Frontend\DerivedPropertyMover;
use Tools\Refactoring\PHP\Tools\Frontend\NullComparisonShortener;
use Tools\Refactoring\PHP\Tools\Frontend\TemplateConditionWriter;
use Tools\Refactoring\PHP\Tools\Frontend\TemplateFlattener;
use Tools\Refactoring\PHP\Tools\Models\CastClassWriter;
use Tools\Refactoring\PHP\Tools\Models\ChangeEventWriter;
use Tools\Refactoring\PHP\Tools\Models\ClearAllWriter;
use Tools\Refactoring\PHP\Tools\Models\ConstructorOrderWriter;
use Tools\Refactoring\PHP\Tools\Models\ConstructorsAlwaysMake;
use Tools\Refactoring\PHP\Tools\Models\EnumArgumentWriter;
use Tools\Refactoring\PHP\Tools\Models\EnumColumnValueWriter;
use Tools\Refactoring\PHP\Tools\Models\GivenDataWriter;
use Tools\Refactoring\PHP\Tools\Models\HandedReadMover;
use Tools\Refactoring\PHP\Tools\Models\IdRelationWriter;
use Tools\Refactoring\PHP\Tools\Models\InverseRelationWriter;
use Tools\Refactoring\PHP\Tools\Models\LinkAssignmentWriter;
use Tools\Refactoring\PHP\Tools\Models\LinkSetterWriter;
use Tools\Refactoring\PHP\Tools\Models\LooseValueMover;
use Tools\Refactoring\PHP\Tools\Models\MigrationLister;
use Tools\Refactoring\PHP\Tools\Models\ModelAttributeDefaultWriter;
use Tools\Refactoring\PHP\Tools\Models\ModelResourceWriter;
use Tools\Refactoring\PHP\Tools\Models\ModelSectionSorter;
use Tools\Refactoring\PHP\Tools\Models\ModelSetCallWriter;
use Tools\Refactoring\PHP\Tools\Models\NoneAttributeWriter;
use Tools\Refactoring\PHP\Tools\Models\OptionCastNameWriter;
use Tools\Refactoring\PHP\Tools\Models\OptionClearWriter;
use Tools\Refactoring\PHP\Tools\Models\OptionValueWriter;
use Tools\Refactoring\PHP\Tools\Models\PrivateStepInliner;
use Tools\Refactoring\PHP\Tools\Models\QueryOptionCallWriter;
use Tools\Refactoring\PHP\Tools\Models\RecordDataWriter;
use Tools\Refactoring\PHP\Tools\Models\RedundantScopeRemover;
use Tools\Refactoring\PHP\Tools\Models\RelationApi;
use Tools\Refactoring\PHP\Tools\Models\RelationHasWriter;
use Tools\Refactoring\PHP\Tools\Models\RelationReadMover;
use Tools\Refactoring\PHP\Tools\Models\RelationScopeWriter;
use Tools\Refactoring\PHP\Tools\Models\RepeatedConditionWriter;
use Tools\Refactoring\PHP\Tools\Models\ResourceParameterWriter;
use Tools\Refactoring\PHP\Tools\Models\ResourceShapeWriter;
use Tools\Refactoring\PHP\Tools\Models\ResourceStubWriter;
use Tools\Refactoring\PHP\Tools\Models\ScopeStubWriter;
use Tools\Refactoring\PHP\Tools\Models\SequenceNumberWriter;
use Tools\Refactoring\PHP\Tools\Models\TimeTextWriter;
use Tools\Refactoring\PHP\Tools\Models\UnreadLoadRemover;
use Tools\Refactoring\PHP\Tools\Moves\ClassMover;
use Tools\Refactoring\PHP\Tools\Moves\ContractExtractor;
use Tools\Refactoring\PHP\Tools\Moves\ContractTypeWriter;
use Tools\Refactoring\PHP\Tools\Moves\MoveFrontend;
use Tools\Refactoring\PHP\Tools\Moves\RenameExtension;
use Tools\Refactoring\PHP\Tools\Moves\ReplacePath;
use Tools\Refactoring\PHP\Tools\Moves\TextKeyMover;
use Tools\Refactoring\PHP\Tools\Names\DataKeyRenamer;
use Tools\Refactoring\PHP\Tools\Names\FrontendTextWriter;
use Tools\Refactoring\PHP\Tools\Names\MethodMerger;
use Tools\Refactoring\PHP\Tools\Names\NameRenamer;
use Tools\Refactoring\PHP\Tools\Names\NameWordPrinter;
use Tools\Refactoring\PHP\Tools\Names\RenameMember;
use Tools\Refactoring\PHP\Tools\Names\ScreenTextAccepter;
use Tools\Refactoring\PHP\Tools\Names\SharedPrefixRenamer;
use Tools\Refactoring\PHP\Tools\Names\TestNameRenamer;
use Tools\Refactoring\PHP\Tools\Names\TextKeyWriter;
use Tools\Refactoring\PHP\Tools\Tests\ClockJobCallWriter;
use Tools\Refactoring\PHP\Tools\Tests\DomainTestSuiteWriter;
use Tools\Refactoring\PHP\Tools\Tests\JournalRaisedAssertionWriter;
use Tools\Refactoring\PHP\Tools\Tests\RuleTestSectionWriter;
use Tools\Refactoring\PHP\Tools\Tests\SharedTestHelperWriter;
use Tools\Refactoring\PHP\Tools\Tests\TestValidatorMover;
use Tools\Refactoring\PHP\Tools\Tests\ToolFixtureRecorder;
use Tools\Refactoring\PHP\Tools\Tests\ToolTestSectionWriter;
use Tools\Refactoring\PHP\Tools\Updates\HeldServiceLister;

/**
 * Every refactor tool, by the name it is run with, grouped as its folder under tools/refactoring/PHP/Tools: code style,
 * names, moves, domains, models, data, tests, edits and dead code.
 */
final class RefactorToolRegistry
{
    /**
     * @var array<string, class-string<RefactorTool>>
     */
    public const array ALL = [
        'break-long-calls' => LongCallBreaker::class,
        'typed-constants' => ClassConstantTypeWriter::class,
        'override-attributes' => OverrideAttributeWriter::class,
        'public-methods' => PublicMethodWriter::class,
        'generator-returns' => GeneratorReturnWriter::class,
        'compare-enums' => EnumComparisonWriter::class,
        'validation-attribute-lists' => ValidationAttributeListWriter::class,
        'attribute-order' => AttributeOrderWriter::class,
        'standalone-attributes' => StandaloneAttributeWriter::class,
        'ternary-returns' => TernaryReturnWriter::class,
        'option-ternaries' => OptionTernaryWriter::class,
        'array-lines' => ArrayLineWriter::class,
        'break-long-conditions' => LongConditionBreaker::class,
        'inline-if-conditions' => IfConditionInliner::class,
        'name-if-conditions' => IfConditionNamer::class,
        'reorder-call-arguments' => CallArgumentReorderer::class,
        'collection-values' => CollectionValueRewriter::class,
        'find-attribute' => FindAttribute::class,
        'global-imports' => GlobalImportRemover::class,
        'option-imports' => OptionImportSwitcher::class,
        'option-comparisons' => OptionComparisonWriter::class,
        'option-defaults' => OptionDefaultWriter::class,
        'none-arguments' => NoneArgumentDropper::class,
        'inline-locals' => LocalInliner::class,
        'tested-fallbacks' => TestedFallbackRemover::class,
        'language-files' => LanguageFileFormatter::class,
        'statement-spacing' => StatementSpacer::class,
        'returned-calls' => ReturnedCallWriter::class,
        'section-dividers' => SectionDividerWriter::class,
        'remove-unused-parameters' => UnusedParameterRemover::class,
        'local-argument-renames' => LocalArgumentRenamer::class,
        'namespace-imports' => NamespaceImporter::class,
        'return-tags' => ReturnTagWriter::class,
        'parameter-tags' => ParameterTagWriter::class,
        'negated-conditions' => NegatedConditionWriter::class,
        'core-domains-required' => RequiredCoreDomainWriter::class,
        'doc-blocks' => MethodDocumentationWriter::class,
        'constant-doc-blocks' => ConstantDocumentationCleaner::class,
        'split-long-strings' => LongStringSplitter::class,
        'trailing-nulls' => TrailingNullRemover::class,
        'add-call-arguments' => CallArgumentAdder::class,
        'name-closures' => ClosureNamer::class,
        'name-ternaries' => TernaryNamer::class,
        'ternary-locals' => TernaryLocalWriter::class,
        'record-read-locals' => RecordReadHoister::class,
        'filled-options' => FilledOptionWriter::class,
        'object-parameters' => ObjectParameterWriter::class,
        'hoist-arguments' => ArgumentHoister::class,
        'name-words' => NameWordPrinter::class,
        'rename-data-keys' => DataKeyRenamer::class,
        'shared-prefix-names' => SharedPrefixRenamer::class,
        'shared-test-helpers' => SharedTestHelperWriter::class,
        'test-names-after-subjects' => TestNameRenamer::class,
        'rename' => NameRenamer::class,
        'accept-screen-texts' => ScreenTextAccepter::class,
        'rename-member' => RenameMember::class,
        'merge-method' => MethodMerger::class,
        'text-keys' => TextKeyWriter::class,
        'frontend-texts' => FrontendTextWriter::class,
        'move-classes' => ClassMover::class,
        'rename-extension' => RenameExtension::class,
        'replace-path' => ReplacePath::class,
        'move-text-keys' => TextKeyMover::class,
        'contract-types' => ContractTypeWriter::class,
        'extract-contracts' => ContractExtractor::class,
        'move-frontend' => MoveFrontend::class,
        'derived-properties' => DerivedPropertyMover::class,
        'constant-names' => ConstantRenamer::class,
        'component-sections' => ComponentSectioner::class,
        'extract-components' => ComponentExtractor::class,
        'flat-templates' => TemplateFlattener::class,
        'null-comparisons' => NullComparisonShortener::class,
        'split-component' => ComponentSplitter::class,
        'template-conditions' => TemplateConditionWriter::class,
        'unused-command-properties' => UnusedCommandPropertyRemover::class,
        'authenticated-actors' => AuthenticatedActorMover::class,
        'inline-store-calls' => StoreCallInliner::class,
        'store-interfaces' => StoreInterfaceWriter::class,
        'state-attributes' => StateAttributeWriter::class,
        'driver-classes' => DriverClassWriter::class,
        'hook-attributes' => HookAttributeWriter::class,
        'page-routes' => PageRouteMover::class,
        'handler-command-first' => HandlerCommandFirst::class,
        'command-returns' => CommandReturnWriter::class,
        'api-plain-values' => ApiPlainValueWriter::class,
        'api-resources' => ApiResourceWriter::class,
        'command-id-reads' => CommandIdReadWriter::class,
        'handler-children' => HandlerChildBinder::class,
        'tool-data' => ToolDataWriter::class,
        'fact-attributes' => FactAttributeWriter::class,
        'reload-signals' => ReloadSignalWriter::class,
        'page-readers' => PageReaderWriter::class,
        'endpoint-requests' => EndpointRequestWriter::class,
        'scoped-requests' => ScopedRequestWriter::class,
        'clock-job-calls' => ClockJobCallWriter::class,
        'journal-raised-assertions' => JournalRaisedAssertionWriter::class,
        'shared-services' => SharedServiceWriter::class,
        'option-cast-attributes' => OptionCastAttributeRemover::class,
        'stored-option-casts' => StoredOptionCastWriter::class,
        'tool-commands' => ToolCommandWriter::class,
        'state-sections' => StateSectionSorter::class,
        'record-data' => RecordDataWriter::class,
        'scope-stubs' => ScopeStubWriter::class,
        'buildable-values' => BuildableValueWriter::class,
        'omitted-values' => OmittedValueRemover::class,
        'lazy-page-values' => LazyPageValueWriter::class,
        'data-builder' => DataBuilderWriter::class,
        'environment-bags' => EnvironmentBagWriter::class,
        'delete-actions' => DeleteActionWriter::class,
        'merge-commands' => CommandMerger::class,
        'query-option-calls' => QueryOptionCallWriter::class,
        'option-values' => OptionValueWriter::class,
        'redundant-scopes' => RedundantScopeRemover::class,
        'repeated-conditions' => RepeatedConditionWriter::class,
        'relation-has-reads' => RelationHasWriter::class,
        'given-data' => GivenDataWriter::class,
        'private-steps' => PrivateStepInliner::class,
        'model-reads' => RelationReadMover::class,
        'relation-api' => RelationApi::class,
        'list-migrations' => MigrationLister::class,
        'jq-home' => JqHomeSetter::class,
        'list-held-services' => HeldServiceLister::class,
        'model-sections' => ModelSectionSorter::class,
        'model-attribute-defaults' => ModelAttributeDefaultWriter::class,
        'enum-arguments' => EnumArgumentWriter::class,
        'enum-column-values' => EnumColumnValueWriter::class,
        'model-set-calls' => ModelSetCallWriter::class,
        'link-assignments' => LinkAssignmentWriter::class,
        'sequence-numbers' => SequenceNumberWriter::class,
        'state-questions' => StateQuestionWriter::class,
        'method-body-calls' => MethodBodyCaller::class,
        'option-conditions' => OptionConditionWriter::class,
        'positive-questions' => PositiveQuestionWriter::class,
        'partial-calls' => PartialCallWriter::class,
        'cast-classes' => CastClassWriter::class,
        'one-value-methods' => OneValueMethodWriter::class,
        'instance-comparisons' => InstanceComparisonWriter::class,
        'api-or-fails' => ApiOrFailWriter::class,
        'constructor-orders' => ConstructorOrderWriter::class,
        'loose-values-after-data' => LooseValueMover::class,
        'resource-parameters' => ResourceParameterWriter::class,
        'relation-scopes' => RelationScopeWriter::class,
        'handed-reads' => HandedReadMover::class,
        'option-cast-names' => OptionCastNameWriter::class,
        'time-texts' => TimeTextWriter::class,
        'option-clears' => OptionClearWriter::class,
        'clear-all' => ClearAllWriter::class,
        'none-attributes' => NoneAttributeWriter::class,
        'change-events' => ChangeEventWriter::class,
        'resources-from-models' => ModelResourceWriter::class,
        'resource-shapes' => ResourceShapeWriter::class,
        'resource-stubs' => ResourceStubWriter::class,
        'inverse-relations' => InverseRelationWriter::class,
        'id-relations' => IdRelationWriter::class,
        'link-setters' => LinkSetterWriter::class,
        'unread-loads' => UnreadLoadRemover::class,
        'constructors-always-make' => ConstructorsAlwaysMake::class,
        'data-bases' => DataBaseSwitcher::class,
        'journal-bases' => JournalBaseSwitcher::class,
        'empty-builds' => EmptyBuildWriter::class,
        'value-from' => ValueFromWriter::class,
        'keyed-dtos' => KeyedDtoWriter::class,
        'command-data' => CommandDataWriter::class,
        'blank-strings' => BlankStringWriter::class,
        'null-options' => NullOptionWriter::class,
        'tests-into-validators' => TestValidatorMover::class,
        'rule-test-sections' => RuleTestSectionWriter::class,
        'tool-test-sections' => ToolTestSectionWriter::class,
        'record-tool-fixtures' => ToolFixtureRecorder::class,
        'domain-test-suites' => DomainTestSuiteWriter::class,
        'remove-methods' => MethodRemover::class,
        'remove-constructor-parameter' => ConstructorParameterDropper::class,
        'add-trait' => TraitAdder::class,
        'remove-attribute' => RemoveAttribute::class,
        'add-doc-tag' => AddDocumentTag::class,
        'remove-doc-tag' => RemoveDocumentTag::class,
        'comment-texts' => CommentTextWriter::class,
        'remove-interface' => RemoveInterface::class,
        'replace-enum-cases' => EnumCaseReplacer::class,
        'replace-calls' => CallReplacer::class,
        'journal-references' => JournalReferenceRemover::class,
        'run-inbox-arguments' => RunInboxArgumentWriter::class,
        'remove-dead-classes' => DeadClassRemover::class,
    ];

    /**
     * @param  string  $name
     * @return class-string<RefactorTool>
     *
     * @throws RefactorToolUnknown
     */
    public static function classOf(string $name): string
    {
        return self::ALL[$name] ?? throw RefactorToolUnknown::named($name, array_keys(self::ALL));
    }
}

<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Tools\Refactoring\PHP\Support\Exceptions\RefactorToolUnknown;
use Tools\Refactoring\PHP\Tools\AddDocumentTag;
use Tools\Refactoring\PHP\Tools\ArgumentHoister;
use Tools\Refactoring\PHP\Tools\CallArgumentAdder;
use Tools\Refactoring\PHP\Tools\CallArgumentReorderer;
use Tools\Refactoring\PHP\Tools\ClassMover;
use Tools\Refactoring\PHP\Tools\ClosureNamer;
use Tools\Refactoring\PHP\Tools\CollectionValueRewriter;
use Tools\Refactoring\PHP\Tools\CommandIdReadWriter;
use Tools\Refactoring\PHP\Tools\CommandMerger;
use Tools\Refactoring\PHP\Tools\ConstructorsAlwaysMake;
use Tools\Refactoring\PHP\Tools\DataBaseSwitcher;
use Tools\Refactoring\PHP\Tools\DataKeyRenamer;
use Tools\Refactoring\PHP\Tools\DeadClassRemover;
use Tools\Refactoring\PHP\Tools\DomainCommandRegistrar;
use Tools\Refactoring\PHP\Tools\DriverClassWriter;
use Tools\Refactoring\PHP\Tools\EnumCaseReplacer;
use Tools\Refactoring\PHP\Tools\FilledOptionWriter;
use Tools\Refactoring\PHP\Tools\FindAttribute;
use Tools\Refactoring\PHP\Tools\GuidelineCode;
use Tools\Refactoring\PHP\Tools\HandlerCommandFirst;
use Tools\Refactoring\PHP\Tools\HookAttributeWriter;
use Tools\Refactoring\PHP\Tools\IfConditionInliner;
use Tools\Refactoring\PHP\Tools\IfConditionNamer;
use Tools\Refactoring\PHP\Tools\InverseRelationWriter;
use Tools\Refactoring\PHP\Tools\LocalArgumentRenamer;
use Tools\Refactoring\PHP\Tools\LocalInliner;
use Tools\Refactoring\PHP\Tools\LongCallBreaker;
use Tools\Refactoring\PHP\Tools\LongConditionBreaker;
use Tools\Refactoring\PHP\Tools\LongStringSplitter;
use Tools\Refactoring\PHP\Tools\MethodRemover;
use Tools\Refactoring\PHP\Tools\ModelAttributeDefaultWriter;
use Tools\Refactoring\PHP\Tools\ModelResourceWriter;
use Tools\Refactoring\PHP\Tools\MoveFrontend;
use Tools\Refactoring\PHP\Tools\NameRenamer;
use Tools\Refactoring\PHP\Tools\NamespaceImporter;
use Tools\Refactoring\PHP\Tools\NameWordPrinter;
use Tools\Refactoring\PHP\Tools\ObjectParameterWriter;
use Tools\Refactoring\PHP\Tools\QueryOptionCallWriter;
use Tools\Refactoring\PHP\Tools\RedundantScopeRemover;
use Tools\Refactoring\PHP\Tools\RelationApi;
use Tools\Refactoring\PHP\Tools\RemoveAttribute;
use Tools\Refactoring\PHP\Tools\RemoveDocumentTag;
use Tools\Refactoring\PHP\Tools\RemoveInterface;
use Tools\Refactoring\PHP\Tools\RenameMember;
use Tools\Refactoring\PHP\Tools\ReplacePath;
use Tools\Refactoring\PHP\Tools\ReturnTagWriter;
use Tools\Refactoring\PHP\Tools\RuleTestSectionWriter;
use Tools\Refactoring\PHP\Tools\ScreenTextAccepter;
use Tools\Refactoring\PHP\Tools\SectionDividerWriter;
use Tools\Refactoring\PHP\Tools\SharedPrefixRenamer;
use Tools\Refactoring\PHP\Tools\StateAttributeWriter;
use Tools\Refactoring\PHP\Tools\StoreCallInliner;
use Tools\Refactoring\PHP\Tools\StoreInterfaceWriter;
use Tools\Refactoring\PHP\Tools\TernaryLocalWriter;
use Tools\Refactoring\PHP\Tools\TernaryNamer;
use Tools\Refactoring\PHP\Tools\TestedFallbackRemover;
use Tools\Refactoring\PHP\Tools\TestNameRenamer;
use Tools\Refactoring\PHP\Tools\TestValidatorMover;
use Tools\Refactoring\PHP\Tools\ToolFixtureRecorder;
use Tools\Refactoring\PHP\Tools\ToolTestSectionWriter;
use Tools\Refactoring\PHP\Tools\TrailingNullRemover;
use Tools\Refactoring\PHP\Tools\UnreadLoadRemover;
use Tools\Refactoring\PHP\Tools\UnusedCommandPropertyRemover;
use Tools\Refactoring\PHP\Tools\UnusedParameterRemover;
use Tools\Refactoring\PHP\Tools\YieldBlankLineWriter;

/**
 * Every refactor tool, by the name it is run with, as the architecture validators are listed in ArchitectureTester.
 */
final class RefactorToolRegistry
{
    /**
     * @var array<string, class-string<RefactorTool>>
     */
    public const array ALL = [
        'break-long-calls' => LongCallBreaker::class,
        'break-long-conditions' => LongConditionBreaker::class,
        'inline-if-conditions' => IfConditionInliner::class,
        'move-classes' => ClassMover::class,
        'name-if-conditions' => IfConditionNamer::class,
        'name-words' => NameWordPrinter::class,
        'rename-data-keys' => DataKeyRenamer::class,
        'reorder-call-arguments' => CallArgumentReorderer::class,
        'collection-values' => CollectionValueRewriter::class,
        'find-attribute' => FindAttribute::class,
        'inline-locals' => LocalInliner::class,
        'tested-fallbacks' => TestedFallbackRemover::class,
        'unused-command-properties' => UnusedCommandPropertyRemover::class,
        'inline-store-calls' => StoreCallInliner::class,
        'store-interfaces' => StoreInterfaceWriter::class,
        'yield-blank-lines' => YieldBlankLineWriter::class,
        'section-dividers' => SectionDividerWriter::class,
        'state-attributes' => StateAttributeWriter::class,
        'remove-unused-parameters' => UnusedParameterRemover::class,
        'local-argument-renames' => LocalArgumentRenamer::class,
        'domain-commands' => DomainCommandRegistrar::class,
        'driver-classes' => DriverClassWriter::class,
        'hook-attributes' => HookAttributeWriter::class,
        'namespace-imports' => NamespaceImporter::class,
        'handler-command-first' => HandlerCommandFirst::class,
        'query-option-calls' => QueryOptionCallWriter::class,
        'redundant-scopes' => RedundantScopeRemover::class,
        'relation-api' => RelationApi::class,
        'return-tags' => ReturnTagWriter::class,
        'shared-prefix-names' => SharedPrefixRenamer::class,
        'split-long-strings' => LongStringSplitter::class,
        'test-names-after-subjects' => TestNameRenamer::class,
        'trailing-nulls' => TrailingNullRemover::class,
        'tests-into-validators' => TestValidatorMover::class,
        'rule-test-sections' => RuleTestSectionWriter::class,
        'tool-test-sections' => ToolTestSectionWriter::class,
        'record-tool-fixtures' => ToolFixtureRecorder::class,
        'remove-methods' => MethodRemover::class,
        'remove-attribute' => RemoveAttribute::class,
        'add-doc-tag' => AddDocumentTag::class,
        'remove-doc-tag' => RemoveDocumentTag::class,
        'model-attribute-defaults' => ModelAttributeDefaultWriter::class,
        'resources-from-models' => ModelResourceWriter::class,
        'replace-path' => ReplacePath::class,
        'remove-interface' => RemoveInterface::class,
        'replace-enum-cases' => EnumCaseReplacer::class,
        'inverse-relations' => InverseRelationWriter::class,
        'add-call-arguments' => CallArgumentAdder::class,
        'rename' => NameRenamer::class,
        'accept-screen-texts' => ScreenTextAccepter::class,
        'move-frontend' => MoveFrontend::class,
        'guideline-code' => GuidelineCode::class,
        'name-closures' => ClosureNamer::class,
        'name-ternaries' => TernaryNamer::class,
        'ternary-locals' => TernaryLocalWriter::class,
        'filled-options' => FilledOptionWriter::class,
        'command-id-reads' => CommandIdReadWriter::class,
        'object-parameters' => ObjectParameterWriter::class,
        'unread-loads' => UnreadLoadRemover::class,
        'rename-member' => RenameMember::class,
        'hoist-arguments' => ArgumentHoister::class,
        'remove-dead-classes' => DeadClassRemover::class,
        'merge-commands' => CommandMerger::class,
        'data-bases' => DataBaseSwitcher::class,
        'constructors-always-make' => ConstructorsAlwaysMake::class,
    ];

    /**
     * @return class-string<RefactorTool>
     *
     * @throws RefactorToolUnknown
     */
    public static function classOf(string $name): string
    {
        return self::ALL[$name] ?? throw RefactorToolUnknown::named($name, array_keys(self::ALL));
    }
}

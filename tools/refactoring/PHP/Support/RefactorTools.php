<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Tools\Refactoring\PHP\Support\Exceptions\RefactorToolUnknown;
use Tools\Refactoring\PHP\Tools\AcceptScreenTexts;
use Tools\Refactoring\PHP\Tools\AddCallArguments;
use Tools\Refactoring\PHP\Tools\AddDocumentTag;
use Tools\Refactoring\PHP\Tools\BreakLongCalls;
use Tools\Refactoring\PHP\Tools\BreakLongConditions;
use Tools\Refactoring\PHP\Tools\CollectionValues;
use Tools\Refactoring\PHP\Tools\ConstructorsAlwaysMake;
use Tools\Refactoring\PHP\Tools\DataBases;
use Tools\Refactoring\PHP\Tools\DomainCommands;
use Tools\Refactoring\PHP\Tools\DriverClasses;
use Tools\Refactoring\PHP\Tools\FindAttribute;
use Tools\Refactoring\PHP\Tools\GuidelineCode;
use Tools\Refactoring\PHP\Tools\HandlerCommandFirst;
use Tools\Refactoring\PHP\Tools\HoistArguments;
use Tools\Refactoring\PHP\Tools\HookAttributes;
use Tools\Refactoring\PHP\Tools\InlineIfConditions;
use Tools\Refactoring\PHP\Tools\InlineLocals;
use Tools\Refactoring\PHP\Tools\InlineStoreCalls;
use Tools\Refactoring\PHP\Tools\InverseRelations;
use Tools\Refactoring\PHP\Tools\LocalArgumentRenames;
use Tools\Refactoring\PHP\Tools\MergeCommands;
use Tools\Refactoring\PHP\Tools\ModelAttributeDefaults;
use Tools\Refactoring\PHP\Tools\MoveClasses;
use Tools\Refactoring\PHP\Tools\MoveFrontend;
use Tools\Refactoring\PHP\Tools\NameClosures;
use Tools\Refactoring\PHP\Tools\NameIfConditions;
use Tools\Refactoring\PHP\Tools\NamespaceImports;
use Tools\Refactoring\PHP\Tools\NameTernaries;
use Tools\Refactoring\PHP\Tools\PrintNameWords;
use Tools\Refactoring\PHP\Tools\QueryOptionCalls;
use Tools\Refactoring\PHP\Tools\RecordToolFixtures;
use Tools\Refactoring\PHP\Tools\RedundantScopes;
use Tools\Refactoring\PHP\Tools\RelationApi;
use Tools\Refactoring\PHP\Tools\RemoveAttribute;
use Tools\Refactoring\PHP\Tools\RemoveDeadClasses;
use Tools\Refactoring\PHP\Tools\RemoveDocumentTag;
use Tools\Refactoring\PHP\Tools\RemoveInterface;
use Tools\Refactoring\PHP\Tools\RemoveMethods;
use Tools\Refactoring\PHP\Tools\RemoveUnusedParameters;
use Tools\Refactoring\PHP\Tools\RenameDataKeys;
use Tools\Refactoring\PHP\Tools\RenameMember;
use Tools\Refactoring\PHP\Tools\RenameNames;
use Tools\Refactoring\PHP\Tools\ReorderCallArguments;
use Tools\Refactoring\PHP\Tools\ReplaceEnumCases;
use Tools\Refactoring\PHP\Tools\ReplacePath;
use Tools\Refactoring\PHP\Tools\ResourcesFromModels;
use Tools\Refactoring\PHP\Tools\ReturnTags;
use Tools\Refactoring\PHP\Tools\RuleTestSections;
use Tools\Refactoring\PHP\Tools\SharedPrefixNames;
use Tools\Refactoring\PHP\Tools\SplitLongStrings;
use Tools\Refactoring\PHP\Tools\StoreInterfaces;
use Tools\Refactoring\PHP\Tools\TestedFallbacks;
use Tools\Refactoring\PHP\Tools\TestNamesAfterSubjects;
use Tools\Refactoring\PHP\Tools\TestsIntoValidators;
use Tools\Refactoring\PHP\Tools\ToolTestSections;
use Tools\Refactoring\PHP\Tools\TrailingNulls;
use Tools\Refactoring\PHP\Tools\UnreadLoads;
use Tools\Refactoring\PHP\Tools\UnusedCommandProperties;
use Tools\Refactoring\PHP\Tools\YieldBlankLines;

/**
 * Every refactor tool, by the name it is run with, as the architecture validators are listed in ArchitectureTester.
 */
final class RefactorTools
{
    /**
     * @var array<string, class-string<RefactorTool>>
     */
    public const array ALL = [
        'break-long-calls' => BreakLongCalls::class,
        'break-long-conditions' => BreakLongConditions::class,
        'inline-if-conditions' => InlineIfConditions::class,
        'move-classes' => MoveClasses::class,
        'name-if-conditions' => NameIfConditions::class,
        'name-words' => PrintNameWords::class,
        'rename-data-keys' => RenameDataKeys::class,
        'reorder-call-arguments' => ReorderCallArguments::class,
        'collection-values' => CollectionValues::class,
        'find-attribute' => FindAttribute::class,
        'inline-locals' => InlineLocals::class,
        'tested-fallbacks' => TestedFallbacks::class,
        'unused-command-properties' => UnusedCommandProperties::class,
        'inline-store-calls' => InlineStoreCalls::class,
        'store-interfaces' => StoreInterfaces::class,
        'yield-blank-lines' => YieldBlankLines::class,
        'remove-unused-parameters' => RemoveUnusedParameters::class,
        'local-argument-renames' => LocalArgumentRenames::class,
        'domain-commands' => DomainCommands::class,
        'driver-classes' => DriverClasses::class,
        'hook-attributes' => HookAttributes::class,
        'namespace-imports' => NamespaceImports::class,
        'handler-command-first' => HandlerCommandFirst::class,
        'query-option-calls' => QueryOptionCalls::class,
        'redundant-scopes' => RedundantScopes::class,
        'relation-api' => RelationApi::class,
        'return-tags' => ReturnTags::class,
        'shared-prefix-names' => SharedPrefixNames::class,
        'split-long-strings' => SplitLongStrings::class,
        'test-names-after-subjects' => TestNamesAfterSubjects::class,
        'trailing-nulls' => TrailingNulls::class,
        'tests-into-validators' => TestsIntoValidators::class,
        'rule-test-sections' => RuleTestSections::class,
        'tool-test-sections' => ToolTestSections::class,
        'record-tool-fixtures' => RecordToolFixtures::class,
        'remove-methods' => RemoveMethods::class,
        'remove-attribute' => RemoveAttribute::class,
        'add-document-tag' => AddDocumentTag::class,
        'remove-document-tag' => RemoveDocumentTag::class,
        'model-attribute-defaults' => ModelAttributeDefaults::class,
        'resources-from-models' => ResourcesFromModels::class,
        'replace-path' => ReplacePath::class,
        'remove-interface' => RemoveInterface::class,
        'replace-enum-cases' => ReplaceEnumCases::class,
        'inverse-relations' => InverseRelations::class,
        'add-call-arguments' => AddCallArguments::class,
        'rename' => RenameNames::class,
        'accept-screen-texts' => AcceptScreenTexts::class,
        'move-frontend' => MoveFrontend::class,
        'guideline-code' => GuidelineCode::class,
        'name-closures' => NameClosures::class,
        'name-ternaries' => NameTernaries::class,
        'unread-loads' => UnreadLoads::class,
        'rename-member' => RenameMember::class,
        'hoist-arguments' => HoistArguments::class,
        'remove-dead-classes' => RemoveDeadClasses::class,
        'merge-commands' => MergeCommands::class,
        'data-bases' => DataBases::class,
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

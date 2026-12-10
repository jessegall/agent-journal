<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Tools\Refactoring\PHP\Support\Exceptions\RefactorToolUnknown;
use Tools\Refactoring\PHP\Tools\AcceptScreenTexts;
use Tools\Refactoring\PHP\Tools\AddCallArguments;
use Tools\Refactoring\PHP\Tools\BreakLongCalls;
use Tools\Refactoring\PHP\Tools\BreakLongConditions;
use Tools\Refactoring\PHP\Tools\CommandParameters;
use Tools\Refactoring\PHP\Tools\ConstructorsAlwaysMake;
use Tools\Refactoring\PHP\Tools\CoreClassesIntoTheirDomains;
use Tools\Refactoring\PHP\Tools\DataBases;
use Tools\Refactoring\PHP\Tools\DirectFileSites;
use Tools\Refactoring\PHP\Tools\DispatchToYield;
use Tools\Refactoring\PHP\Tools\ExtractChangeCommands;
use Tools\Refactoring\PHP\Tools\GuidelineCode;
use Tools\Refactoring\PHP\Tools\HandlerStaticMethods;
use Tools\Refactoring\PHP\Tools\HoistArguments;
use Tools\Refactoring\PHP\Tools\IdOnlyReads;
use Tools\Refactoring\PHP\Tools\InlineIfConditions;
use Tools\Refactoring\PHP\Tools\InteractsWithBus;
use Tools\Refactoring\PHP\Tools\InverseRelations;
use Tools\Refactoring\PHP\Tools\MergeCommands;
use Tools\Refactoring\PHP\Tools\ModelAnswersToAccessors;
use Tools\Refactoring\PHP\Tools\MoveClasses;
use Tools\Refactoring\PHP\Tools\MoveFrontend;
use Tools\Refactoring\PHP\Tools\NameClosures;
use Tools\Refactoring\PHP\Tools\NameIfConditions;
use Tools\Refactoring\PHP\Tools\NameTernaries;
use Tools\Refactoring\PHP\Tools\PlaceClasses;
use Tools\Refactoring\PHP\Tools\PrintNameWords;
use Tools\Refactoring\PHP\Tools\RecordToolFixtures;
use Tools\Refactoring\PHP\Tools\RelationTraits;
use Tools\Refactoring\PHP\Tools\RemoveDeadClasses;
use Tools\Refactoring\PHP\Tools\RemoveAttribute;
use Tools\Refactoring\PHP\Tools\RemoveInterface;
use Tools\Refactoring\PHP\Tools\RemoveMethods;
use Tools\Refactoring\PHP\Tools\ReplaceEnumCases;
use Tools\Refactoring\PHP\Tools\RenameDataKeys;
use Tools\Refactoring\PHP\Tools\RenameMember;
use Tools\Refactoring\PHP\Tools\RenameNames;
use Tools\Refactoring\PHP\Tools\ReorderCallArguments;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;
use Tools\Refactoring\PHP\Tools\ResolverMethods;
use Tools\Refactoring\PHP\Tools\RuleTestSections;
use Tools\Refactoring\PHP\Tools\ScopedToNarrowings;
use Tools\Refactoring\PHP\Tools\SharedPrefixNames;
use Tools\Refactoring\PHP\Tools\SplitLongStrings;
use Tools\Refactoring\PHP\Tools\TestNamesAfterSubjects;
use Tools\Refactoring\PHP\Tools\TestsIntoValidators;
use Tools\Refactoring\PHP\Tools\ToolTestSections;
use Tools\Refactoring\PHP\Tools\TrailingNulls;
use Tools\Refactoring\PHP\Tools\UnreadLoads;
use Tools\Refactoring\PHP\Tools\VariadicIds;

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
        'core-classes-into-their-domains' => CoreClassesIntoTheirDomains::class,
        'dispatch-to-yield' => DispatchToYield::class,
        'handler-static-methods' => HandlerStaticMethods::class,
        'id-only-reads' => IdOnlyReads::class,
        'inline-if-conditions' => InlineIfConditions::class,
        'move-classes' => MoveClasses::class,
        'name-if-conditions' => NameIfConditions::class,
        'name-words' => PrintNameWords::class,
        'place-classes' => PlaceClasses::class,
        'rename-data-keys' => RenameDataKeys::class,
        'reorder-call-arguments' => ReorderCallArguments::class,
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
        'remove-interface' => RemoveInterface::class,
        'replace-enum-cases' => ReplaceEnumCases::class,
        'inverse-relations' => InverseRelations::class,
        'scoped-to-narrowings' => ScopedToNarrowings::class,
        'add-call-arguments' => AddCallArguments::class,
        'relation-traits' => RelationTraits::class,
        'rename' => RenameNames::class,
        'accept-screen-texts' => AcceptScreenTexts::class,
        'move-frontend' => MoveFrontend::class,
        'direct-file-sites' => DirectFileSites::class,
        'guideline-code' => GuidelineCode::class,
        'name-closures' => NameClosures::class,
        'name-ternaries' => NameTernaries::class,
        'unread-loads' => UnreadLoads::class,
        'rename-member' => RenameMember::class,
        'hoist-arguments' => HoistArguments::class,
        'remove-dead-classes' => RemoveDeadClasses::class,
        'merge-commands' => MergeCommands::class,
        'interacts-with-bus' => InteractsWithBus::class,
        'extract-change-commands' => ExtractChangeCommands::class,
        'data-bases' => DataBases::class,
        'constructors-always-make' => ConstructorsAlwaysMake::class,
        'command-parameters' => CommandParameters::class,
        'resolver-methods' => ResolverMethods::class,
        'resolver-constructors' => ResolverConstructors::class,
        'model-answers-to-accessors' => ModelAnswersToAccessors::class,
        'variadic-ids' => VariadicIds::class,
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

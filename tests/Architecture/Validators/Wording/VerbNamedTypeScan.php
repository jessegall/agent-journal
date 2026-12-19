<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes, interfaces and enums a file declares whose name opens with an action word about what the implementer does
 * (RunsPipelines, ProvidesPages), by full name. A type is named with a noun for what it is or the role it plays
 *; a trait or an attribute class may say what the class using it does, so neither is read.
 *
 * @extends CodeValidator<string>
 */
final readonly class VerbNamedTypeScan extends CodeValidator
{
    /**
     * Verbs ending in s that a type name has opened with; a plural noun or an area name such as Reads is never one.
     */
    public const array VERBS = [
        'Accepts',
        'Admits',
        'Allows',
        'Answers',
        'Applies',
        'Asks',
        'Authorizes',
        'Binds',
        'Boots',
        'Builds',
        'Can',
        'Carries',
        'Changes',
        'Checks',
        'Collects',
        'Converts',
        'Counts',
        'Creates',
        'Declares',
        'Defines',
        'Delivers',
        'Describes',
        'Dispatches',
        'Emits',
        'Enforces',
        'Exports',
        'Exposes',
        'Finds',
        'Follows',
        'Forwards',
        'Gives',
        'Grants',
        'Guards',
        'Handles',
        'Has',
        'Holds',
        'Inspects',
        'Is',
        'Keeps',
        'Lets',
        'Limits',
        'Lists',
        'Loads',
        'Locks',
        'Logs',
        'Makes',
        'Maps',
        'Marks',
        'Needs',
        'Notifies',
        'Offers',
        'Opens',
        'Owns',
        'Parses',
        'Passes',
        'Prepares',
        'Produces',
        'Provides',
        'Publishes',
        'Receives',
        'Registers',
        'Remembers',
        'Renders',
        'Requires',
        'Resolves',
        'Returns',
        'Runs',
        'Sends',
        'Serves',
        'Shows',
        'Signs',
        'Starts',
        'Stops',
        'Stores',
        'Supplies',
        'Supports',
        'Takes',
        'Tells',
        'Tracks',
        'Updates',
        'Uses',
        'Validates',
        'Verifies',
        'Wakes',
        'Watches',
        'Wraps',
        'Writes',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'verb-named-types-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findInstance = NodeIndex::findInstanceOf($file->statements, ClassLike::class);

        $named = array_filter(
            $findInstance,
            fn (ClassLike $type): bool => self::isJudged($type) && self::isVerbPhrase((string) $type->name),
        );

        return array_values(array_map(
            fn (ClassLike $type): string => $type->namespacedName?->toString() ?? (string) $type->name,
            $named,
        ));
    }

    /**
     * Whether the name is an action word phrase: its first word is an action word and more words follow it.
     */
    public static function isVerbPhrase(string $name): bool
    {
        return self::regexMatch('/^([A-Z][a-z]+)[A-Z]/', $name, $first) === 1 && in_array($first[1], self::VERBS, true);
    }

    /**
     * Whether the type is a class, interface or enum the rule judges: a trait and an attribute class are not.
     */
    private static function isJudged(ClassLike $type): bool
    {
        return ($type instanceof Class_ && ! self::isAttribute($type))
            || $type instanceof Interface_
            || $type instanceof Enum_;
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isAttribute(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Attribute') {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A class, interface or enum is named with a noun for what it is or the role it plays, never with an action word
     * phrase about what its implementer does; a trait or an attribute may say what the class using it does.
     */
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
                    new FixtureCase('a type opening with a verb is named and a noun a trait and an attribute pass', ['tests/Fixtures/TypeNames'], [
                        'Tests\Fixtures\TypeNames\RunsLap',
                    ]),
                ];
            }

            public function test_a_type_opening_with_a_verb_is_named_and_a_noun_a_trait_and_an_attribute_pass(): void
            {
                $this->assertSame(
                    ['Tests\\Fixtures\\TypeNames\\RunsLap'],
                    $this->verbNamedIn([base_path('tests/Fixtures/TypeNames')]),
                );
            }

            public function test_no_type_of_the_core_or_the_domains_opens_with_a_verb(): void
            {
                $this->assertNoResults($this->verbNamedIn([app_path(), ...DomainFileReader::domainCode()]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function verbNamedIn(array $folders): array
            {
                $found = CodeValidatorRegistry::findings(VerbNamedTypeScan::class, DomainFileReader::in($folders));

                sort($found);

                return $found;
            }
        };
    }
}

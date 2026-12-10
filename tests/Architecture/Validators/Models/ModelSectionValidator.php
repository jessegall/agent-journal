<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClasses;
use Tests\Architecture\Support\ModelSections;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * An Eloquent model's methods sit in marked sections in a fixed order, each holding one kind of method. Per file it
 * gives the faults of each model's sections, the row builders only one constructor calls, and how often each
 * Class::method( is written; across files it names a builder only when nothing outside the model calls it.
 *
 * @extends ArchitectureValidator<list<mixed>>
 */
final readonly class ModelSectionValidator extends ArchitectureValidator
{
    private const string STATIC_CALL = '/\b([A-Z]\w*)::([a-z]\w*)\(/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-sections:1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        if (self::regexMatchAll(self::STATIC_CALL, $file->code, $calls, PREG_SET_ORDER) > 0) {
            $facts[] = ['calls', $this->countsOf($calls)];
        }

        foreach (ModelClasses::in($file) as $model) {
            foreach (ModelSections::faultsOf($file->code, $model) as $fault) {
                [$line, $text] = explode("\t", $fault, 2);
                $facts[] = ['fault', (int) $line, $text];
            }

            $name = $model->name?->toString() ?? '';

            foreach (ModelSections::builderCandidates($file->code, $model) as [$line, $builder, $constructor]) {
                $facts[] = ['builder', $line, $name, $builder, $constructor];
            }
        }

        return $facts;
    }

    public function message(): string
    {
        return 'Sort the model methods into their sections: run composer lint.';
    }

    /**
     * The faults of the models' sections as "file:line<TAB>fault", from each file's facts.
     *
     * @param  array<string, list<list<mixed>>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $counts = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'calls') {
                    foreach ($fact[1] as $call => $count) {
                        $counts[$call] = ($counts[$call] ?? 0) + $count;
                    }
                }
            }
        }

        $faults = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                $fault = match ($fact[0]) {
                    'fault' => $fact[2],
                    'builder' => self::builderFault($fact, $counts),
                    default => null,
                };

                if ($fault !== null) {
                    $faults[] = "{$file}:{$fact[1]}\t{$fault}";
                }
            }
        }

        return $faults;
    }

    /**
     * The fault of a builder only one constructor of its model calls, or none when something outside calls it.
     *
     * @param  list<mixed>  $builder
     * @param  array<string, int>  $counts
     */
    private static function builderFault(array $builder, array $counts): string|null
    {
        [, , $model, $name, $constructor] = $builder;

        if (($counts["{$model}::{$name}"] ?? 0) > 0) {
            return null;
        }

        return "builder {$name} serves only the constructor {$constructor}: inline it";
    }

    /**
     * How often each Class::method( is written, by "Class::method".
     *
     * @param  list<list<string>>  $calls
     * @return array<string, int>
     */
    private function countsOf(array $calls): array
    {
        $counts = [];

        foreach ($calls as [, $class, $method]) {
            $key = "{$class}::{$method}";
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    // ----------[ Tests ]----------

    /**
     * An Eloquent model's methods sit in marked sections in a fixed order, each holding one type of method, with
     * constructors named create and Queries statics named by what they answer. The sections and names are in
     * tools/refactoring/naming/model-sections.md; ModelSectionValidator lists every fault and composer lint sorts the methods.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('an accessor outside accessors and a plain method inside it are flagged', ['tests/Deprecated/Fixtures/ModelSections/AccessorOutsideAccessorSection.php'], [['calls', ['Attribute::get' => 1]], ['fault', 20, 'accessor progress sits in Getters, not in Accessors'], ['fault', 27, 'method isDone is no accessor, so it does not belong in Accessors']]), new FixtureCase('misplaced predicates transformers and calculations are flagged', ['tests/Deprecated/Fixtures/ModelSections/RepliesInTheWrongSection.php'], [['fault', 17, 'method label answers no yes or no, so it does not belong in Predicates'], ['fault', 24, 'method isOpen gives no value, so it does not belong in Getters']]), new FixtureCase('an assert outside asserts and a plain method inside it are flagged', ['tests/Deprecated/Fixtures/ModelSections/AssertOutsideAssertSection.php'], [['fault', 17, 'method isOpen is no assert method, so it does not belong in Asserts'], ['fault', 24, 'assert method assertOpen sits in Internals, not in Asserts']]), new FixtureCase('a constructor named otherwise beside create and a builder one constructor uses are flagged', ['tests/Deprecated/Fixtures/ModelSections/ConstructorsNamedOtherwise.php'], [['fault', 22, 'constructor open is one of 2, so it is named createFor and what it is made from'], ['builder', 32, 'ConstructorsNamedOtherwise', 'draft', 'open']]), new FixtureCase('a batch constructor that gives no ids is flagged', ['tests/Deprecated/Fixtures/ModelSections/BatchNamedCreate.php'], [['fault', 22, 'batch constructor create returns the ids of the rows it wrote, as an array']]), new FixtureCase('an assert judging a read and an assert after the work are flagged', ['tests/Deprecated/Fixtures/ModelSections/AssertThatJudgesRead.php'], [['fault', 62, 'query ofId starts with find, resolve, count, is, has or can, by what it hands back'], ['fault', 34, 'method reopen calls an assert after its work: call each assert first'], ['fault', 53, 'assert assertFound takes the nullable $record: an assert guards a precondition, so read the row with firstOr or findOr instead'], ['fault', 64, 'method ofId reads $record and then judges it for absence: read it with firstOr or findOr and the exception\'s throwing()']]), new FixtureCase('a query named against what it hands back or making a record is flagged', ['tests/Deprecated/Fixtures/ModelSections/QueriesNamedOtherwise.php'], [['fault', 16, 'query newest starts with find, resolve, count, is, has or can, by what it hands back'], ['fault', 21, 'query resolveOldest hands back the QueriesNamedOtherwise: name it find'], ['fault', 26, 'query findLabel hands back no QueriesNamedOtherwise: name it resolve'], ['fault', 31, 'query countOpen counts nothing: it returns an int'], ['fault', 36, 'query findOrMake makes or writes a row: it is a constructor named create, in Constructors']]), new FixtureCase('a constructor that ends a query itself is flagged', ['tests/Deprecated/Fixtures/ModelSections/ConstructorResolvesItself.php'], [['fault', 17, 'method create ends a query with max(): read it through a find or resolve method of Queries']]), new FixtureCase('an accessor in accessors is clean', ['tests/Deprecated/Fixtures/ModelSections/AccessorInAccessorSection.php'], [['calls', ['Attribute::get' => 1]]])];
            }

            private const string CLOSE_CALLS_ASSERT = 'method close calls an assert';

            private const string HOW_TO_FIX = 'Sort them with composer lint: ';

            private const string MISPLACED_ACCESSOR = 'accessor progress sits in Getters, not in Accessors';

            private const string VALUE_IN_PREDICATES = 'method label answers no yes or no, so it does not belong in Predicates';

            private const string QUESTION_IN_GETTERS = 'method isOpen gives no value, so it does not belong in Getters';

            private const string PLAIN_METHOD_IN_ACCESSORS = 'method isDone is no accessor, so it does not belong in Accessors';

            private const string MISPLACED_ASSERT = 'assert method assertOpen sits in Internals, not in Asserts';

            private const string PLAIN_METHOD_IN_ASSERTS = 'method isOpen is no assert method, so it does not belong in Asserts';

            private const string CONSTRUCTOR_NAMED_OTHERWISE = 'constructor open is one of 2, so it is named createFor';

            private const string BATCH_WITHOUT_IDS = 'batch constructor create returns the ids of the rows it wrote, as an array';

            private const string BUILDER_OF_ONE_CONSTRUCTOR = 'builder draft serves only the constructor open: inline it';

            private const string NULLABLE_ASSERT = 'assert assertFound takes the nullable $record: an assert guards a precondition';

            private const string JUDGED_READ = 'method ofId reads $record and then judges it for absence';

            private const string LATE_ASSERT = 'method reopen calls an assert after its work: call each assert first';

            private const string QUERY_NAMED_OTHERWISE = 'query newest starts with find, resolve, count, is, has or can';

            private const string RESOLVE_OF_THE_MODEL = 'query resolveOldest hands back the QueriesNamedOtherwise: name it find';

            private const string FIND_OF_A_VALUE = 'query findLabel hands back no QueriesNamedOtherwise: name it resolve';

            private const string COUNT_OF_NO_INT = 'query countOpen counts nothing: it returns an int';

            private const string QUERY_MAKING_A_RECORD = 'query findOrMake makes or writes a row: it is a constructor named create';

            private const string WELL_NAMED_QUERY = 'query findFirst';

            private const string CONSTRUCTOR_READING_ITSELF = 'method create ends a query with max(): read it through a find or resolve method of Queries';

            public function test_every_model_method_sits_in_a_known_section_in_order(): void
            {
                $faults = $this->projectFaults();

                $this->assertNoResults($faults, self::HOW_TO_FIX.$faults);
            }

            private function validateOutput(string $path): string
            {
                $facts = self::validatorFindings(ModelSectionValidator::class, [$path]);

                return implode("\n", ModelSectionValidator::faultsOf($facts));
            }

            /**
             * The faults of the models of app and the domains, read with every call of app, the domains and the tests, which
             * separate a builder only its model calls from one used outside.
             */
            private function projectFaults(): string
            {
                $facts = self::validatorFindings(ModelSectionValidator::class, ['app', 'domain', 'tests']);
                $faults = ModelSectionValidator::faultsOf($facts);
                $kept = array_filter($faults, fn (string $fault) => ! str_starts_with($fault, 'tests/Deprecated/Fixtures/'));

                return implode("\n", $kept);
            }
        };
    }
}

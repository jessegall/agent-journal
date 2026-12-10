<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\ModelSectionValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An Eloquent model's methods sit in marked sections in a fixed order, each holding one type of method, with
 * constructors named create and Queries statics named by what they answer. The sections and names are in
 * tools/refactoring/naming/model-sections.md; ModelSectionValidator lists every fault and composer lint sorts the methods.
 */
#[TimeLimit(seconds: 15, reason: 'A cold scan cache parses every model file.')]
final class ModelSectionsTest extends TestCase
{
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
     * tell a builder only its model calls from one used outside.
     */
    private function projectFaults(): string
    {
        $facts = self::validatorFindings(ModelSectionValidator::class, ['app', 'domain', 'tests']);
        $faults = ModelSectionValidator::faultsOf($facts);
        $kept = array_filter($faults, fn (string $fault) => ! str_starts_with($fault, 'tests/Fixtures/'));

        return implode("\n", $kept);
    }
}

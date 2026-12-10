<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\UserWordValidator;
use Tests\Architecture\Validators\WordLineValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Code and its texts call the person using the journal the user, never a human or a person.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the code it judges.')]
final class UserWordTest extends TestCase
{
    public function test_a_line_saying_person_is_found_and_one_saying_user_and_personal_passes(): void
    {
        $findings = ArchitectureTester::findingsByFile(
            new WordLineValidator(WordLineValidator::USER_WORDS),
            [base_path('tests/Fixtures/UserWords')],
        );

        $this->assertSame(
            [
                base_path('tests/Fixtures/UserWords/SaysPerson.php').':10',
                base_path('tests/Fixtures/UserWords/SaysPerson.php').':8',
            ],
            WordLineValidator::locationsOf($findings),
        );
    }

    // The word kept coming back in tests, tools, documents and designs, which the scan of the
    // code alone never read. Every file the project writes is read now.
    public function test_nothing_in_the_project_calls_the_user_a_human_or_a_person(): void
    {
        $found = ArchitectureTester::findingsOf(UserWordValidator::class);

        $this->assertNoResults($found, ArchitectureTester::messageOf(UserWordValidator::class));
    }
}

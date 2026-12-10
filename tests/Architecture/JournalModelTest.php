<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\JournalModelValidator;
use Tests\Fixtures\JournalModels\Models\LooseRecord;

/**
 * Every model is a journal model: it extends JournalModel, or, when it must extend another Laravel base, uses
 * HasUlidKey, so its key is always a ULID string.
 */
final class JournalModelTest extends TestCase
{
    private const string HOW_TO_FIX = 'Extend App\Models\Support\JournalModel, or use HasUlidKey on a model that must extend another Laravel base:';

    public function test_every_model_of_app_and_the_domains_is_a_journal_model(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(JournalModelValidator::class), self::HOW_TO_FIX);
    }

    public function test_a_model_on_eloquents_base_is_named(): void
    {
        $found = self::validatorFindings(JournalModelValidator::class, ['tests/Fixtures/JournalModels']);

        $this->assertSame([LooseRecord::class], array_merge([], ...array_values($found)));
    }
}

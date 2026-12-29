<?php

declare(strict_types=1);

namespace Tests\Install;

use Tests\Support\AffectedTests\ScreenTypeErrors;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenTypeErrors::class)]
final class ScreenTypeErrorsTest extends EngineTestCase
{
    public function test_an_error_in_the_journals_own_files_is_counted_apart_from_those_of_the_package(): void
    {
        $output = "resources/js/app.ts(1,1): error TS2353: old generated type\n"
            ."  and why\n"
            ."tests/Fixtures/Packages/test-extension/resources/js/components/notes/NewestNote.vue(2,3): error TS1: mine\n"
            ."  and why of mine\n";

        $errors = ScreenTypeErrors::in($output, base_path(), base_path('tests/Fixtures/Packages/test-extension'));

        $this->assertSame(1, $errors->elsewhere);
        $this->assertStringContainsString('error TS1', $errors->ofPackage);
        $this->assertStringContainsString('and why of mine', $errors->ofPackage);
        $this->assertStringNotContainsString('TS2353', $errors->ofPackage);
    }
}

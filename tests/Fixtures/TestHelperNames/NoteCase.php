<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestHelperNames;

use Illuminate\Foundation\Testing\TestCase;

abstract class BaseNoteCase extends TestCase {}

final class NoteCase extends BaseNoteCase
{
    private function post(): void {}

    protected function AssertSame(): void {}

    protected function setUp(): void {}

    private function postNote(): void {}
}

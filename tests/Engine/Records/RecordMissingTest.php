<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Models\Process;
use Domain\Books\Models\BookPage;
use Domain\Instructions\Models\UserInstruction;
use Domain\Toolkits\Models\ToolkitEntry;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMissing::class)]
final class RecordMissingTest extends EngineTestCase
{
    /**
     * @param  class-string  $class
     * @param  string  $name
     */
    #[TestWith([UserInstruction::class, 'instruction'])]
    #[TestWith([ToolkitEntry::class, 'toolkit'])]
    #[TestWith([BookPage::class, 'book page'])]
    #[TestWith([Process::class, 'process'])]
    public function test_a_missing_record_is_named_as_its_domain_names_it(string $class, string $name): void
    {
        $this->assertStringContainsString("This {$name} does not exist", RecordMissing::of($class)->getMessage());
    }
}

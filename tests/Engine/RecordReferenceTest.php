<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(RecordReference::class)]
final class RecordReferenceTest extends EngineTestCase
{
    public function test_a_reference_is_written_as_type_and_id(): void
    {
        $reference = RecordReference::fromText('task:01JABCDEFGHJKMNPQRSTVWXYZ0');

        $this->assertSame(['task', '01JABCDEFGHJKMNPQRSTVWXYZ0'], [$reference->type, $reference->id]);
        $this->assertSame('task:01JABCDEFGHJKMNPQRSTVWXYZ0', $reference->toText());
    }

    public function test_a_text_without_a_type_and_an_id_is_refused(): void
    {
        $this->assertThrows(fn () => RecordReference::fromText('task'), RecordReferenceMalformed::class);
        $this->assertThrows(fn () => RecordReference::fromText(':01J'), RecordReferenceMalformed::class);
    }
}

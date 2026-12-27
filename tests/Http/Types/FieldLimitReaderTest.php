<?php

declare(strict_types=1);

namespace Tests\Http\Types;

use App\Engine\Records\RecordReference;
use App\Http\Types\FieldLimitReader;
use Spatie\TypeScriptTransformer\Data\WritingContext;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptString;
use Tests\Fixtures\FieldLimits\LimitedNoteData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A form stops typing where the server refuses: both read the limit on the field of the Data.
 */
#[TestSubject(FieldLimitReader::class)]
final class FieldLimitReaderTest extends EngineTestCase
{
    public function test_a_data_has_the_limits_of_its_fields_as_a_constant(): void
    {
        $constants = $this->constantsOf(LimitedNoteData::class);

        $this->assertCount(1, $constants);
        $this->assertSame('limitedNoteLimits', $constants[0]->getName());

        $written = $constants[0]->write(new WritingContext([]));
        $limits = json_decode(substr($written, (int) strpos($written, '{')), true);

        $this->assertSame(['title' => LimitedNoteData::TITLE_LIMIT, 'summary' => 12], $limits);
    }

    public function test_a_class_without_limits_has_no_constant(): void
    {
        $this->assertSame([], $this->constantsOf(RecordReference::class));
    }

    /**
     * The constants beside the type of the class.
     *
     * @param  class-string  $class
     * @return list<Transformed>
     */
    private function constantsOf(string $class): array
    {
        $type = new Transformed(new TypeScriptString(), new ClassStringReference($class), []);

        return $this->app->make(FieldLimitReader::class)->constantsOf([$type]);
    }
}

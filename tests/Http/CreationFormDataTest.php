<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Exceptions\CreationFormRefused;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreationFormData::class)]
final class CreationFormDataTest extends EngineTestCase
{
    public function test_a_field_named_as_the_browsers_form_keeps_for_itself_is_refused(): void
    {
        $this->expectExceptionObject(CreationFormRefused::reservedName('data'));

        CreationFormData::of(
            new DialogReferenceData('boxes.create'),
            'New box',
            [CreationFieldData::password('data', 'Its data')],
            'Create',
            '/boxes',
        );
    }
}

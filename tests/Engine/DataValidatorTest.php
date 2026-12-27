<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Data\Validation\DataValidator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DataValidator::class)]
final class DataValidatorTest extends TestDomainTestCase
{
    public function test_one_object_is_checked_once_and_its_clone_again(): void
    {
        $validations = 0;
        $validator = $this->app->make(DataValidator::class);
        $data = LabelBoxData::from(['label' => 'Summer']);

        Validator::resolver(function (
            $translator,
            array $values,
            array $rules,
            array $messages,
            array $attributes,
        ) use (&$validations) {
            $validations++;

            return new \Illuminate\Validation\Validator($translator, $values, $rules, $messages, $attributes);
        });

        $validator->validate($data);
        $validator->validate($data);

        $this->assertSame(1, $validations);

        $validator->validate(clone $data);

        $this->assertSame(2, $validations);
    }

    public function test_a_refused_object_is_refused_again(): void
    {
        $validator = $this->app->make(DataValidator::class);
        $data = LabelBoxData::from(['label' => '']);

        $this->assertThrows(static fn () => $validator->validate($data), ValidationException::class);
        $this->assertThrows(static fn () => $validator->validate($data), ValidationException::class);
    }
}

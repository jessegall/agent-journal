<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Pipes\OmittedValueDataPipe;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Spatie\LaravelData\Optional;
use Tests\Engine\Fixtures\CrateData;

#[EngineTest(OmittedValueDataPipe::class)]
final class OmittedValueDataPipeTest extends EngineTestCase
{
    public function test_a_left_out_option_list_and_switch_are_filled_in(): void
    {
        $crate = CrateData::from(['label' => 'Kitchen']);

        $this->assertTrue($crate->owner->isEmpty());
        $this->assertSame([], $crate->items);
        $this->assertCount(0, $crate->signs);
        $this->assertFalse($crate->isFull);
    }

    public function test_a_written_default_and_a_value_that_may_be_left_out_stay(): void
    {
        $crate = CrateData::from(['label' => 'Kitchen']);

        $this->assertTrue($crate->isSturdy);
        $this->assertInstanceOf(Optional::class, $crate->isLocked);
    }

    public function test_a_given_value_stays(): void
    {
        $crate = CrateData::from([
            'label' => 'Kitchen',
            'owner' => 'Robin',
            'items' => ['Plates'],
            'isFull' => true,
        ]);

        $this->assertSame('Robin', $crate->owner->get());
        $this->assertSame(['Plates'], $crate->items);
        $this->assertTrue($crate->isFull);
    }

    public function test_any_other_left_out_value_is_refused(): void
    {
        $this->assertThrows(static fn () => CrateData::from(['items' => ['Plates']]), CannotCreateData::class);
    }

    public function test_a_request_that_leaves_out_a_list_or_a_switch_is_refused(): void
    {
        $request = Request::create('/crates', 'POST', ['label' => 'Kitchen']);

        try {
            CrateData::from($request);

            $this->fail();
        } catch (ValidationException $exception) {
            $this->assertSame(['items', 'signs', 'isFull'], array_keys($exception->errors()));
        }
    }

    public function test_a_tool_that_leaves_out_a_list_or_a_switch_is_refused(): void
    {
        $this->assertThrows(static fn () => CrateData::validateAndCreate(['label' => 'Kitchen']), ValidationException::class);
    }
}

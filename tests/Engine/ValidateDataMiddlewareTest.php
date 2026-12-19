<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Middleware\ValidateDataMiddleware;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Fixtures\LabelBoxCommand;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Engine\Fixtures\StockBoxCommand;

#[EngineTest(ValidateDataMiddleware::class)]
final class ValidateDataMiddlewareTest extends TestDomainTestCase
{
    #[TestWith([' '])]
    #[TestWith(['Eleven long'])]
    public function test_a_data_with_a_wrong_value_is_refused_before_its_handler(string $label): void
    {
        $box = $this->dispatch(new StockBoxCommand('Winter'));
        $command = new LabelBoxCommand($box->id, LabelBoxData::from(['label' => $label]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);

        $this->assertDatabaseHas('engine_boxes', [
            'id' => $box->id,
            'label' => 'Winter',
        ]);
    }

    public function test_a_data_with_a_value_left_out_passes(): void
    {
        $box = $this->dispatch(new StockBoxCommand('Winter'));

        $labelled = $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from([])));

        $this->assertSame('Winter', $labelled->label);
    }
}

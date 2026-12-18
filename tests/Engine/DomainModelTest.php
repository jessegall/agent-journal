<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\DomainModel;
use App\Engine\Testing\Attributes\EngineTest;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\LabelBoxCommand;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Engine\Fixtures\StockBoxCommand;

#[EngineTest(DomainModel::class)]
final class DomainModelTest extends TestDomainTestCase
{
    public function test_a_model_takes_the_values_the_data_declares_itself_and_not_those_of_its_base(): void
    {
        $box = $this->dispatch(new StockBoxCommand('Winter'));

        $labelled = $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from(['label' => ' Summer '])));

        $this->assertSame('Summer', $labelled->label);
    }

    public function test_the_value_the_closure_returns_is_set(): void
    {
        $seen = [];
        $box = new Box();

        $box->setFrom(LabelBoxData::from(['label' => 'Summer']), static function (string $value, string $property) use (&$seen): string {
            $seen[$property] = $value;

            return strtoupper($value);
        });

        $this->assertSame(['label' => 'Summer'], $seen);
        $this->assertSame('SUMMER', $box->label);
    }

    public function test_a_closure_that_returns_nothing_keeps_the_value(): void
    {
        $box = new Box();

        $box->setFrom(LabelBoxData::from(['label' => 'Summer']), static function (): void {});

        $this->assertSame('Summer', $box->label);
    }

    public function test_named_values_are_set_on_their_columns(): void
    {
        $box = new Box();

        $box->setLabelFrom(LabelBoxData::from(['label' => 'Summer']));

        $this->assertSame('Summer', $box->label);
    }

    public function test_the_closure_does_not_get_a_value_left_out(): void
    {
        $box = new Box();

        $box->setFrom(LabelBoxData::from([]), fn () => $this->fail());

        $this->assertSame([], $box->getAttributes());
    }
}

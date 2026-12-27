<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use Tests\Fixtures\ProviderModels\BoatEffort;
use Tests\Fixtures\ProviderModels\BoatModel;
use Tests\Fixtures\ProviderModels\BoatModels;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProviderModels::class)]
final class ProviderModelsTest extends EngineTestCase
{
    public function test_a_driver_with_only_models_finds_them_by_their_name(): void
    {
        $models = BoatModels::ofHarbour();

        $this->assertSame(['rowing', 'sailing'], $models->keys());
        $this->assertSame(BoatModel::Sailing, $models->modelOf('sailing'));
        $this->assertSame(BoatEffort::Storm, $models->effortOf('storm'));
        $this->assertFalse($models->find('flying')->isDefined());
    }

    public function test_a_name_it_no_longer_has_stands_as_it_was_written(): void
    {
        $models = BoatModels::ofHarbour();

        $this->assertSame('flying', $models->labelOf('flying'));
        $this->assertSame('flying', $models->currentNameOf('flying'));
        $this->assertSame('breeze', $models->effortLabelOf('breeze'));
        $this->assertSame('The rowing boat', $models->labelOf('rowing'));
    }

    public function test_a_model_it_does_not_have_is_refused(): void
    {
        $this->expectException(DriverSettingRefused::class);

        BoatModels::ofHarbour()->modelOf('flying');
    }

    public function test_a_size_too_large_for_the_model_becomes_the_largest_it_takes(): void
    {
        $models = BoatModels::ofHarbour();

        $this->assertSame(200_000, $models->fittingCompactWindow(BoatModel::Sailing, 900_000));
        $this->assertSame(100_000, $models->fittingCompactWindow(BoatModel::Sailing, 100_000));
        $this->assertSame(900_000, $models->fittingCompactWindow(BoatModel::Rowing, 900_000));
    }
}

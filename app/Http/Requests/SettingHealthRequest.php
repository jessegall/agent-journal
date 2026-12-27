<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of the Health section, with the measure its address names when one is open in the panel.
 */
#[Scoped]
class SettingHealthRequest extends SettingRequest
{
    /**
     * The name of the route value that holds the measure.
     */
    public const string MEASURE = 'measure';

    /**
     * The measure the panel shows; none for the section alone.
     *
     * @return Option<HealthMeasure>
     */
    public function openMeasure(): Option
    {
        return Option::fromValue(HealthMeasure::tryFrom((string) $this->route(self::MEASURE)));
    }

    /**
     * The measure the address names; not found when there is none by that name.
     */
    public function measure(): HealthMeasure
    {
        return $this->openMeasure()->getOrThrow(new NotFoundHttpException());
    }
}

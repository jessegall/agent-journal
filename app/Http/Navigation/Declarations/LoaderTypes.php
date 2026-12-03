<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

/**
 * The two Data classes a loader's reader takes and answers, checked to be its owner's.
 */
final readonly class LoaderTypes
{
    /**
     * @param  class-string<Data|Dto>  $input
     * @param  class-string<Data|resource>  $answer
     */
    public function __construct(public string $input, public string $answer) {}
}

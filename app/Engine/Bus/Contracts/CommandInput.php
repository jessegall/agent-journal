<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Reflection\ReflectedParameter;
use Spatie\LaravelData\Data;

/**
 * What a caller sent for a command, such as the arguments of a tool or the values of a form.
 */
interface CommandInput
{
    /**
     * What was sent for a constructor value of the command; null when nothing was.
     */
    public function valueFor(ReflectedParameter $parameter): mixed;

    /**
     * The Data filled from what was sent, checked by its rules.
     *
     * @template TData of Data
     *
     * @param  class-string<TData>  $class
     * @return TData
     */
    public function dataOf(string $class): Data;
}

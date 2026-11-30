<?php

declare(strict_types=1);

namespace App\Http\Components\Native;

use App\Http\Components\Component\Component;
use Spatie\LaravelData\Data;

abstract class NativeWindow extends Component
{
    abstract public Data $props { get; }
}

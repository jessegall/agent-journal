<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeParts;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;

#[NativeRenderer]
final class UnregisteredPart extends Component {}

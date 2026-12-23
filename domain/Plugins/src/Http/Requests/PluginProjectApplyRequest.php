<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class PluginProjectApplyRequest extends ProjectPluginRequest {}

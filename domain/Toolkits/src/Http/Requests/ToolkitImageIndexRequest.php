<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ToolkitImageIndexRequest extends ToolkitImageRequest {}

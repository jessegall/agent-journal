<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class MemoryIndexRequest extends MemoryRequest {}

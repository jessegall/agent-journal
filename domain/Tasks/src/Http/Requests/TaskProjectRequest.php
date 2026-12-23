<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TaskProjectRequest extends TaskRequest {}

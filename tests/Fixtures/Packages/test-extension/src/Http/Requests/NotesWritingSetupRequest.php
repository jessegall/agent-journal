<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class NotesWritingSetupRequest extends SetupStepRequest {}

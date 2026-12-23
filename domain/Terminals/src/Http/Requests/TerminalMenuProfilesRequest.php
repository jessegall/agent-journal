<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TerminalMenuProfilesRequest extends StartMenuRequest {}

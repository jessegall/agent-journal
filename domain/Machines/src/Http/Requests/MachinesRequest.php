<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use App\Http\Requests\SettingRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Opens the signed-in user's machine settings.
 */
#[Scoped]
final class MachinesRequest extends SettingRequest {}

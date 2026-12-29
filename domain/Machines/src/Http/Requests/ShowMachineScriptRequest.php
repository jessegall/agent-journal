<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the script of a line.
 */
#[Scoped]
final class ShowMachineScriptRequest extends MachineLineRequest {}

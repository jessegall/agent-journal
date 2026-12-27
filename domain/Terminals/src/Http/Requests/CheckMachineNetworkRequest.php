<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The network front door's check that the owner still accepts requests.
 */
#[Scoped]
final class CheckMachineNetworkRequest extends FormRequest {}

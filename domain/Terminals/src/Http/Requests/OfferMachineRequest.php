<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Requests a single-use connection line from the browser.
 */
#[Scoped]
final class OfferMachineRequest extends FormRequest {}

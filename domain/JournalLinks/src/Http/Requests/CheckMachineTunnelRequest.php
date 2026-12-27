<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The front door's check that the owner has opened the tunnel to machines.
 */
#[Scoped]
final class CheckMachineTunnelRequest extends FormRequest {}

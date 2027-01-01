<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the Storage section.
 */
#[Scoped]
final class SettingStorageRequest extends SettingRequest {}

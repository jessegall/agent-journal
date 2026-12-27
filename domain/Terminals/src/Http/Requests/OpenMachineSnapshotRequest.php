<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A running copy requesting an upload for its latest snapshot.
 */
#[Scoped]
final class OpenMachineSnapshotRequest extends FormRequest {}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\ActionRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class DeleteIntegrationAccountRequest extends ActionRequest {}

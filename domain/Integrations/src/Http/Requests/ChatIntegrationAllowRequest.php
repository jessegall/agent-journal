<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationAllowRequest extends ChatRequest {}

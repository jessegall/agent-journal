<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatPlanShowRequest extends ChatRequest implements ChecksChatInput {}

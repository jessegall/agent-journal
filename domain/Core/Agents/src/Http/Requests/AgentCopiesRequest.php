<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class AgentCopiesRequest extends AgentRequest {}

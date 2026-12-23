<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use Domain\Core\Agents\Http\Requests\AgentRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class AgentStoreClearRequest extends AgentRequest {}

<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class InboxShowRequest extends InboxRequest {}

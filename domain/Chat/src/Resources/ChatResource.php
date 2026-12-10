<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Inboxes\Resources\InboxResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat as it is sent out: its inbox's fields, given by the chat's own asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ChatResource extends InboxResource {}

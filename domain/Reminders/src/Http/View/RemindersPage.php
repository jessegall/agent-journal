<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Reminders\Data\ReminderList;
use Domain\Reminders\Resolvers\OwnRemindersResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Reminders page: one page of the calling actor's own reminders.
 */
#[TypeScript]
final class RemindersPage extends Data
{
    public function __construct(
        #[Resolver(OwnRemindersResolver::class)]
        public readonly ReminderList $reminders,
    ) {}
}

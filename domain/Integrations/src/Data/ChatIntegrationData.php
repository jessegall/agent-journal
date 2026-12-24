<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One integration of a chat's owner as the chat's Integrations card shows it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationData extends JournalData
{
    /**
     * @param  string  $key  the account's id
     * @param  string  $name
     * @param  string  $state  how far the account is, as a user reads it
     * @param  bool  $needsSignIn
     * @param  bool  $isBuiltIn  a service the journal ships
     * @param  int  $reads  how many of its actions only read
     * @param  int  $changes  how many do more
     * @param  bool  $isOn  whether its switch is on: the agents of the chat may do everything without asking, or work with
     *                      this GitHub account
     * @param  string  $href  the account's page
     * @param  Option<PageActionData>  $switch  what flipping it does, held back for anyone but the owner; none for a
     *                                          built-in service the agents of a chat cannot work with
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $state,
        public readonly bool $needsSignIn,
        public readonly bool $isBuiltIn,
        public readonly int $reads,
        public readonly int $changes,
        public readonly bool $isOn,
        public readonly string $href,
        public readonly Option $switch,
    ) {}
}

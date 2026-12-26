<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * The login a child agent on the user's machine takes its next turn with.
 */
final class AgentLoginData extends JournalData
{
    /**
     * @param  string  $refusal  why the child agent stops when there is no token or the driver's provider refuses it
     * @param  Option<string>  $token  the setup token of its account
     */
    public function __construct(
        public readonly string $refusal,
        #[SensitiveParameter]
        public readonly Option $token,
    ) {}

    /**
     * A login without a token, with why there is none.
     */
    public static function withoutToken(string $refusal): self
    {
        return self::from(['refusal' => $refusal]);
    }
}

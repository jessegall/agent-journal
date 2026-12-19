<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Session\Session;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The GitHub account the setup is connecting and, once a repository is chosen, its import.
 */
final class SetupGithubData extends JournalData
{
    /**
     * The session key.
     */
    private const string SESSION_KEY = 'setup.github';

    /**
     * @param  string  $accountId
     * @param  Option<string>  $importId
     */
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        #[Ulid]
        public readonly Option $importId = new None(),
    ) {}

    /**
     * The setup's GitHub account; none before the setup made one.
     *
     * @param  Session  $session
     * @return Option<self>
     */
    public static function fromSession(Session $session): Option
    {
        return Option::fromValue($session->get(self::SESSION_KEY))->map(self::from(...));
    }

    /**
     * The same account with the import of the repository chosen.
     */
    public function withImport(string $importId): self
    {
        return new self($this->accountId, new Some($importId));
    }

    /**
     * Keeps the account for the next steps.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * What someone signs in with at a Tunler server.
 */
final class TunlerLogin extends JournalDto
{
    /**
     * @param  string  $server
     * @param  string  $username
     * @param  string  $password
     * @param  Option<string>  $masterPassword  the password of the server itself, which makes a new account
     */
    public function __construct(
        public readonly string $server,
        public readonly string $username,
        #[SensitiveParameter]
        public readonly string $password,
        #[SensitiveParameter]
        public readonly Option $masterPassword = new None(),
    ) {}

    /**
     * The login as the server reads it.
     *
     * @return array<string, string>
     */
    public function toRequest(): array
    {
        return [
            'username' => $this->username,
            'password' => $this->password,
            ...$this->masterPassword
                ->map(static fn (string $password): array => ['master_password' => $password])
                ->getOrElse([]),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Illuminate\Support\Facades\Http;

/**
 * Plays what GitHub shows a fine-grained token that was given one private and one public repository.
 */
trait PlaysLimitedToken
{
    private const string LIMITED_TOKEN = 'github_pat_a-fake-one';

    private const string GIVEN_PRIVATE = 'octo-test/private-notes';

    private const string GIVEN_PUBLIC = 'octo-test/given';

    private const string NOT_GIVEN = 'octo-test/not-given';

    private const string SOMEBODY_ELSES = 'acme/worked-on-once';

    /**
     * Lists them beside public ones the token was not given, and lets it read the collaborators of the given ones
     * alone.
     */
    private function fakeLimitedRepositories(): void
    {
        Http::fake([
            'api.github.com/user/repos*' => Http::response([
                self::listedRepository(self::GIVEN_PRIVATE, isPrivate: true),
                self::listedRepository(self::NOT_GIVEN),
                self::listedRepository(self::SOMEBODY_ELSES, canPush: false),
                self::listedRepository(self::GIVEN_PUBLIC),
            ]),
            'api.github.com/repos/'.self::GIVEN_PUBLIC.'/collaborators*' => Http::response([]),
            'api.github.com/repos/*/collaborators*' => Http::response(
                ['message' => 'Resource not accessible by personal access token'],
                403,
            ),
        ]);
    }

    /**
     * A repository as GitHub lists it.
     *
     * @return array<string, mixed>
     */
    private static function listedRepository(string $name, bool $isPrivate = false, bool $canPush = true): array
    {
        return [
            'full_name' => $name,
            'private' => $isPrivate,
            'updated_at' => '2026-12-01T10:00:00Z',
            'permissions' => ['push' => $canPush],
        ];
    }
}

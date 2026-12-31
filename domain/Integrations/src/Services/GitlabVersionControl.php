<?php

declare(strict_types=1);

namespace Domain\Integrations\Services;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Domain\Integrations\Contracts\GroupRepositoryCreator;
use Domain\Integrations\Contracts\KeyDetailsReader;
use Domain\Integrations\Contracts\KeyEnder;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyDetails;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GitlabClient;
use Domain\Integrations\Support\GitRightsReader;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Override;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * GitLab, at gitlab.com or on a server of one's own. It signs in with a key alone, as GitLab says whose that is.
 */
final readonly class GitlabVersionControl implements
    GroupRepositoryCreator,
    KeyDetailsReader,
    KeyEnder,
    OutsideService,
    RepositoryListReader
{
    public const string KEY = 'gitlab';

    public const string NAME = 'GitLab';

    /**
     * The server of GitLab itself, which is meant when none is filled in.
     */
    public const string HOST = 'gitlab.com';

    private const string SERVER = 'server';

    private const string TOKEN = 'key';

    /**
     * How far a key with the scope reaches, the furthest first.
     */
    private const array SCOPES = [
        'api' => KeyScope::Full,
        'write_repository' => KeyScope::Push,
        'read_repository' => KeyScope::Read,
    ];

    /**
     * How GitLab answers a key that does not work, and one that may not read whose it is.
     */
    private const int KEY_REFUSED = HttpFoundation\Response::HTTP_UNAUTHORIZED;

    private const int SCOPE_MISSING = HttpFoundation\Response::HTTP_FORBIDDEN;

    public function __construct(
        private GitlabClient $gitlab,
        private GitRightsReader $rights,
        private IntegrationSecretReader $credentials,
        private ServiceSwitchReader $switches,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return self::NAME;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function icon(): Icon
    {
        return Icon::Gitlab;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signInFields(): array
    {
        return [
            SignInFieldData::from([
                'name' => self::TOKEN,
                'label' => __('integrations.gitlab.key'),
                'type' => SignInFieldType::Key,
                'note' => __('integrations.gitlab.key_note'),
            ]),
            SignInFieldData::from([
                'name' => self::SERVER,
                'label' => __('integrations.gitlab.server'),
                'note' => __('integrations.gitlab.server_note', ['server' => self::HOST]),
            ]),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $typed): SignIn
    {
        foreach ($this->switches->refusalFor(self::KEY) as $refusal) {
            throw SignInRefused::at(self::TOKEN, $refusal->getMessage());
        }

        $key = $typed->keyOf(self::TOKEN);
        $server = self::serverIn($typed->find(self::SERVER)->getOrElse(self::HOST));

        $username = $this->usernameOf($server, $key);

        $details = SignInDetails::from([
            'username' => $username,
            'server' => $server,
        ]);

        return new SignIn($key, $details);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginWith(KeyPermit $permit, #[SensitiveParameter] string $key): GitLogin
    {
        return new GitLogin($permit->username->getOrThrow(IntegrationAccountRefused::unavailable()), $key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rightsOf(KeyPermit $permit, RepositoryAddress $address): Option
    {
        $key = $this->credentials->open($permit, $address->host);
        $login = $this->loginWith($permit, $key);

        return $this->rights->rightsOf($address, $login);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function detailsOf(string $server, #[SensitiveParameter] string $key): KeyDetails
    {
        $record = $this->gitlab->keyRecordOf($server, $key);

        $endsOn = Option::fromArraysValue($record, 'expires_at')
            ->filter(is_string(...))
            ->map(CarbonImmutable::parse(?));

        return new KeyDetails($endsOn, self::scopeIn($record));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endKey(string $server, #[SensitiveParameter] string $key): void
    {
        $this->gitlab->endKey($server, $key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoriesOf(KeyPermit $permit): array
    {
        $server = $permit->host();
        $key = $this->credentials->open($permit, $server);

        return $this->gitlab->projectsOf($server, $key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createRepository(KeyPermit $permit, string $name, bool $isPrivate): string
    {
        $server = $permit->host();
        $key = $this->credentials->open($permit, $server);

        return $this->gitlab->createProject($server, $key, $name, $isPrivate);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createRepositoryIn(KeyPermit $permit, string $group, string $name, bool $isPrivate): string
    {
        $server = $permit->host();
        $key = $this->credentials->open($permit, $server);

        return $this->gitlab->createProject($server, $key, $name, $isPrivate, new Some($group));
    }

    /**
     * Whose the key is; refused at its field when GitLab does not take it or it may not read that, and at the server
     * when no GitLab answers there.
     */
    private function usernameOf(string $server, #[SensitiveParameter] string $key): string
    {
        try {
            $response = $this->gitlab->userOf($server, $key);
        } catch (IntegrationAccountRefused $refused) {
            throw SignInRefused::at(self::SERVER, $refused->getMessage(), new Some($refused));
        }

        throw_if($response->status() === self::KEY_REFUSED, self::refusedAt(self::TOKEN, 'key'));
        throw_if($response->status() === self::SCOPE_MISSING, self::refusedAt(self::TOKEN, 'scope'));
        throw_unless($response->successful(), self::refusedAt(self::SERVER, 'no_gitlab'));

        $username = $this->gitlab->valuesOf($server, $response)['username'] ?? null;

        throw_unless(is_string($username), self::refusedAt(self::SERVER, 'no_gitlab'));

        return $username;
    }

    /**
     * How far the key of the record reaches; none when GitLab names no scope for repositories.
     *
     * @param  array<array-key, mixed>  $record
     * @return Option<KeyScope>
     */
    private static function scopeIn(array $record): Option
    {
        foreach (Option::fromArraysValue($record, 'scopes')->filter(is_array(...)) as $scopes) {
            foreach (self::SCOPES as $name => $scope) {
                if (in_array($name, $scopes, true)) {
                    return new Some($scope);
                }
            }
        }

        return new None();
    }

    /**
     * The server someone filled in, by its address or its name alone; refused for GitHub and for a text that names none.
     */
    private static function serverIn(string $text): string
    {
        $server = RepositoryAddress::serverIn($text)->getOrThrow(self::refusedAt(self::SERVER, 'no_address'));

        throw_if(RepositoryAddress::isServerOfGithub($server), self::refusedAt(self::SERVER, 'github'));

        return $server;
    }

    /**
     * What is wrong at the field.
     */
    private static function refusedAt(string $field, string $reason): SignInRefused
    {
        return SignInRefused::at($field, __("integrations.gitlab.refused.{$reason}"));
    }
}

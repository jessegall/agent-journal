<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Domain\Integrations\Enums\IntegrationConnect;
use Domain\Integrations\Enums\IntegrationFormat;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * A service the journal offers, as its checked service file declares it.
 */
final class IntegrationManifestData extends JournalData
{
    /**
     * The key of the service the journal's GitHub project flow belongs to.
     */
    public const string GITHUB = 'github';

    /**
     * @param  int  $version
     * @param  string  $key
     * @param  string  $name
     * @param  string  $host
     * @param  IntegrationSignInData  $signIn
     * @param  list<array<string, string>>  $tools
     * @param  IntegrationPagesData  $pages
     */
    public function __construct(
        #[In([2])]
        public readonly int $version,
        #[Regex('/\A[a-z][a-z0-9_]{0,31}\z/')]
        public readonly string $key,
        #[Filled, Max(60)]
        public readonly string $name,
        #[Max(253), Regex('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/')]
        public readonly string $host,
        public readonly IntegrationSignInData $signIn,
        #[Present, Max(16)]
        public readonly array $tools,
        public readonly IntegrationPagesData $pages,
    ) {}

    /**
     * Whether the service brings the journal's GitHub project flow.
     */
    public function offersProjects(): bool
    {
        return $this->pages->connect->is(IntegrationConnect::GithubProject);
    }

    /**
     * The fingerprint of what an account of the service is granted to connect to: its version, key, host, sign-in and
     * native flow, in a fixed order; its name and reads leave it unchanged.
     */
    public function connectionHash(): string
    {
        $scope = [
            $this->version,
            $this->key,
            $this->host,
            $this->signIn->toArray(),
            $this->pages->connect->value,
        ];

        $json = json_encode($scope, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json);
    }

    /**
     * Whether the service signs in with a bearer token and a GET of its identity.
     */
    public function signsInWithBearer(): bool
    {
        return $this->signIn->format->is(IntegrationFormat::BearerGet);
    }

    /**
     * The mark of the service.
     */
    public function icon(): Icon
    {
        return $this->offersProjects() ? Icon::Github : Icon::Connections;
    }

    /**
     * One line on what connecting the service lets the journal do.
     */
    public function line(): string
    {
        return __('integrations.provider.github.line');
    }

    /**
     * The address where connecting an account of the service starts.
     */
    public function connectHref(): string
    {
        return route('setup.connect.github');
    }
}

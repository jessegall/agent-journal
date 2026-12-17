<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationConnect;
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
}

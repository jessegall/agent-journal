<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ReaderLineData;
use Domain\Integrations\Enums\IntegrationConnect;
use Domain\Integrations\Enums\IntegrationFormat;
use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\ManifestRefused;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Dialogs\ServiceTokenDialog;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
     * The server GitHub keeps its repositories on, beside the one that answers requests.
     */
    public const string GIT_HOST = 'github.com';

    /**
     * @param  int  $version
     * @param  string  $key
     * @param  string  $name
     * @param  string  $host
     * @param  IntegrationSignInData  $signIn
     * @param  list<IntegrationToolData>  $tools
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
        #[DataCollectionOf(IntegrationToolData::class)]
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
        $scope = [$this->version, $this->key, $this->host, $this->signIn->toArray(), $this->pages->connect->value];

        $json = json_encode($scope, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json);
    }

    /**
     * The fingerprint of every read the service declares, with its purpose and the lists its pages show, on top of what
     * it connects to; an account's reads are approved for this one.
     */
    public function readsHash(): string
    {
        $scope = [
            $this->connectionHash(),
            array_map(static fn (IntegrationToolData $tool): array => $tool->toArray(), $this->tools),
            $this->pages->lists,
        ];

        $json = json_encode($scope, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json);
    }

    /**
     * Refuses a read whose key stands twice or whose source the service's way of reading does not accept, and a page
     * list that names no declared read.
     */
    public function assertReadsDeclared(): void
    {
        $this->assertToolsAccepted();

        $keys = array_column($this->tools, 'key');

        foreach ($this->pages->lists as $index => $list) {
            if (! in_array($list, $keys, true)) {
                throw ManifestRefused::at("pages.lists.{$index}", ManifestProblem::UnknownName);
            }
        }
    }

    /**
     * Refuses a read whose key stands twice or whose source the service's way of reading does not accept.
     */
    private function assertToolsAccepted(): void
    {
        $keys = [];

        foreach ($this->tools as $index => $tool) {
            if (in_array($tool->key, $keys, true)) {
                throw ManifestRefused::at("tools.{$index}.key", ManifestProblem::RepeatedName);
            }

            if (! $this->signIn->accepts($tool->source)) {
                throw ManifestRefused::at("tools.{$index}.source", ManifestProblem::InvalidValue);
            }

            $keys[] = $tool->key;
        }
    }

    /**
     * The read the key names; refused before any token is opened when the service declares none of that key.
     */
    public function tool(string $key): IntegrationToolData
    {
        return array_find($this->tools, static fn (IntegrationToolData $tool): bool => $tool->key === $key)
            ?? throw IntegrationAccountRefused::unavailable();
    }

    /**
     * Each read the service declares, named as service.list for an agent.
     *
     * @return list<string>
     */
    public function operations(): array
    {
        return array_map(fn (IntegrationToolData $tool): string => "{$this->key}.{$tool->key}", $this->tools);
    }

    /**
     * Whether the service's pages show the list of that key.
     */
    public function showsList(string $key): bool
    {
        return in_array($key, $this->pages->lists, true);
    }

    /**
     * Each read the service declares as a line: what it holds, and under it what it is for.
     *
     * @return list<ReaderLineData>
     */
    public function readLines(): array
    {
        $lines = [];

        foreach ($this->tools as $tool) {
            $lines[] = ReaderLineData::withLineUnder($tool->label(), $tool->purpose);
        }

        return $lines;
    }

    /**
     * Whether the service declares any read.
     */
    public function hasReads(): bool
    {
        return $this->tools !== [];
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
        if ($this->offersProjects()) {
            return Icon::Github;
        }

        return Icon::Connections;
    }

    /**
     * One line on what connecting the service lets the journal do.
     */
    public function line(): string
    {
        $lines = [__('integrations.provider.identity')];

        foreach ($this->tools as $tool) {
            $scope = $this->showsList($tool->key) ? 'read_page_and_tool' : 'read_tool_only';

            $lines[] = "{$tool->purpose} (".__("integrations.provider.{$scope}").')';
        }

        if ($this->offersProjects()) {
            $lines[] = __('integrations.provider.github.line');
        }

        return implode(' · ', $lines);
    }

    /**
     * The dialog where connecting an account of the service starts.
     */
    public function connectDialog(): DialogReferenceData
    {
        if ($this->offersProjects()) {
            return DialogReferenceData::to(GithubProjectDialog::class);
        }

        return DialogReferenceData::forRecord(ServiceTokenDialog::class, $this->key);
    }
}

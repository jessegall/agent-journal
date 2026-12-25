<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\Concerns\HasContainerCaller;
use Domain\Integrations\Http\Requests\Concerns\ResolvesNamedHeaders;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;

/**
 * One request of Git in an agent's container for a repository on GitHub: the list of its branches, or a fetch or a push.
 */
#[Scoped]
class RelayGitRequest extends GitRequest
{
    use HasContainerCaller;
    use ResolvesNamedHeaders;

    /**
     * The part of the address that reads the list of branches.
     */
    public const string DISCOVERY = 'info/refs';

    /**
     * The headers of Git that GitHub needs; every other header stays here.
     *
     * @var list<string>
     */
    private const array PASSED_HEADERS = ['Accept', 'Content-Type', 'Content-Encoding', 'Git-Protocol'];

    /**
     * Git's bytes are passed on as they are; nothing is validated as a form.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The repository the address names, as owner/name; not found for an address that names none.
     */
    public function repository(): string
    {
        return RepositoryAddress::on(
            IntegrationManifestData::GIT_HOST,
            "{$this->route('owner')}/{$this->route('repository')}",
        )->getOrCall(static fn (): never => abort(404))->fullName();
    }

    /**
     * Whether Git reads the list of branches, which comes before a fetch and before a push.
     */
    public function isDiscovery(): bool
    {
        return $this->operation() === self::DISCOVERY;
    }

    /**
     * Whether Git wants to fetch or to push; none when the address and the method do not belong together.
     *
     * @return Option<GitService>
     */
    public function service(): Option
    {
        if ($this->isDiscovery()) {
            return $this->serviceNamed($this->string('service')->toString(), Request::METHOD_GET);
        }

        return $this->serviceNamed($this->operation(), Request::METHOD_POST);
    }

    /**
     * The headers GitHub gets.
     *
     * @return array<string, string>
     */
    public function passedHeaders(): array
    {
        return $this->headersNamed(self::PASSED_HEADERS);
    }

    /**
     * The service with the name; none for another one, or for a request of another method.
     *
     * @param  string  $name
     * @param  string  $method
     * @return Option<GitService>
     */
    private function serviceNamed(string $name, string $method): Option
    {
        if (! $this->isMethod($method)) {
            return new None();
        }

        return Option::fromValue(GitService::tryFrom($name));
    }

    /**
     * What Git does, the last part of the address.
     */
    private function operation(): string
    {
        return (string) $this->route('operation');
    }
}

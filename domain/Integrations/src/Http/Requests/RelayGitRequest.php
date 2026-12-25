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
     * How the name of a repository may end.
     */
    private const string ENDING = '.git';

    /**
     * The headers of Git that a server needs; every other header stays here.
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
     * The repository the request is for; not found for an address that names none, and for one of GitHub on the route
     * of the other servers.
     */
    public function address(): RepositoryAddress
    {
        $address = RepositoryAddress::on($this->gitHost(), $this->repositoryPath())
            ->getOrCall(static fn (): never => abort(404));

        abort_if($address->isAtGithub() && $this->isForServer(), 404);

        return $address;
    }

    /**
     * Where the repository is requested: built from the address that is judged, with nothing of the request but whether
     * its name ends in .git, which some servers need and others refuse. GitHub always gets it.
     */
    public function remote(): string
    {
        $address = $this->address();
        $remote = "https://{$address->host}/{$address->fullName()}";

        if ($address->isAtGithub() || str_ends_with($this->repositoryPath(), self::ENDING)) {
            return $remote.self::ENDING;
        }

        return $remote;
    }

    /**
     * The server the route names; GitHub for a route that names none.
     */
    private function gitHost(): string
    {
        if ($this->isForServer()) {
            return (string) $this->route('host');
        }

        return IntegrationManifestData::GIT_HOST;
    }

    /**
     * The path of the repository as Git wrote it.
     */
    private function repositoryPath(): string
    {
        if ($this->isForServer()) {
            return (string) $this->route('path');
        }

        return "{$this->route('owner')}/{$this->route('repository')}";
    }

    /**
     * Whether the request is for a Git server other than GitHub.
     */
    private function isForServer(): bool
    {
        return $this->route('host') !== null;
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
            $service = $this->query('service');

            if (! is_string($service)) {
                return new None();
            }

            return $this->serviceNamed($service, Request::METHOD_GET);
        }

        return $this->serviceNamed($this->operation(), Request::METHOD_POST);
    }

    /**
     * Whether what is sent for the fetch or the push is named as Git names it. PHP reads such a request whole before the
     * journal answers it, and one without a type only while the transfer goes on.
     */
    public function isWrittenByGit(): bool
    {
        return $this->service()
            ->filter(fn (GitService $service): bool => $this->header('Content-Type') === $service->requestType())
            ->isDefined();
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

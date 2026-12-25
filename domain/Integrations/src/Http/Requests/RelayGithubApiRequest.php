<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\Concerns\HasContainerCaller;
use Domain\Integrations\Http\Requests\Concerns\ResolvesNamedHeaders;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One request of the GitHub command line in an agent's container, for GitHub's API or for the files of a release.
 */
#[Scoped]
class RelayGithubApiRequest extends GitRequest
{
    use HasContainerCaller;
    use ResolvesNamedHeaders;

    /**
     * GitHub's address of its API.
     */
    public const string API_HOST = 'api.github.com';

    /**
     * GitHub's address that takes the files of a release.
     */
    public const string UPLOAD_HOST = 'uploads.github.com';

    /**
     * The part of the API that takes GraphQL.
     */
    private const string GRAPHQL = 'graphql';

    /**
     * The headers GitHub needs; every other header stays here.
     *
     * @var list<string>
     */
    private const array PASSED_HEADERS = [
        'Accept',
        'Content-Type',
        'Content-Encoding',
        'Content-Length',
        'GraphQL-Features',
        'X-GitHub-Api-Version',
    ];

    /**
     * The request is passed on as it is; nothing is validated as a form.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * GitHub's address the request goes to, with its query; a GraphQL request says all it does in its body.
     */
    public function address(): string
    {
        $address = "https://{$this->githubHost()}/{$this->rawPath()}";

        if ($this->isGraphql()) {
            return $address;
        }

        return Option::fromValue($this->getQueryString())
            ->map(static fn (string $query): string => "{$address}?{$query}")
            ->getOrElse($address);
    }

    /**
     * What the request is for, such as repos/owner/name/issues, without the marks an address needs.
     */
    public function githubPath(): string
    {
        return rawurldecode($this->rawPath());
    }

    /**
     * Whether it only reads.
     */
    public function isReading(): bool
    {
        return in_array($this->method(), [Request::METHOD_GET, Request::METHOD_HEAD], true);
    }

    /**
     * Whether it sends a file of a release.
     */
    public function isUpload(): bool
    {
        return $this->githubHost() === self::UPLOAD_HOST;
    }

    /**
     * Whether it is a GraphQL request, whose address says nothing of what it does.
     */
    public function isGraphql(): bool
    {
        return ! $this->isUpload() && $this->githubPath() === self::GRAPHQL;
    }

    /**
     * The words of the GraphQL request; none when it has none.
     *
     * @return Option<string>
     */
    public function graphqlText(): Option
    {
        $text = $this->json('query');

        return Option::when(is_string($text), $text);
    }

    /**
     * The body GitHub gets for a GraphQL request: written again from what was read, so GitHub reads the same words.
     */
    public function graphqlBody(): string
    {
        return json_encode(json_decode($this->getContent(), flags: JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR);
    }

    /**
     * The words of a search; none when there are none.
     *
     * @return Option<string>
     *
     * @throws IntegrationAccountRefused for an address whose values can be read in more than one way
     */
    public function searchedWords(): Option
    {
        return Option::fromArraysValue($this->addressValues(), 'q');
    }

    /**
     * What a change is given, in its address and in its body, which has to be a record of values when there is one.
     *
     * @return array<array-key, mixed>
     *
     * @throws IntegrationAccountRefused for a body that is something else, or a value that is given twice
     */
    public function changedValues(): array
    {
        $content = trim($this->getContent());
        $values = json_decode($content === '' ? '[]' : $content, associative: true);
        $given = $this->addressValues();

        if (! is_array($values) || array_intersect_key($given, $values) !== []) {
            throw IntegrationAccountRefused::unreadable();
        }

        return [...$given, ...$values];
    }

    /**
     * The values in the address by their names, as they are written there. PHP reads some names in another way than
     * GitHub, so one it could mistake is refused.
     *
     * @return array<string, string>
     *
     * @throws IntegrationAccountRefused for such a name, or one that is given twice
     */
    private function addressValues(): array
    {
        $values = [];

        foreach (explode('&', $this->server->getString('QUERY_STRING')) as $pair) {
            $name = urldecode(Str::before($pair, '='));

            if ($pair === '') {
                continue;
            }

            if (str_contains($pair, ';') || preg_match('/^\w+$/D', $name) !== 1 || array_key_exists($name, $values)) {
                throw IntegrationAccountRefused::unreadable();
            }

            $values[$name] = urldecode(Str::after($pair, '='));
        }

        return $values;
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
     * GitHub's name in the address, which the route holds to the two that are known.
     */
    private function githubHost(): string
    {
        return (string) $this->route('host');
    }

    /**
     * The part of the address after GitHub's name, as it was written; empty for the start of the API.
     */
    private function rawPath(): string
    {
        $path = Str::after($this->getPathInfo(), "/{$this->githubHost()}");

        return Str::chopStart($path, '/');
    }
}

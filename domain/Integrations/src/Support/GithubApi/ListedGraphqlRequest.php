<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\Option;
use Domain\Integrations\Dto\GithubJson;
use Domain\Integrations\Dto\GraphqlOperation;
use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use stdClass;

/**
 * A GraphQL request that was read whole, with what it reaches and the words that go to GitHub instead.
 */
final readonly class ListedGraphqlRequest
{
    /**
     * What the body of a request may hold.
     */
    private const array KEYS = ['operationName', 'query', 'variables'];

    /**
     * The names in the response that are for the journal alone.
     */
    private const array KEPT_NAMES = [GraphqlWalker::FOUND, GraphqlWalker::NAME, GraphqlWalker::REPOSITORY];

    /**
     * @param  list<string>  $tokens
     * @param  stdClass  $variables
     * @param  GraphqlReach  $reach
     * @param  GraphqlOperation  $operation
     */
    private function __construct(
        private array $tokens,
        private stdClass $variables,
        public GraphqlReach $reach,
        public GraphqlOperation $operation,
    ) {}

    /**
     * Reads the request and walks through it.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  GraphqlTypeRegistry  $types
     * @return self
     *
     * @throws IntegrationAccountRefused for a request that cannot be read whole, or reaches past what may be read
     */
    public static function read(RelayGithubApiRequest $request, GraphqlTypeRegistry $types): self
    {
        $refused = IntegrationAccountRefused::unreadable();
        $body = GithubJson::read($request->getContent())->value;
        $text = $body->query ?? null;
        $variables = Option::fromValue($body->variables ?? null)->getOrElse(new stdClass());

        $isKnown = $body instanceof stdClass && self::holdsOnlyKnown($body);

        throw_unless($isKnown && is_string($text) && $variables instanceof stdClass, $refused);

        $tokens = GraphqlTokenizer::tokensOf($text)->getOrThrow($refused);

        throw_if(array_intersect(self::KEPT_NAMES, $tokens) !== [], $refused);

        $operation = GraphqlReader::read($text, new GithubJson($variables)->asArrays());

        return new self($tokens, $variables, GraphqlWalker::reachOf($operation, $types), $operation);
    }

    /**
     * Whether the body says nothing the journal does not read.
     */
    private static function holdsOnlyKnown(stdClass $body): bool
    {
        $names = array_keys(get_object_vars($body));

        return array_diff($names, self::KEYS) === [];
    }

    /**
     * The body GitHub gets: the words that were read, with what the journal adds to them.
     */
    public function body(): string
    {
        return json_encode([
            'query' => implode(' ', array_replace($this->tokens, $this->reach->rewrites)),
            'variables' => $this->variables,
        ], JSON_THROW_ON_ERROR);
    }
}

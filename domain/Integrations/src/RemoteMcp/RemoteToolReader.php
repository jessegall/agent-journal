<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\RemoteMcpRefused;
use Domain\Integrations\OpenApi\OpenApiReader;
use Domain\Integrations\OpenApi\SpecificationDocument;
use Domain\Integrations\OpenApi\SpecificationNode;
use Domain\Integrations\OpenApi\SpecificationSchemaReader;
use Domain\Integrations\Support\OutsideText;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Laravel\Mcp\Client;
use Laravel\Mcp\Client\Exceptions\AuthorizationRequiredException;
use Laravel\Mcp\Client\Primitives\Tool;
use Laravel\Mcp\Exceptions\ClientException;
use Laravel\Mcp\Exceptions\JsonRpcException;
use SensitiveParameter;

/**
 * Reads the tools of a remote MCP server into the actions of a service, without calling one.
 */
#[Scoped]
final readonly class RemoteToolReader
{
    /**
     * What the name of a tool or an argument looks like.
     */
    private const string NAME = '/\A[A-Za-z0-9_.\/:$@-]{1,120}\z/';

    /**
     * The most characters of a label.
     */
    private const int LABEL_CHARACTER_LIMIT = 120;

    /**
     * The most characters of what a tool does.
     */
    private const int DESCRIPTION_CHARACTER_LIMIT = 400;

    public function __construct(private RemoteMcpConnector $connector) {}

    /**
     * The service at the url with all its tools, read with the sign-in.
     *
     * @param  string  $url
     * @param  list<SignInCredentialData>  $credentials
     * @param  SavedSignInData  $signIn
     * @return ServiceReadingData
     *
     * @throws RemoteMcpRefused when the server wants a sign-in, or is none
     */
    public function read(
        string $url,
        array $credentials,
        #[SensitiveParameter] SavedSignInData $signIn,
    ): ServiceReadingData {
        $client = $this->connector->connect($url, $credentials, $signIn);

        try {
            $tools = $client->tools();
            $name = self::nameOf($client);
        } catch (AuthorizationRequiredException $required) {
            throw RemoteMcpRefused::signInNeeded($required);
        } catch (ClientException|JsonRpcException|PublicAddressRefused $failed) {
            throw RemoteMcpRefused::unreadable($failed);
        }

        self::assertCanBeReviewed($tools);

        return ServiceReadingData::from([
            'source' => IntegrationSource::Mcp,
            'name' => OutsideText::plain($name, OpenApiReader::NAME_CHARACTER_LIMIT)
                ->getOrElse((string) parse_url($url, PHP_URL_HOST)),
            'destination' => $url,
            'signIns' => self::signInsOf($credentials),
            'actions' => $tools->map($this->readActionOf(?, $credentials))->values()->all(),
        ]);
    }

    /**
     * The tool as an action found on the server; one whose name no request can carry has the reason in place of it.
     *
     * @param  Tool  $tool
     * @param  list<SignInCredentialData>  $credentials
     * @return ReadActionData
     */
    private function readActionOf(Tool $tool, array $credentials): ReadActionData
    {
        $action = $this->actionOf($tool);

        $found = [
            'key' => $tool->name,
            'label' => $action->label,
            'detail' => $tool->name,
        ];

        if (preg_match(self::NAME, $tool->name) !== 1) {
            return ReadActionData::from([
                ...$found,
                'reason' => __('integrations.unavailable_action.name'),
            ]);
        }

        if ($credentials === []) {
            return ReadActionData::from([
                ...$found,
                'action' => $action,
                'isPublic' => true,
            ]);
        }

        return ReadActionData::from([
            ...$found,
            'action' => $action,
            'signIns' => [SignInChoiceData::of($credentials)->key],
        ]);
    }

    /**
     * The tool as an action, in the shape it is compared in before each call.
     */
    public function actionOf(Tool $tool): IntegrationActionData
    {
        $annotations = SpecificationNode::of($tool->annotations);
        $title = $tool->title ?? $annotations->string('title')->getOrElse($tool->name);

        return IntegrationActionData::from([
            'key' => $tool->name,
            'label' => OutsideText::plain($title, self::LABEL_CHARACTER_LIMIT)->getOrElse($tool->name),
            'description' => OutsideText::plain($tool->description, self::DESCRIPTION_CHARACTER_LIMIT),
            'method' => ActionMethod::Tool,
            'target' => $tool->name,
            'fields' => self::fieldsOf($tool->inputSchema),
            'format' => BodyFormat::Json,
            'isRead' => $annotations->holds('readOnlyHint', true),
        ]);
    }

    /**
     * The arguments the schema of the tool names.
     *
     * @param  array<string, mixed>  $schema
     * @return list<ActionFieldData>
     */
    private static function fieldsOf(array $schema): array
    {
        $node = SpecificationNode::of($schema);
        $reader = new SpecificationSchemaReader(SpecificationDocument::ofSchema($node));

        return ActionFieldData::ofProperties(SpecificationNode::of($reader->read($node)), true);
    }

    /**
     * What the server calls itself; blank when it says nothing.
     */
    private static function nameOf(Client $client): string
    {
        $server = $client->serverInfo();

        return (string) ($server->title ?? $server?->name);
    }

    /**
     * Refuses a server with more tools than a user can look through.
     *
     * @param  Collection<string, Tool>  $tools
     */
    private static function assertCanBeReviewed(Collection $tools): void
    {
        if ($tools->count() > OpenApiReader::ACTION_LIMIT) {
            throw RemoteMcpRefused::tooManyTools(OpenApiReader::ACTION_LIMIT);
        }
    }

    /**
     * The one way to sign in; none for a server that needs no sign-in.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return list<SignInChoiceData>
     */
    private static function signInsOf(array $credentials): array
    {
        if ($credentials === []) {
            return [];
        }

        return [SignInChoiceData::of($credentials)];
    }
}

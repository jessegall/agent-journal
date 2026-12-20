<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Exceptions\ActionRefused;
use Laravel\Mcp\Client;
use Laravel\Mcp\Client\Exceptions\AuthorizationRequiredException;
use Laravel\Mcp\Client\Primitives\Tool;
use Laravel\Mcp\Client\Schema\ToolResult;
use Laravel\Mcp\Exceptions\ClientException;
use Laravel\Mcp\Exceptions\JsonRpcException;
use SensitiveParameter;

/**
 * Calls one tool of a remote server, after checking that it is still the tool its owner reviewed.
 */
final readonly class RemoteToolCaller
{
    public function __construct(
        private RemoteMcpConnector $connector,
        private RemoteToolReader $reader,
    ) {}

    /**
     * What the tool answers to the arguments of the request.
     *
     * @param  OfferedAction  $offered
     * @param  PreparedRequestData  $request
     * @param  SavedSignInData  $signIn
     * @param  Closure(): mixed  $assertStillAllowed  called right before the call leaves
     * @return RemoteToolResult
     *
     * @throws ActionRefused
     */
    public function call(
        OfferedAction $offered,
        PreparedRequestData $request,
        #[SensitiveParameter] SavedSignInData $signIn,
        Closure $assertStillAllowed,
    ): RemoteToolResult {
        $client = $this->connector->connect(
            $offered->definition->destination,
            $offered->definition->signIn,
            $signIn,
        );

        try {
            return $this->resultOf($client, $offered, $request, $assertStillAllowed);
        } catch (PublicAddressRefused $failed) {
            throw ActionRefused::notPublic($failed);
        } catch (JsonRpcException $failed) {
            return new RemoteToolResult($failed->getMessage(), true);
        } catch (AuthorizationRequiredException $failed) {
            throw ActionRefused::signedOut($failed);
        } catch (ClientException $failed) {
            throw ActionRefused::unreachable($failed);
        }
    }

    /**
     * The tool as the server has it now.
     *
     * @param  Client  $client
     * @param  OfferedAction  $offered
     * @return Tool
     *
     * @throws ActionRefused when it is gone, or takes or does something else than its owner reviewed
     */
    private function sameTool(Client $client, OfferedAction $offered): Tool
    {
        $tool = Option::fromValue($client->tools()->get($offered->action->target));

        return $tool->filter($this->isReviewed(?, $offered))->getOrThrow(ActionRefused::unavailable());
    }

    /**
     * Whether the tool is still the one its owner reviewed.
     */
    private function isReviewed(Tool $tool, OfferedAction $offered): bool
    {
        return $this->reader->actionOf($tool)->signingInWith($offered->action->signIn)->isSameAs($offered->action);
    }

    /**
     * The texts of the answer, or its values as JSON when it holds no text.
     */
    private static function textOf(ToolResult $result): string
    {
        $values = json_encode((array) $result->structuredContent, JSON_THROW_ON_ERROR);

        return Option::fromValue($result->text())->getOrElse($values);
    }

    /**
     * What the tool gives back, called only while it is the one that was reviewed and is still allowed.
     */
    private function resultOf(
        Client $client,
        OfferedAction $offered,
        PreparedRequestData $request,
        Closure $assertStillAllowed,
    ): RemoteToolResult {
        $tool = $this->sameTool($client, $offered);

        $assertStillAllowed();

        $result = $client->callTool($tool, $request->body);

        return new RemoteToolResult(self::textOf($result), $result->isError);
    }
}

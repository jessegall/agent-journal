<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Declarations\ActionDeclaration;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Connections\Integrations\Values\JsonAnswer;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Settings\Enums\ActionMethod;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Runs an operation a module declares, for the owner's account: its inputs are checked, the access token is borrowed
 * for the operation's capability, the request goes only to the operation's approved pinned recipient, and only the
 * declared outputs come back, each of its type and bounded.
 */
final readonly class IntegrationOperations
{
    private const int TIMEOUT_SECONDS = 10;

    private const int TEXT_MAXIMUM = 1000;

    public function __construct(
        private IntegrationRegistry $registry,
        private IntegrationTokens $tokens,
        private IntegrationTransport $transport,
    ) {}

    /**
     * @param  array<string, mixed>  $given
     * @return array<string, string|int|bool>
     */
    public function run(
        ActorReference $owner,
        string $accountId,
        string $operation,
        array $given,
        CarbonImmutable $now,
    ): array {
        $account = IntegrationAccount::findOfOwner($accountId, $owner);
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $action = $this->registry->get($application->provider)->action($operation);
        $input = OperationInput::check($action, $given);

        return $this->tokens->forUse(
            $owner,
            $account->id,
            $action->capability,
            fn (string $token, IntegrationPolicy $approved) => $this->call($approved, $action, $input, $token),
            $now,
        );
    }

    /**
     * @return array<string, string|int|bool>
     */
    private function call(
        IntegrationPolicy $policy,
        ActionDeclaration $action,
        OperationInput $input,
        #[SensitiveParameter]
        string $token,
    ): array {
        $recipient = $policy->recipient(RecipientPurpose::Action, $action->key);
        $request = $this->transport->pinned($recipient)->withToken($token)->acceptJson();
        $request = $request->timeout(self::TIMEOUT_SECONDS);
        $body = $input->fill($action->body === [] ? $input->values : $action->body);
        $response = $action->method === ActionMethod::Get
            ? $request->get($recipient->url(), $body)
            : $request->post($recipient->url(), $body);

        if (! $response->successful() || $response->json('errors') !== null) {
            throw IntegrationExchangeFailed::tokenRefused($response->status());
        }

        $answer = new JsonAnswer($response->json());
        $outputs = [];

        foreach ($action->outputs as $output) {
            $value = $answer->typedAt($output->pointer, $output->type, $output->name);
            $outputs[$output->name] = is_string($value) ? Str::limit($value, self::TEXT_MAXIMUM) : $value;
        }

        return $outputs;
    }
}

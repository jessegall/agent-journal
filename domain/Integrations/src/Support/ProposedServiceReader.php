<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PublicLink;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\MessageKeyFilter;
use Domain\Integrations\Data\CreateIntegrationProposalData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Dto\LeftOutAction;
use Domain\Integrations\Dto\ProposedService;
use Domain\Integrations\Dto\ServiceDifference;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\OpenApi\OpenApiReader;

/**
 * Reads what an agent proposes, without sending anything to the address in it: that waits until the user looks at the
 * proposal.
 */
final readonly class ProposedServiceReader
{
    /**
     * The most bytes of a spec an agent writes.
     */
    private const int BYTE_LIMIT = 200 * 1024;

    /**
     * What stands in a text for a saved secret.
     */
    private const string SECRET = '[[secret:';

    public function __construct(private OpenApiReader $specs, private DnsHostResolver $hosts) {}

    /**
     * The service with the actions that can be offered of those the agent named; for a change, what the integration would
     * offer with it.
     *
     * @param  CreateIntegrationProposalData  $data
     * @param  Option<IntegrationAccount>  $changed
     * @return ProposedService
     *
     * @throws IntegrationProposalRefused
     * @throws PublicAddressRefused for an address that is not public
     * @throws SpecificationRefused
     */
    public function read(CreateIntegrationProposalData $data, Option $changed = new None()): ProposedService
    {
        self::assertHoldsNoKey($data);

        if ($data->givesOnlyAddress() && $data->saysMoreThanAddress()) {
            throw IntegrationProposalRefused::addressNotAlone();
        }

        $service = $changed
            ->map(fn (IntegrationAccount $account): ProposedService => $this->changeOf($account, $data))
            ->getOrCall(fn (): ProposedService => $this->newServiceOf($data));

        PublicLink::of($service->reading->destination, $this->hosts);

        return $service;
    }

    /**
     * The service of the spec, or the one at the address when that is all the agent gave.
     */
    private function newServiceOf(CreateIntegrationProposalData $data): ProposedService
    {
        if ($data->givesOnlyAddress()) {
            return new ProposedService(self::unreadServiceOf($data), []);
        }

        $text = $data->openapi->getOrThrow(IntegrationProposalRefused::withoutService());
        $reading = $this->specs->read(self::sized($text), address: $data->address->map(rtrim(?, '/')));

        self::assertNamesActionsOf($reading, $data->actions);

        return self::offered($reading, $data->actions);
    }

    /**
     * The service at the address the agent names in place of describing it, which is not read yet.
     */
    private static function unreadServiceOf(CreateIntegrationProposalData $data): ServiceReadingData
    {
        return $data->mcpUrl
            ->map(static fn (string $url): ServiceReadingData => ServiceReadingData::unread(IntegrationSource::Mcp, $url))
            ->getOrCall(static fn (): ServiceReadingData => ServiceReadingData::unread(
                IntegrationSource::OpenApi,
                $data->openapiUrl->get(),
            ));
    }

    /**
     * What the integration would offer with the change, signing in as it does unless the change names another way.
     */
    private function changeOf(IntegrationAccount $account, CreateIntegrationProposalData $data): ProposedService
    {
        $definition = $account->describedDefinition();
        $current = ServiceReadingData::ofDefinition($account->displayName(), $definition);

        self::assertRemovesActionsOf($current, $data->removeActions);

        $given = $data->openapi
            ->map(fn (string $text): ProposedService => $this->givenChangeOf($current, $text, $data))
            ->getOrCall(static fn (): ProposedService => self::changeWithoutSpec($current, $data));

        $reading = $current->changedBy($given->reading, $data->removeActions);

        self::assertChanges($account, $reading, $data);

        return new ProposedService($reading, $given->leftOut);
    }

    /**
     * The new and different actions of the spec, as they sign in where the integration does.
     */
    private function givenChangeOf(
        ServiceReadingData $current,
        string $text,
        CreateIntegrationProposalData $data,
    ): ProposedService {
        if ($current->source->is(IntegrationSource::Mcp)) {
            throw IntegrationProposalRefused::otherSource();
        }

        $reading = $this->specs->read(
            self::sized($text),
            address: $data->address->map(rtrim(?, '/')),
            fallback: new Some($current->destination),
        );

        self::assertNamesActionsOf($reading, $data->actions);

        return self::offered($reading->signingInAs($current), $data->actions);
    }

    /**
     * A change that only removes actions or gives another name or address.
     */
    private static function changeWithoutSpec(
        ServiceReadingData $current,
        CreateIntegrationProposalData $data,
    ): ProposedService {
        $address = $data->address->map(rtrim(?, '/'))->getOrElse($current->destination);

        return new ProposedService($current->withoutActionsAt($address), []);
    }

    /**
     * The text; refused when it is larger than an agent may send.
     */
    private static function sized(string $text): string
    {
        if (strlen($text) > self::BYTE_LIMIT) {
            throw IntegrationProposalRefused::tooLarge();
        }

        return $text;
    }

    /**
     * Refuses a text with a key or the token of a secret: the user fills the sign-in in.
     */
    private static function assertHoldsNoKey(CreateIntegrationProposalData $data): void
    {
        foreach ($data->texts() as $text) {
            if (! MessageKeyFilter::allows($text) || str_contains($text, self::SECRET)) {
                throw IntegrationProposalRefused::holdsKey();
            }
        }
    }

    /**
     * Refuses the key of an action that is not in the spec.
     *
     * @param  ServiceReadingData  $reading
     * @param  list<string>  $keys
     *
     * @throws IntegrationProposalRefused
     */
    private static function assertNamesActionsOf(ServiceReadingData $reading, array $keys): void
    {
        $unknown = array_diff($keys, array_column($reading->actions, 'key'));

        if ($unknown !== []) {
            throw IntegrationProposalRefused::unknownActions(array_values($unknown));
        }
    }

    /**
     * Refuses the key of an action to take away that the integration does not offer, and taking away all of them.
     *
     * @param  ServiceReadingData  $current
     * @param  list<string>  $keys
     *
     * @throws IntegrationProposalRefused
     */
    private static function assertRemovesActionsOf(ServiceReadingData $current, array $keys): void
    {
        $unknown = array_diff($keys, array_column($current->actions, 'key'));

        if ($unknown !== []) {
            throw IntegrationProposalRefused::unknownRemovedActions(array_values($unknown));
        }
    }

    /**
     * Refuses a change that leaves the integration without actions, or as it was.
     *
     * @param  IntegrationAccount  $account
     * @param  ServiceReadingData  $reading
     * @param  CreateIntegrationProposalData  $data
     *
     * @throws IntegrationProposalRefused
     */
    private static function assertChanges(
        IntegrationAccount $account,
        ServiceReadingData $reading,
        CreateIntegrationProposalData $data,
    ): void {
        if ($reading->actions === []) {
            throw IntegrationProposalRefused::withoutActions([]);
        }

        $definition = $account->describedDefinition();
        $difference = ServiceDifference::between($definition->actions, $reading->offeredActions());
        $isRenamed = $data->name->filter(static fn (string $name): bool => $name !== $account->displayName())->isDefined();
        $isMoved = $reading->destination !== $definition->destination;

        if ($isRenamed || $isMoved || $difference->changes() !== [] || ! $reading->keepsSignInOf($definition)) {
            return;
        }

        throw IntegrationProposalRefused::withoutChange();
    }

    /**
     * The service with the named actions the journal can do, or with all of those when none was named.
     *
     * @param  ServiceReadingData  $reading
     * @param  list<string>  $keys
     * @return ProposedService
     *
     * @throws IntegrationProposalRefused when no action is left
     */
    private static function offered(ServiceReadingData $reading, array $keys): ProposedService
    {
        $offered = [];
        $leftOut = [];

        foreach ($reading->actions as $action) {
            if ($keys !== [] && ! in_array($action->key, $keys, true)) {
                continue;
            }

            $checked = $action->withoutSignInArguments($reading->signIns);

            foreach ($checked->reason as $reason) {
                $leftOut[] = new LeftOutAction($checked->key, $reason);

                continue 2;
            }

            $offered[] = $checked;
        }

        if ($offered === []) {
            throw IntegrationProposalRefused::withoutActions(self::reasonsOf($leftOut));
        }

        return new ProposedService($reading->withActions($offered), $leftOut);
    }

    /**
     * Why each action was left out.
     *
     * @param  list<LeftOutAction>  $leftOut
     * @return list<string>
     */
    private static function reasonsOf(array $leftOut): array
    {
        return array_map(
            static fn (LeftOutAction $action): string => "{$action->key}: {$action->reason}",
            $leftOut,
        );
    }
}

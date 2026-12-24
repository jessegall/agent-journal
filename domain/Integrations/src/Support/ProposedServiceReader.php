<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PublicLink;
use App\Engine\Sessions\MessageKeyFilter;
use Domain\Integrations\Data\CreateIntegrationProposalData;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Dto\LeftOutAction;
use Domain\Integrations\Dto\ProposedService;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\OpenApi\OpenApiReader;

/**
 * Reads the spec an agent wrote, without sending anything to the address in it: that waits until the user looks at the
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
     * The service with the actions that can be offered of those the agent named.
     *
     * @param  CreateIntegrationProposalData  $data
     * @return ProposedService
     *
     * @throws IntegrationProposalRefused
     * @throws PublicAddressRefused for an address that is not public
     * @throws SpecificationRefused
     */
    public function read(CreateIntegrationProposalData $data): ProposedService
    {
        self::assertHoldsNoKey($data);

        if (strlen($data->openapi) > self::BYTE_LIMIT) {
            throw IntegrationProposalRefused::tooLarge();
        }

        $reading = $this->specs->read($data->openapi, address: $data->address->map(rtrim(?, '/')));

        PublicLink::of($reading->destination, $this->hosts);

        self::assertNamesActionsOf($reading, $data->actions);

        return self::offered($reading, $data->actions);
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
            throw IntegrationProposalRefused::withoutActions(array_map(
                static fn (LeftOutAction $action): string => "{$action->key}: {$action->reason}",
                $leftOut,
            ));
        }

        return new ProposedService($reading->withActions($offered), $leftOut);
    }
}

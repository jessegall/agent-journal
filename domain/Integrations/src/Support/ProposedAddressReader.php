<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\ProposedAddressRefused;
use Domain\Integrations\Exceptions\RemoteMcpRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;

/**
 * Reads the address an agent gave in place of a description, once the user it waits for asks for that.
 */
final readonly class ProposedAddressReader
{
    public function __construct(private ServiceReader $services) {}

    /**
     * The service at the address with every action the journal can do, or the sign-in it wants first.
     *
     * @param  ServiceReadingData  $unread
     * @return ServiceReadingData
     *
     * @throws ProposedAddressRefused
     */
    public function read(ServiceReadingData $unread): ServiceReadingData
    {
        $reading = $this->readingAt($unread);

        if ($reading->actions === [] && $reading->signIns !== []) {
            return $reading;
        }

        $doable = $reading->withDoableActions();

        if ($doable->actions === []) {
            throw ProposedAddressRefused::withoutActions();
        }

        return $doable;
    }

    /**
     * What stands at the address.
     */
    private function readingAt(ServiceReadingData $unread): ServiceReadingData
    {
        try {
            if ($unread->source->is(IntegrationSource::Mcp)) {
                return $this->services->readServer($unread->destination);
            }

            return $this->services->readSpecification($unread->destination);
        } catch (PublicAddressRefused $refused) {
            throw ProposedAddressRefused::notReached($refused);
        } catch (RemoteMcpRefused|SpecificationRefused $refused) {
            throw self::refusalOf($refused);
        }
    }

    /**
     * What the user is told in the place of what went wrong.
     */
    private static function refusalOf(RemoteMcpRefused|SpecificationRefused $refused): ProposedAddressRefused
    {
        if ($refused->isUnreachable()) {
            return ProposedAddressRefused::notReached($refused);
        }

        if ($refused instanceof SpecificationRefused && $refused->isOtherText()) {
            return ProposedAddressRefused::withoutActions($refused);
        }

        return ProposedAddressRefused::unusable($refused);
    }
}

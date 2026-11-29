<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Hosts\EnrolledHost;
use App\Projects\Commands\RecoverProjectBinding\RecoverProjectBindingCommand;
use App\Projects\Values\Redemption;
use Illuminate\Support\Str;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * A relay that lost what it redeemed recovers its binding by its installation secret.
 */
#[TestsRoute('POST', 'connections.recover')]
final class RecoverPostTest extends RouteEntryTestCase
{
    use ConnectsProjects;

    private const string INSTALLATION_SECRET = 'installation-secret-0123456789abcdef';

    protected function arrange(TestJournal $journal): RouteCall
    {
        [$relay, $bindingId] = $this->redeemedRelay();

        return RouteCall::as(Caller::Public, $relay)
            ->payload([
                'installationSecret' => self::INSTALLATION_SECRET,
            ])
            ->reply(RecoverProjectBindingCommand::class, new Redemption(
                $relay->hostId,
                TestProjects::local()->id,
                $bindingId,
                strtolower((string) Str::ulid()),
                'Shop',
            ))
            ->expects(RecoverProjectBindingCommand::class, [
                'hostId' => $relay->hostId,
                'installationSecret' => self::INSTALLATION_SECRET,
            ]);
    }

    /**
     * The relay a redeemed install line enrolled, signing with the credential it redeemed with, and its binding.
     *
     * @return array{EnrolledHost, string}
     */
    private function redeemedRelay(): array
    {
        $this->issueLine('the-code');
        $redemption = $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated();

        return [
            new EnrolledHost((string) $redemption->json('hostId'), $this->relayCredential(self::INSTALLATION_SECRET)),
            (string) $redemption->json('bindingId'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Routing\Router;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationRequest::class)]
final class IntegrationRequestTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_visit_reads_its_account_once_and_the_next_visit_reads_it_again(): void
    {
        $this->fakeSecrets();

        $address = route('integrations.list', [
            'integration' => $this->waitingAccount($this->actor())->id,
            'tool' => 'repositories',
        ]);

        $visit = $this->visitTo($address);
        $record = $visit->record();

        $this->assertSame($record, $visit->record());
        $this->assertNotSame($record, $this->visitTo($address)->record());
    }

    /**
     * A new request for the address, with its route.
     */
    private function visitTo(string $address): IntegrationRequest
    {
        $visit = IntegrationRequest::create($address);
        $route = $this->app->make(Router::class)->getRoutes()->match($visit);

        $visit->setRouteResolver(static fn () => $route);

        return $visit;
    }
}

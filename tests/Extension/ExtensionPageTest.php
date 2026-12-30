<?php

declare(strict_types=1);

namespace Tests\Extension;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\CallGuard;
use Tests\Everything\Calls\Endpoint;
use Tests\Everything\Calls\EndpointList;
use Tests\Everything\Calls\OpensEveryPage;
use Tests\Everything\Inputs\AddressFiller;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\Unreached;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Opens every address of the extension that only reads, as the owner, as a second user and as an agent.
 */
#[WalkerTest]
#[TimeLimit(30, 'it opens a page as three viewers, with each value it reads later')]
class ExtensionPageTest extends ExtensionTestCase
{
    use OpensEveryPage;

    #[DataProviderExternal(EndpointList::class, 'reading')]
    public function test_it_opens(string $name): void
    {
        $this->withExceptionHandling();

        $endpoint = Endpoint::named($name);
        $faults = $this->faultsOf($endpoint);
        $missing = array_filter($faults, static fn (string $fault): bool => str_starts_with($fault, 'there is no value'));

        if ($missing !== []) {
            if (static::IS_FULL) {
                Unreached::note($name, implode(', ', $missing));
            }

            $this->addToAssertionCount(1);

            return;
        }

        $this->assertSame([], [...$faults, ...$this->faultsAsOthers($endpoint)]);
    }

    /**
     * What breaks when a second user and an agent open the address; a refusal is right.
     *
     * @param  Endpoint  $endpoint
     * @return list<string>
     */
    private function faultsAsOthers(Endpoint $endpoint): array
    {
        $records = new RecordFinder(DB::connection(), $this->app->make(RecordTypeRegistry::class), $this->recordIds);
        [$address] = new AddressFiller($records)->fill($endpoint->address);
        $guard = new CallGuard($this->app->make('events'));
        $faults = [];

        $viewers = [
            'a second user' => fn () => $this->actingAs(User::query()->findOrFail($this->recordIds[self::SECOND])),
            'an agent' => fn () => $this->callAs(Caller::Agent),
        ];

        foreach ($viewers as $viewer => $signIn) {
            $signIn();

            $response = $guard->during(fn () => $this->get($address));
            $found = $guard->takeFaults();

            if ($response->status() >= 500 && $found === []) {
                $found[] = "answers {$response->status()}";
            }

            foreach ($found as $fault) {
                $faults[] = "as {$viewer}: {$fault}";
            }
        }

        return $faults;
    }
}

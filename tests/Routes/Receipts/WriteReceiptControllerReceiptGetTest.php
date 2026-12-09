<?php

declare(strict_types=1);

namespace Tests\Routes\Receipts;

use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'writes.receipt')]
final class WriteReceiptControllerReceiptGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_viewer_can_validation_its_receipt_before_retrying(): void
    {
        $key = strtolower((string) Str::ulid());
        $this->journal->owner();
        $this->journal->asOwnerReading(fn () => $this->journal->run(
            new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken),
            $key,
        ));

        $this->actingAs($this->journal->ownerUser())
            ->getJson(route('writes.receipt', ['key' => $key]))
            ->assertOk()
            ->assertContent('"completed"');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['key' => strtolower((string) Str::ulid())])
            ->hiddenFrom('Member');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Receipts;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Http\Responses\PrivateResponseHeaderSet;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Resolvers\Shell\ShellReceiptResolver;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'writes.receipt')]
final class WriteReceiptControllerReceiptGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_viewer_can_read_its_receipt_before_retrying(): void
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

    public function test_a_key_never_seen_replies_with_no_content(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())
            ->getJson(route('writes.receipt', ['key' => strtolower((string) Str::ulid())]))
            ->assertNoContent()
            ->assertHeader('Cache-Control', PrivateResponseHeaderSet::NOT_STORED);
    }

    public function test_an_expired_receipt_replies_with_its_status(): void
    {
        $key = strtolower((string) Str::ulid());
        $this->journal->owner();
        $this->journal->asOwnerReading(fn () => $this->journal->run(
            new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken),
            $key,
        ));
        $receipt = ShellReceiptResolver::withScope(fn (JournalBuilder $query) => $query->withRequestKey($key))->one();
        $receipt->resolve()->expire();

        $this->actingAs($this->journal->ownerUser())
            ->getJson(route('writes.receipt', ['key' => $key]))
            ->assertOk()
            ->assertContent('"expired"');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['key' => strtolower((string) Str::ulid())])
            ->hiddenFrom('Member');
    }
}

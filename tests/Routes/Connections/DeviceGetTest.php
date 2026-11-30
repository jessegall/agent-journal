<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Data\DeviceApprovalData;
use App\Http\Components\Component\Component;
use App\Http\Pages\Connections\DevicesShow;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the approval of the terminal that shows this code; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'connections.device')]
final class DeviceGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_pending_request_offers_approve_under_its_head_bar_with_an_empty_status_line(): void
    {
        $layout = $this->app->make(DevicesShow::class)->of($this->request('pending', false));
        $body = $layout->root->children[1];

        $this->assertSame('page-head', $layout->root->children[0]->style->value);
        $this->assertSame('zoned-time', $body->children[0]->children[0]->style->value);
        $this->assertSame(['metadata', 'facts', 'compare', 'approve', 'outcome'], $this->keysOf($body->children));
        $this->assertSame('', $body->children[4]->text);
        $this->assertSame(
            route('connections.devices.approve', ['code' => 'ABCD-EFGH'], false),
            $body->children[3]->toArray()['form']['href'],
        );
    }

    public function test_an_approved_request_says_so_and_offers_no_approve(): void
    {
        $body = $this->app->make(DevicesShow::class)->of($this->request('approved', false))->root->children[1];

        $this->assertSame(['metadata', 'facts', 'outcome'], $this->keysOf($body->children));
        $this->assertNotSame('', $body->children[2]->text);
    }

    public function test_a_revoked_request_shows_no_facts_and_offers_return_to_settings(): void
    {
        $body = $this->app->make(DevicesShow::class)->of($this->request('pending', true))->root->children[1];

        $this->assertSame(['outcome', 'settings'], $this->keysOf($body->children));
        $this->assertSame('/connections', $body->children[1]->toArray()['action']['href']);
    }

    public function test_an_expired_request_offers_return_to_settings(): void
    {
        $body = $this->app->make(DevicesShow::class)->of($this->request('expired', false))->root->children[1];

        $this->assertSame(['metadata', 'facts', 'outcome', 'settings'], $this->keysOf($body->children));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'code' => 'ABCD-EFGH',
            ])
            ->hiddenFrom('Member');
    }

    private function request(string $state, bool $isBindingRevoked): DeviceApprovalData
    {
        return DeviceApprovalData::build()
            ->userCode('ABCD-EFGH')
            ->projectLabel('Shop')
            ->machineLabel('Mac')
            ->scopes([])
            ->expiresAt('2026-11-29T21:00:00+00:00')
            ->journalOrigin('https://journal.test')
            ->environmentLabel('Main')
            ->state($state)
            ->isBindingRevoked($isBindingRevoked)
            ->finish();
    }

    /**
     * @param  list<Component>  $parts
     * @return list<string>
     */
    private function keysOf(array $parts): array
    {
        return array_map(fn (Component $part) => $part->key, $parts);
    }
}

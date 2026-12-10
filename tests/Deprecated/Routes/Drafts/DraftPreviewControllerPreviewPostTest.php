<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Drafts;

use App\Deprecated\Http\Navigation\Support\DraftBuilderRegistry;
use Tests\Fixtures\ClientDeclarations\StubDraftBuilder;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'drafts.preview')]
final class DraftPreviewControllerPreviewPostTest extends RouteEntryTestCase
{
    public function test_the_read_refuses_invalid_input(): void
    {
        $this->arrangedCall();
        $invalid = RouteCall::as(Caller::User)->headers(['Accept' => 'application/json']);

        $this->send($invalid, Caller::User)->assertUnprocessable();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->app->make(DraftBuilderRegistry::class)->register('note', StubDraftBuilder::class);

        return RouteCall::as(Caller::User)->payload(['noun' => 'note', 'replies' => ['a', 'b', 'c']])->headers(['Accept' => 'application/json']);
    }
}

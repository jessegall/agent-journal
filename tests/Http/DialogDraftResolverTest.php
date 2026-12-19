<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use Illuminate\Support\Facades\DB;

#[EngineTest(DialogDraftResolver::class)]
final class DialogDraftResolverTest extends EngineTestCase
{
    public function test_an_address_that_names_no_draft_reads_nothing(): void
    {
        $this->actor();

        $resolver = $this->app->make(DialogDraftResolver::class);
        $queries = 0;

        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $draft = $resolver->resolve();

        $this->assertTrue($draft->isEmpty());
        $this->assertSame(0, $queries);
    }
}

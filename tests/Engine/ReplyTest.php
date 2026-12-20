<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Drivers\NamedReply;

#[EngineTest(Reply::class)]
final class ReplyTest extends EngineTestCase
{
    public function test_the_properties_make_the_schema(): void
    {
        $schema = NamedReply::schema();

        $this->assertSame(['name'], $schema['required']);
        $this->assertFalse($schema['additionalProperties']);
        $this->assertSame(60, $schema['properties']['name']['maxLength']);
    }

    public function test_values_that_break_the_rules_give_no_reply(): void
    {
        $this->assertTrue(NamedReply::ofValues(['name' => str_repeat('a', 61)])->isEmpty());
        $this->assertTrue(NamedReply::ofValues(['name' => ''])->isEmpty());
        $this->assertTrue(NamedReply::ofValues([])->isEmpty());
        $this->assertSame('Invoices', NamedReply::ofValues(['name' => 'Invoices'])->get()->name);
    }
}

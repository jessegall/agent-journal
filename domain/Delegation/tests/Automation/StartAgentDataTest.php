<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Automation;

use Domain\Delegation\Automation\StartAgentData;
use Illuminate\Contracts\Validation\Factory;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartAgentData::class)]
final class StartAgentDataTest extends EngineTestCase
{
    public function test_the_same_work_can_be_put_under_another_parent(): void
    {
        $data = StartAgentData::read([
            'parent' => '01JAAAAAAAAAAAAAAAAAAAAAA1',
            'profile' => '01JAAAAAAAAAAAAAAAAAAAAAA2',
            'role' => 'Reviewer',
            'work' => 'Read the routes.',
        ], $this->app->make(Factory::class));

        $moved = $data->under('01JAAAAAAAAAAAAAAAAAAAAAA3');

        $this->assertSame(
            ['01JAAAAAAAAAAAAAAAAAAAAAA3', '01JAAAAAAAAAAAAAAAAAAAAAA2', 'Reviewer', 'Read the routes.'],
            array_values($moved->fields()),
        );
    }
}

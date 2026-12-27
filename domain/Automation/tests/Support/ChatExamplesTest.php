<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Support\ChatExamples;
use Domain\Automation\Support\ExampleRegistry;
use Domain\Chat\ChatDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ChatExamples::class)]
final class ChatExamplesTest extends EngineTestCase
{
    public function test_without_other_domains_the_examples_only_write_in_the_chat(): void
    {
        $examples = $this->app->make(ExampleRegistry::class)->all();

        $this->assertSame(['tests', 'plan', 'notes'], array_column($examples, 'key'));
        $this->assertSame([SendMessage::KEY], array_values(array_unique(array_column($examples, 'actionKey'))));
    }
}

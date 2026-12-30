<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Bus\CommandBus;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\KeepProviderIcon\KeepProviderIconCommand;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Events\ServiceIconKept;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepProviderIconCommand::class)]
final class KeepProviderIconTest extends EngineTestCase
{
    public function test_a_found_icon_is_kept_and_a_later_miss_leaves_it(): void
    {
        Event::fake([ServiceIconKept::class]);

        $commands = $this->app->make(CommandBus::class);
        $found = FoundIcon::ofImage('github.com', ImageType::Png, 'mark');

        $kept = $commands->dispatch(new KeepProviderIconCommand('github.com', new Some($found)));
        $again = $commands->dispatch(new KeepProviderIconCommand('github.com', new Some($found)));
        $missed = $commands->dispatch(new KeepProviderIconCommand('github.com'));

        $this->assertSame([$kept->id, $kept->id], [$again->id, $missed->id]);
        $this->assertSame(base64_encode('mark'), $missed->content->get());
        Event::assertDispatchedTimes(ServiceIconKept::class, 1);
    }
}

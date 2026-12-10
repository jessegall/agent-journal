<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use App\Deprecated\Accounts\Commands\RenameAccount\RenameAccountCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Engine\Reflection\Reflector;
use Error;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\TestCase;

/**
 * A test class names several route methods with one repeated attribute each, while a command is named once: PHP refuses
 * a second command attribute on one class.
 */
final class EntryAttributesTest extends TestCase
{
    public function test_two_route_attributes_on_one_class_read_back_as_two(): void
    {
        $test = new #[TestsRoute('GET', 'chat.show')] #[TestsRoute('POST', 'chat.send')] class {};

        $routes = iterator_to_array(Reflector::of($test)->attributes(TestsRoute::class), false);

        $this->assertEquals([new TestsRoute('GET', 'chat.show'), new TestsRoute('POST', 'chat.send')], $routes);
    }

    public function test_two_command_attributes_on_one_class_are_refused(): void
    {
        $test = new #[TestsCommand(SendMessageCommand::class)] #[TestsCommand(RenameAccountCommand::class)] class {};

        $this->assertThrows(
            fn () => Reflector::of($test)->attribute(TestsCommand::class),
            Error::class,
        );
    }
}

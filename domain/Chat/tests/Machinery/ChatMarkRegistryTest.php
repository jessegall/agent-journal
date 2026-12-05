<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Skills\Contracts\SkillSessionEvent;
use App\Skills\Events\SkillEvent;
use App\Skills\Events\SkillReadRequested;
use Domain\Chat\Exceptions\AmbiguousChatMark;
use Domain\Chat\Exceptions\InvalidChatMarkRegistration;
use Domain\Chat\Exceptions\RepeatedChatMark;
use Domain\Chat\Support\Marks\ChatMarkRegistry;
use Domain\Chat\Tests\Fixtures\Marks\ExactMarkFactory;
use Domain\Chat\Tests\Fixtures\Marks\GroupMarkFactory;
use Domain\Chat\Tests\TestCase;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Events\MemoryRevised;
use Domain\Memory\Events\MemorySaved;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Questions\Events\QuestionAnswerRead;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * Which factory makes an event's chat mark: the event's own class wins, else its nearest registered group; two equally
 * near groups are refused, an event nothing covers is left alone, and only Core's and exported events may be marked.
 */
#[TestsMachinery(ChatMarkRegistry::class)]
final class ChatMarkRegistryTest extends TestCase
{
    public function test_an_event_takes_its_own_factory_before_its_group(): void
    {
        $registry = $this->app->make(ChatMarkRegistry::class);

        $registry->register(MemoryEvent::class, GroupMarkFactory::class);
        $registry->register(MemorySaved::class, ExactMarkFactory::class);

        $this->assertSame(ExactMarkFactory::class, $registry->factoryFor(MemorySaved::class));
        $this->assertSame(GroupMarkFactory::class, $registry->factoryFor(MemoryRevised::class));
    }

    public function test_an_event_no_registration_covers_has_no_factory(): void
    {
        $registry = $this->app->make(ChatMarkRegistry::class);

        $registry->register(MemorySaved::class, ExactMarkFactory::class);

        $this->assertNull($registry->factoryFor(MemoryWeighed::class));
    }

    public function test_two_equally_near_groups_are_refused(): void
    {
        $registry = $this->app->make(ChatMarkRegistry::class);

        $registry->register(SkillEvent::class, GroupMarkFactory::class);
        $registry->register(SkillSessionEvent::class, ExactMarkFactory::class);

        $this->expectException(AmbiguousChatMark::class);

        $registry->factoryFor(SkillReadRequested::class);
    }

    public function test_a_key_registered_twice_is_refused(): void
    {
        $registry = $this->app->make(ChatMarkRegistry::class);

        $registry->register(MemorySaved::class, ExactMarkFactory::class);

        $this->expectException(RepeatedChatMark::class);

        $registry->register(MemorySaved::class, GroupMarkFactory::class);
    }

    public function test_an_event_another_domain_keeps_to_itself_is_refused(): void
    {
        $this->expectException(InvalidChatMarkRegistration::class);

        $this->app->make(ChatMarkRegistry::class)->register(QuestionAnswerRead::class, ExactMarkFactory::class);
    }
}

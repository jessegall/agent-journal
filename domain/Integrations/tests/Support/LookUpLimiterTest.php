<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Options\Option;
use Domain\Integrations\Support\LookUpLimiter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LookUpLimiter::class)]
final class LookUpLimiterTest extends EngineTestCase
{
    public function test_a_user_looks_up_one_repository_at_a_time(): void
    {
        $limiter = $this->app->make(LookUpLimiter::class);

        $inner = $limiter->during('ada', static fn (): Option => $limiter->during('ada', static fn (): bool => true));
        $other = $limiter->during('ada', static fn (): Option => $limiter->during('bob', static fn (): bool => true));

        $this->assertTrue($inner->get()->isEmpty());
        $this->assertTrue($other->get()->isDefined());
    }

    public function test_after_twenty_in_a_minute_a_user_waits_for_the_next(): void
    {
        $limiter = $this->app->make(LookUpLimiter::class);

        for ($number = 1; $number <= 20; $number++) {
            $this->assertTrue($limiter->during('ada', static fn (): bool => true)->isDefined());
        }

        $this->assertTrue($limiter->during('ada', static fn (): bool => true)->isEmpty());

        $this->travel(61)->seconds();

        $this->assertTrue($limiter->during('ada', static fn (): bool => true)->isDefined());
    }
}

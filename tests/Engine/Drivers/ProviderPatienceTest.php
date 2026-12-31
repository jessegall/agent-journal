<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Drivers\Exceptions\ProviderBusy;
use App\Engine\Drivers\ProviderPatience;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedConnection;

#[TestSubject(ProviderPatience::class)]
final class ProviderPatienceTest extends EngineTestCase
{
    /**
     * What the patience told, in order.
     *
     * @var list<string>
     */
    private array $told = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_a_refused_turn_is_tried_again_after_ten_silent_seconds(): void
    {
        $busy = $this->busyAfter($this->patience(), 365);

        $this->assertSame(10, (int) $busy->since->diffInSeconds(CarbonImmutable::now()));
        $this->assertFalse($busy->isPatienceOver);
        $this->assertSame(['overloaded'], $this->told);
    }

    #[TestWith([25, 5])]
    #[TestWith([40, 0])]
    public function test_half_a_minute_after_the_first_refusal_the_patience_is_over(int $before, int $left): void
    {
        $patience = $this->patience(CarbonImmutable::now()->subSeconds($before));
        $began = CarbonImmutable::now();

        $busy = $this->busyAfter($patience, 365);

        $this->assertTrue($busy->isPatienceOver);
        $this->assertSame($left, (int) $began->diffInSeconds(CarbonImmutable::now()));
    }

    public function test_a_line_within_those_seconds_is_read_and_an_answer_ends_the_wait(): void
    {
        $patience = $this->patience();

        $patience->refuse(ProviderTrouble::Overloaded);

        $this->assertSame('answer', $patience->nextLine($this->silentFor(4))->get());

        $patience->answer();

        // Nothing is held against the provider any more.
        $this->assertSame('answer', $patience->nextLine($this->silentFor(365))->get());
        $this->assertSame(['overloaded', 'answered'], $this->told);
    }

    public function test_a_provider_that_says_nothing_is_told_of_once_and_waited_for(): void
    {
        $patience = $this->patience();
        $began = CarbonImmutable::now();

        $patience->expectAnswer();

        $this->assertSame('answer', $patience->nextLine($this->silentFor(90))->get());
        $this->assertSame(['silent'], $this->told);
        $this->assertSame(90, (int) $began->diffInSeconds(CarbonImmutable::now()));
    }

    public function test_a_turn_that_worked_says_so_when_its_try_ends(): void
    {
        $patience = $this->patience();

        $patience->work();

        $this->assertTrue($this->busyAfter($patience, 365)->hasWorked);
    }

    /**
     * How the try ends when the provider refuses it and the driver is silent for so many seconds.
     */
    private function busyAfter(ProviderPatience $patience, int $seconds): ProviderBusy
    {
        $patience->refuse(ProviderTrouble::Overloaded);

        try {
            $patience->nextLine($this->silentFor($seconds));
        } catch (ProviderBusy $busy) {
            return $busy;
        }

        $this->fail('The try did not end.');
    }

    private function silentFor(int $seconds): RecordedConnection
    {
        return new RecordedConnection([
            new RecordedLine('out', 'first', RecordedConnection::SILENCE.$seconds),
            new RecordedLine('out', 'first', 'answer'),
        ]);
    }

    private function patience(CarbonImmutable|null $refusedSince = null): ProviderPatience
    {
        return new ProviderPatience(
            function (ProviderTrouble $trouble): void {
                $this->told[] = $trouble->value;
            },
            function (): void {
                $this->told[] = 'answered';
            },
            refusedSince: Option::fromValue($refusedSince),
        );
    }
}

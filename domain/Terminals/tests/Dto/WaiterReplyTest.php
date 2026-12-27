<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Dto;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Options\Some;
use Domain\Terminals\Dto\DriverLine;
use Domain\Terminals\Dto\WaiterReply;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Http\JsonResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WaiterReply::class)]
final class WaiterReplyTest extends EngineTestCase
{
    public function test_without_work_and_line_it_has_only_its_headers(): void
    {
        $response = $this->withoutWork()->pollSoon()->withInterrupt()->toResponse();

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('yes', $response->headers->get(WaiterHeader::PollSoon->value));
        $this->assertSame(
            WaiterAction::Interrupt->value,
            $response->headers->get(WaiterHeader::DeliveryMethod->value),
        );
    }

    public function test_the_work_comes_as_it_is_and_a_line_beside_it(): void
    {
        $work = TerminalProcessWorkData::ofStart(new TerminalProcessStartData('one', 'npm test', 'key'));
        $reply = new WaiterReply($work);

        $this->assertSame($work->toArray(), $this->contentOf($reply));

        $line = new DriverLine('Go on.', new Some('queue'));
        $withLine = $reply->withLine($line);

        $this->assertSame([...$work->toArray(), 'line' => 'Go on.'], $this->contentOf($withLine));
        $this->assertSame('queue', $withLine->headers[WaiterHeader::DeliveryMethod->value]);
    }

    public function test_a_line_comes_also_without_work_and_names_no_way_when_it_has_none(): void
    {
        $reply = $this->withoutWork()->withLine(new DriverLine('Go on.'));

        $this->assertSame('Go on.', $this->contentOf($reply)['line']);
        $this->assertSame([], $reply->headers);
    }

    /**
     * An answer without any change of a process.
     */
    private function withoutWork(): WaiterReply
    {
        return new WaiterReply(new TerminalProcessWorkData([], []));
    }

    /**
     * What the response of the answer holds.
     *
     * @param  WaiterReply  $reply
     * @return array<string, mixed>
     */
    private function contentOf(WaiterReply $reply): array
    {
        $response = $reply->toResponse();

        $this->assertInstanceOf(JsonResponse::class, $response);

        return $response->getData(true);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Resolvers\CallerReceiptResolver;
use App\Deprecated\Shell\Dtos\Support\CallerRequestSelection;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Shell\ReceiptCallerFinder;
use PhpOption\Option;
use PHPUnit\Framework\Assert;

/**
 * What the journal fixture reads of the receipt a keyed command left: the receipt the actor in place sees for the
 * command and key, as the bus reads it, and its status and replayed reply.
 */
trait AssertsReceipts
{
    /**
     * The receipt the actor in place, in its session unless the command keeps its key for the actor alone, holds for
     * the command under the key.
     */
    public function commandReceipt(object $command, string $requestKey): ShellReceipt
    {
        $receipt = $this->visibleReceipt($command, $requestKey);
        Assert::assertTrue($receipt->isDefined(), 'The actor in place has no receipt of '.$command::class.' under that key.');

        return $receipt->get();
    }

    public function assertReceiptStatus(ShellReceipt $receipt, ReceiptStatus $status): self
    {
        Assert::assertSame($status, $receipt->status);

        return $this;
    }

    /**
     * The receipt answers a retry with the reply given, without running the command again.
     */
    public function assertReplayedReply(ShellReceipt $receipt, mixed $reply): self
    {
        Assert::assertEquals($reply, $receipt->replay());

        return $this;
    }

    /**
     * The actor in place holds no receipt of the command under the key.
     */
    public function assertNoReceipt(object $command, string $requestKey): self
    {
        $condition = $this->visibleReceipt($command, $requestKey)->isEmpty();
        Assert::assertTrue(
            $condition,
            'The actor in place holds a receipt of '.$command::class.' under that key.',
        );

        return $this;
    }

    /**
     * @return Option<ShellReceipt>
     */
    private function visibleReceipt(object $command, string $requestKey): Option
    {
        $actor = $this->app->make(CurrentActor::class)->actor();
        $caller = $this->app->make(ReceiptCallerFinder::class)->forCommand($command::class, $actor);

        $selection = new CallerRequestSelection($caller, $command::class, $requestKey);

        return CallerReceiptResolver::of($selection)->resolve();
    }
}

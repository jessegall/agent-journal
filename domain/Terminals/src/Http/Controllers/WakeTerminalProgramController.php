<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Menus\SettingsMenuReader;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter beside a program in a terminal the line that starts a turn of the program, an interrupt when the
 * user stopped its turn, or no content while no work waits for its agent.
 */
final readonly class WakeTerminalProgramController
{
    /**
     * The header that names how the program is reached, as its owner chose in the terminal settings.
     */
    public const string DELIVERY_METHOD_HEADER = 'Journal-Wake-Way';

    /**
     * The way that makes the waiter interrupt the program's turn with Escape, in place of a line.
     */
    public const string INTERRUPT_WAY = 'interrupt';

    public function __construct(private CommandBus $commands, private SettingsMenuReader $settings) {}

    /**
     * The line for the program, or no content.
     */
    public function __invoke(Request $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $call = HookCall::ofHookType(HookType::WakeRequested);
        $reply = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        if ($reply->decision->is(HookDecision::Stop)) {
            return self::interruptReply();
        }

        foreach ($reply->context as $line) {
            return $this->waitingLine($run, $line);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * No line, with the way that interrupts the program's turn.
     */
    private static function interruptReply(): Response
    {
        return new Response(status: Response::HTTP_OK, headers: [self::DELIVERY_METHOD_HEADER => self::INTERRUPT_WAY]);
    }

    /**
     * The waiting line as text, naming the way to reach the program when the run belongs to a terminal chat.
     */
    private function waitingLine(DriverRun $run, string $line): Response
    {
        $response = new Response($line, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=utf-8']);

        foreach ($this->settings->deliveryMethodOf($run->id) as $deliveryMethod) {
            $response->headers->set(self::DELIVERY_METHOD_HEADER, $deliveryMethod);
        }

        return $response;
    }
}

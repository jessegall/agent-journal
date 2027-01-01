<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * The headers that the waiter beside a driver and the journal send each other.
 */
enum WaiterHeader: string
{
    /**
     * The answer has the waiter ask for process work again soon.
     */
    case PollSoon = 'Journal-Poll-Processes';

    /**
     * A waiter that sends this header delivers an interrupt that comes with process work; an older one would lose it.
     */
    case TakesInterrupts = 'Journal-Takes-Interrupts';

    /**
     * Whether the waiter can receive a wake line and has room for it.
     */
    case TakesWake = 'Journal-Takes-Wake';

    /**
     * The waiter asks for a signal and receives its file name and the revision seen before taking work.
     */
    case WorkSignal = 'Journal-Work-Signal';

    /**
     * A waiter sends this header when the display around its driver can type a line that sets the model, the effort or
     * the window.
     */
    case TakesSettings = 'Journal-Takes-Settings';

    /**
     * A waiter sends this header when the display around its driver can show the question about newer files and reports
     * when it does.
     */
    case TakesUpdateQuestion = 'Journal-Takes-Update-Question';

    /**
     * How a line reaches the driver: a delivery method, or a waiter action.
     */
    case DeliveryMethod = 'Journal-Wake-Way';

    /**
     * The processes that still run at the terminal, as ids=<id>,<id>.
     */
    case LiveProcesses = 'Journal-Live-Processes';

    /**
     * The commands of the chat of which something may still run, as ids=<id>,<id>.
     */
    case LiveCommands = 'Journal-Live-Commands';

    /**
     * The seconds each command used, as <id>=<seconds>,<id>=<seconds>.
     */
    case ProcessorTimes = 'Journal-Processor-Times';

    /**
     * The agent runs behind the other programs of its machine: rests when it has no window and nothing of it runs, else
     * busy.
     */
    case LowPriority = 'Journal-Low-Priority';

    /**
     * All the memory in bytes and whether the machine is short of it, as total=<bytes>,short=<yes or no>.
     */
    case MachineMemory = 'Journal-Machine-Memory';

    /**
     * The bytes one container of the agent may use, which answers the memory of the machine.
     */
    case ContainerMemory = 'Journal-Container-Memory';

    /**
     * The name the machine of the program gave itself.
     */
    case MachineMark = 'Journal-Machine-Mark';

    case MachineStart = 'Journal-Machine-Start';

    /**
     * What the machine of the program calls itself.
     */
    case FolderClient = 'Journal-Folder-Client';
    case MachineName = 'Journal-Machine-Name';

    /**
     * The answer has the waiter start the agents that wait for its machine.
     */
    case WaitingStarts = 'Journal-Waiting-Starts';

    /**
     * With the waiting starts, a number that is another one for each start asked, so the waiter asks again at once.
     */
    case StartsNoted = 'Journal-Starts-Noted';

    /**
     * The start level of the program that asks for the waiting starts; an older one sends none.
     */
    case StartLevel = 'Journal-Start-Level';

    /**
     * The answer has the program without a window end after its turn.
     */
    case Leave = 'Journal-Leave';

    /**
     * Whether the terminal of the waiter can start its program again: yes, or typing while something is typed there.
     */
    case Restarts = 'Journal-Restarts';

    /**
     * The answer has the terminal start its program again on another account, with the chat and a code that works once.
     */
    case ChangeAccount = 'Journal-Change-Account';

    /**
     * What the next turn of a program without a window runs on, as <model> <effort> <other models, split by commas>.
     */
    case TurnChoice = 'Journal-Turn-Choice';

    /**
     * Whether anything still waits for the agent of a program without a window, as yes or no.
     */
    case TurnWaiting = 'Journal-Turn-Waiting';

    /**
     * When the journal started, in seconds, so the machine reports once after each start what still runs on it.
     */
    case StartedAt = 'Journal-Started-At';

    /**
     * What the request holds under the header; none without it, such as from an older bundle.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public function in(Request $request): Option
    {
        return Option::fromValue($request->headers->get($this->value));
    }
}

# Bring an outside service

Some work in the journal is done by a service outside it. A tunnel gives this journal an address on the internet, and a
Git server keeps the repositories of a project. The journal has a few of each built in. Your extension can bring another one:
it then stands in the same list, with the same form to sign in.

Each kind of work has one interface. You write a class for your service, and name it in `extensions:` of your domain
class.

| Your service | Interface | An example |
|---|---|---|
| leads an address on the internet to this journal | [`Tunnel`](../../domain/JournalLinks/src/Contracts/Tunnel.php) | [`Ngrok`](../../domain/JournalLinks/src/Tunnels/Ngrok.php) |
| keeps Git repositories | [`VersionControl`](../../domain/Integrations/src/Contracts/VersionControl.php) | [`GitServerVersionControl`](../../domain/Integrations/src/Services/GitServerVersionControl.php) |

## A tunnel

A tunnel is a program that stays on. It reaches a server on the internet, and that server sends what comes in back to the
journal. The journal starts the program, reads every line it prints, and starts it again when it breaks off.

This one is for Skyway, a service that does not exist. Its program stands in the folder `bin` of the package:

```php
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Enums\Icon;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\JournalLinksDomain;
use Override;
use SensitiveParameter;

/**
 * Skyway, which gives a journal an address of its own under skyway.example.
 */
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final readonly class Skyway implements Tunnel
{
    private const string ADDRESS = '~^open at (https://[a-z0-9.-]+)$~iD';

    #[Override]
    public function key(): string
    {
        return 'skyway';
    }

    #[Override]
    public function name(): string
    {
        return __('skyway.name');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Link;
    }

    #[Override]
    public function line(): string
    {
        return __('skyway.line');
    }

    #[Override]
    public function signInFields(): array
    {
        return [new SignInFieldData('token', __('skyway.token'), SignInFieldType::Key, new Some(__('skyway.token_note')))];
    }

    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        return new SignIn($answers->keyOf('token'));
    }

    #[Override]
    public function command(TunnelRequest $request): array
    {
        return [dirname(__DIR__).'/bin/skyway', 'open', $request->name, $request->door];
    }

    #[Override]
    public function environment(#[SensitiveParameter] SignIn $signIn): array
    {
        return ['SKYWAY_TOKEN' => $signIn->key];
    }

    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::ADDRESS, $line, $found) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Open, new Some($found[1])));
        }

        return match ($line) {
            'token refused' => new Some(new TunnelReading(TunnelStatus::Refused)),
            'server away' => new Some(TunnelReading::closedFor(TunnelFault::NotReached)),
            default => new None(),
        };
    }
}
```

What the journal does with it:

- **`key`** is what it keeps the tunnel under. Never change it: tunnels that exist name it.
- **`signInFields`** are the fields of the form, in their order. A field of the type `Key` is hidden while someone types.
- **`signIn`** makes of the answers what is kept. Throw `SignInRefused` at the field that is wrong. The journal locks the
  key away; you get it back in `environment`, and nowhere else.
- **`command`** starts the program. **Never put the key in it**: every program on the machine can read a command line.
  `$request->door` is the address on this side that the tunnel leads to.
- **`read`** gets each line the program prints. Give back what it says of the tunnel, or `None` for any other line. Until
  a line gives an address, the page says that the tunnel is starting.

The program must be executable, stay on as long as the tunnel is open, and print each line at once. It gets no setting of
the journal in its environment, only what `environment` gives.

Name the class in your [domain class](domain-class.md), and the domain it belongs to among the optional ones. The parts
that matter:

```php
#[Registers(
    extensions: [Skyway::class],
)]
final readonly class SkywayDomain implements Domain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(optional: [JournalLinksDomain::class]);
    }
}
```

Skyway now stands on the page **Tunnels** of the settings, beside Tunler and ngrok, with **Sign in**.

## A Git server

Any Git server works already: someone connects it with its address, a user name and a key. Write a class of your own only
when your server signs Git in in another way, or can say what an account may do.

`VersionControl` has three methods: `key`, `loginWith`, which gives the user name and the password Git signs in with, and
`rightsOf`, which says what an account may do with one repository, or `None` when the server does not say.

Your class can do more when it also implements one of these:

| It can also | Interface |
|---|---|
| list the repositories an account reads | [`RepositoryListReader`](../../domain/Integrations/src/Contracts/RepositoryListReader.php) |
| make a new repository | [`RepositoryCreator`](../../domain/Integrations/src/Contracts/RepositoryCreator.php) |
| say when a key ends and what it may do | [`KeyDetailsReader`](../../domain/Integrations/src/Contracts/KeyDetailsReader.php) |

## Test it

Test `read` with the lines your program really prints: run it once by hand, keep its output in a file, and give the test
that file. A line you did not expect should give `None`, never a wrong state.

## What was decided on a change

`IntegrationChangeDecided` is raised when a user allows or refuses a change an agent prepared. It carries the `status`,
the `title`, the `reason` when one was given and `deciderActorId`, so a [listener](commands-and-events.md#a-listener)
needs no read.
[`KeepDecidedChange`](../../tests/Fixtures/Packages/test-extension/src/Listeners/KeepDecidedChange.php) of the small
extension keeps each decision as a note.

`IntegrationChangeFinished` is raised when an allowed change was sent. It carries the `status`, the `title` and the
`output`: what the service gave back, or why nothing came.


## Say which connected services an agent may use

A user connects a service once, and the agents of their chats use it. Your extension can give one agent less: a list
of the services it may use, and how. A list limits what an agent does itself. It can still ask another agent in a
message, and that one works with its own services. A list only holds for an agent in Docker: on a user's machine an
agent has that user's own sign-ins.

Start the agent in Docker and set its list in the same command, marked `#[Atomic]`, so the list is there before the
first turn:

```php
$agent = $this->delegation->dispatchAgent($profileId, $role, $work, startsIn: DispatchPlace::Docker);

$this->integrations->limitAgent($agent->agentId, new Some([
    $holidays->id => ChatAccountAccess::AtOnce,
    $tickets->id => ChatAccountAccess::NeedsApproval,
]));
```

Starting in Docker is refused when the journal cannot reach the project's folder.

`IntegrationsApi::findServices(ServiceFilters::connectedBy($userActorId))` gives the services a user can give: their
`id`, `ownerActorId` (check that it is the user you mean), `name`, whether they `isReadOnly`, and which `accesses` a
list can set for each. Keeping repositories, such as GitHub, takes `off`, `chosen` (the repositories on the list of the chat) or `all`. Any other takes `off`,
`needs_approval` or `at_once`.

What holds:

- Without a list an agent uses what its chats allow. With a list, everything else is off, also services connected later.
- A list never gives more than the chat of the user. When the user turns a service off, it is off.
- A child agent that a limited agent dispatches never has more than that agent, also once that agent is deleted.
- A limited agent starts agents with `agents_dispatch` alone. It starts no chat, makes or changes no automation and
  starts nothing on a machine of the user. What it made before it got a list goes on as it was.
- Only the user the agent works for, or an agent above it, can set its list. Never the agent itself.
- A subagent the agent's own program runs has the list of that agent; set the list there.
- `limitAgent($agentId)` without a list takes the list away. The lists of the agents above it still hold.

[`StartSourcedNotesReader`](../../tests/Fixtures/Packages/test-extension/src/Commands/StartSourcedNotesReader/StartSourcedNotesReaderHandler.php)
of the small extension starts a reader in Docker that may only use services that change nothing.

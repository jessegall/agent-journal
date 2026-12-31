# Live messages

An open page follows your changes by itself. You write no channel, no socket and no script that asks again and again.
There are two ways:

| You want | Take |
|---|---|
| a page that reads a value again after a change | [a value that loads again](#a-value-that-loads-again) |
| the new value on the page at once, without a request | [a value that comes with the message](#a-value-that-comes-with-the-message) |
| something that moves, such as a bar or a walk | [send the start and the end](#what-moves-by-itself) |
| many things that move on one page | [send them together, or keep them by id](#many-things-at-once) |

The examples are from [the library extension](../../tests/Fixtures/Packages/test-library): a lent book is carried from
its shelf to the desk, on every open page of the loans.

## A value that loads again

Name the events after which the value is another one:

```php
#[DataResolver(BoxLabelLineResolver::class, reloadSignals: [BoxLabelEvent::class])]
public LiveProp|array $labels;
```

After such an event, every open page with this value asks the server for it again, and for nothing else. See
[A page with your own Vue file](pages.md#a-page-with-your-own-vue-file).

**Take this one unless you have a reason not to.** It is enough when changes are rare, when the value is large, and when
each user sees another value. It costs one request for each open page and each change. Twenty open pages and a change
every second are twenty requests a second: send the value instead.

## A value that comes with the message

You send the new value itself. The page puts it in place and asks the server nothing. It takes four things:

1. a data class with what the page draws,
2. a class that extends `App\Http\Live\LiveValueShown`,
3. a job that sends it after the change is saved,
4. a page value that listens for it.

### The class that sends

**`domain/Loans/src/Broadcasts/BookCarryShown.php`**

```php
final readonly class BookCarryShown extends LiveValueShown
{
    /**
     * What the value is about: the list of loans.
     */
    public const string SUBJECT = 'test-library.loans';

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<BookCarryData>  $carry
     */
    public function __construct(array $viewerIds, string $subject, public Option $carry)
    {
        parent::__construct($viewerIds, $subject, Option::plainValueOf($carry));
    }

    #[Override]
    protected static function valueName(): string
    {
        return 'bookCarry';
    }
}
```

| Part | What it is |
|---|---|
| name | `valueName()`: the same as the name of the property on the page |
| subject | what the value is about. A page listens for one name and one subject |
| viewers | the ids of the users who get it, each on a private channel of their own |
| value | the same as the page gets when it loads; an `Option` goes as its plain value |

**The subject.** A value of one record takes that record, so a page about shelf 3 hears nothing of shelf 4:
`RecordReference::of($shelf)->toText()`. A value of a whole list takes a fixed text of yours, as here. Begin it with the
name of your extension.

**Who may see it.** The message holds the value, so `viewerIds` is your check of access: nobody else is asked. Send it to
those who may open the page, and to nobody else. Agents get none.

| Your record | The viewers |
|---|---|
| every user sees it | `App\Engine\Actors\Contracts\UserReader::ids()` |
| only some see it | `RecordTypeRegistry::viewersOf(RecordReference::of($record), $users->all())` |

A value that differs per user takes one message for each user, or loads again.

**At most 8,000 bytes.** A bigger value is left out of the message. The page then reads it itself, so nothing breaks, but
you are back at a request for each page. So send **one row, not the list**: the one label that changed, the one book on
its way. A list reads again by itself when a record is added or removed.

### Send it after the change is saved

The handler of your command yields a job. The journal runs it after the change is saved, so nobody is shown a change that
was undone. Do not broadcast in the handler, and do not listen to an event of your own domain.

**`domain/Loans/src/Commands/CreateLoan/CreateLoanHandler.php`**, a part

```php
/**
 * @return Generator<int, Job, mixed, Loan>
 */
public function handle(Actor $actor, CreateLoanData $data): Generator
{
    $loan = Loan::create($actor, $data);

    yield new ShowBookCarry();

    return $loan;
}
```

**`domain/Loans/src/Jobs/ShowBookCarry.php`**

```php
#[DisplayOnly]
final readonly class ShowBookCarry implements Job
{
    public function handle(BookCarryReader $carries, UserReader $users, Dispatcher $events): void
    {
        $events->dispatch(new BookCarryShown($users->ids(), BookCarryShown::SUBJECT, $carries->read()));
    }
}
```

`#[DisplayOnly]` says that the job only draws: when it fails, the loan stands. After an event of **another** domain, a
[listener](commands-and-events.md#a-listener) sends it in the same way.

### The page takes it

The page reads the value with the same class as the job, so both give the same:

**`domain/Loans/src/Http/BookCarryReader.php`**

```php
/**
 * @implements PageReader<Option<BookCarryData>>
 */
final readonly class BookCarryReader implements PageReader
{
    #[Override]
    public function read(): Option
    {
        return Option::fromValue(Loan::newestFirst()->first())->map(BookCarryData::fromLoan(...));
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [['broadcastName' => '.'.BookCarryShown::nameAt(BookCarryShown::SUBJECT)], ShelfEvent::class];
    }
}
```

**`domain/Loans/src/Http/Pages/LoansIndexPage.php`**, a part

```php
/**
 * @var LiveProp|Option<BookCarryData>
 */
#[DataResolver(BookCarryReader::class)]
public LiveProp|Option $bookCarry;
```

`reloadSignals()` may hold both kinds:

- **The name of your message**, with a dot in front: the page takes the value out of the message.
- **An event group**, such as `ShelfEvent::class`: the page reads the value again. Here a new shelf brings its ledger,
  for which no job sends anything.

In your Vue file the value is a property like any other. It changes, and Vue draws it.

### After sleep or a lost connection

A message that was missed is not sent again. You need not do anything for a live value: once the connection is back, the
page reads each one again by itself, and a hidden tab does so when somebody looks at it. What you keep yourself from
messages is not read again: see [Many things at once](#many-things-at-once).

## What moves by itself

A book on its way, a bar that fills, a character that walks to a desk: **send when it starts and when it ends, and let
the browser draw what is in between.** Never send a message for each step. A walk of 20 seconds in ten steps a second is
200 messages for every open page. With a start and an end it is one.

```php
#[TypeScript]
final class BookCarryData extends JournalData
{
    private const int WALK_SECONDS = 20;

    private const int START_AFTER_MILLISECONDS = 1500;

    private const string MOMENT = 'Y-m-d\TH:i:s.vP';

    public function __construct(
        public readonly string $loanId,
        public readonly string $title,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: self::MOMENT)]
        public readonly CarbonImmutable $startsAt,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: self::MOMENT)]
        public readonly CarbonImmutable $endsAt,
    ) {}

    public static function fromLoan(Loan $loan): self
    {
        $startsAt = $loan->created_at->toImmutable()->addMilliseconds(self::START_AFTER_MILLISECONDS);

        return new self($loan->id, $loan->title, $startsAt, $startsAt->addSeconds(self::WALK_SECONDS));
    }
}
```

**Work the times out from what you keep**, such as when the loan was made. Never from the moment you send. A page that is
opened halfway then gets the same start and end, and shows the book halfway. Say what a thing does, not where it is:
"from the shelf to the desk, from 12:00:00 to 12:00:20".

**Let the start lie half a second ahead**, so an ordinary delay is not seen as a jump. A time goes out in whole seconds,
and a table keeps whole seconds too. So send milliseconds with `#[WithTransformer]`, as above, and add a second for a time
you read back from a table, unless its column and the model's `$dateFormat` keep milliseconds.

In the browser, start the animation as far along as the time says. A negative `delay` skips what has passed:

**`domain/Loans/resources/js/components/loans/BookCarry.vue`**, a part

```ts
const book = useTemplateRef<HTMLElement>("book");

watch(() => [props.bookCarry, book.value], walk, { immediate: true });

/** Starts the walk where it stands by now: a negative delay skips what has passed. */
function walk(): void {
    const carry = props.bookCarry;

    if (!carry || !book.value) return;

    const startsAt = Date.parse(carry.startsAt);
    const duration = Date.parse(carry.endsAt) - startsAt;
    // Who asked for less motion sees the end at once.
    const delay = prefersReducedMotion() ? -duration : startsAt - Date.now();

    book.value.getAnimations().forEach((animation) => animation.cancel());
    book.value.animate([{ left: "0%" }, { left: "100%" }], {
        duration,
        delay,
        fill: "both",
    });
}
```

- The browser draws every frame. You need no timer, and nothing runs in a tab that nobody looks at.
- `fill: "both"` keeps it at the start before it begins, and at the end once it is over.
- `prefersReducedMotion()` comes from `@shared/reducedMotion`. Keep that check in everything that moves.
- A new value cancels the old walk and starts its own. Give each moving thing its own element, with `:key`.
- A walk that changes on the way, such as a new goal, is a new message with a new start, start point and end.
- `Date.now()` is the clock of the user's machine. When it is some seconds off, so is the walk. If that matters, send
  the time of the server too, and take the difference once.
- To do something at the end, such as sit a character down, use `animation.finished`. Send no message for it.

## Many things at once

A page holds **only the last value** of a message. Two messages for the same value that arrive within a few hundredths of a
second are put in place together: your `watch` runs once, and the first is lost.

**Send them together when they fit.** Make the value the list of all that moves now. Each message then holds everything,
so none can be lost, and the page reads the list again after a lost connection. You write nothing else.

**Too big for 8,000 bytes?** Send one thing in a message, and keep them by id yourself. The page then has:

- `walks`, the list of what moves now, as a `LiveProp` that reads again when one is added or removed. Do not let it listen
  to the message of one walk, or the page asks the server for the list at each. After a lost connection it is read again,
  like every live value.
- `walkEvent`, the name of the message: `nameAt($subject)` of your event class, with a dot in front. Its `valueName()` is
  `walk`.

```ts
import { useViewerEvent } from "@shared/useViewerEvent";

const kept = ref(new Map<string, WalkData>());

/** Keeps a walk, unless a newer one of the same id is kept already. */
function keep(walk: WalkData): void {
    const known = kept.value.get(walk.id);

    if (known && Date.parse(known.sentAt) > Date.parse(walk.sentAt)) return;

    kept.value.set(walk.id, walk);
}

watch(() => props.walks, (walks) => walks.forEach(keep), { immediate: true });

useViewerEvent<{ __inertia?: { props: { walk: WalkData } } }>(props.walkEvent, (message) => {
    if (message.__inertia) keep(message.__inertia.props.walk);
});
```

**Put the server's time in the value**, here `sentAt`, with its milliseconds. An older message, or a list that was being
read, can arrive after a newer message: the time says which one to leave out. A message that was too big comes without
`__inertia`. Drop a walk once its end has passed.

## Test it

Two things: what is sent and to whom, and that the page asks for nothing.

**`domain/Loans/tests/ShowBookCarryTest.php`**, a part

```php
Event::fake([BookCarryShown::class]);

$loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

Event::assertDispatched(BookCarryShown::class, function (BookCarryShown $shown) use ($viewer, $loan): bool {
    $carry = $shown->broadcastWith()['__inertia']['props']['bookCarry'];

    $this->assertSame([$viewer->actorId()], $shown->viewerIds);
    $this->assertSame(BookCarryShown::SUBJECT, $shown->subject);
    $this->assertSame($loan->id, $carry['loanId']);

    return true;
});
```

`broadcastWith()` is what goes over the line. It is empty when the value is too big.

`Tools\PageReloads\SentPageReader` opens a page as a user does and gives its live values, each with the event groups
after which the page asks the server for it:

```php
$pieces = $this->app->make(SentPageReader::class)
    ->piecesOf(LoansIndexPage::class, '/test-library/loans', $viewer)
    ->get();

$carry = array_find($pieces, static fn (LivePiece $piece): bool => $piece->name === 'bookCarry');

$this->assertContains('.'.BookCarryShown::nameAt(BookCarryShown::SUBJECT), $carry->events);
$this->assertSame(['ShelfEvent'], $carry->fetchedAt());
```

No `LoanEvent` stands there: a new loan reaches the page in the message alone. The whole test is
[`ShowBookCarryTest`](../../tests/Fixtures/Packages/test-library/domain/Loans/tests/ShowBookCarryTest.php).

To see it move, open the page in two browser windows and lend a book in one.

# What a command handler may use

A class a command handler uses is idempotent: given the same input it always gives the same output, and nothing else
it does changes what the command reads, decides or writes. Its only other effect may be on the outside: an HTTP request,
a file, Docker or a program. Whether a class is so is judged by walking its whole call graph, through every class it
uses. The handler alone reads the records its action needs, through its resolvers, and makes every change.

- **Deterministic**: given the same input it gives the same output. It works out anything from the values and models
  the handler hands it, a yes or no included, and the handler may branch on its answer. It reads no records (no query
  and no model resolver), keeps no state and changes no records. A validator, a calculator, a formatter or a parser is
  such a class.
- **On the outside**: it acts on the world with what the handler gives it. It sends an HTTP request, writes or reads a
  file, runs a Docker command or talks to a program, and hands back what the outside answered.
- A handler never uses a class that reads records for it. Such a read is the handler's own, through a resolver of its
  constructor, or a question the model answers from its own columns and relations.
- Logic two handlers share lives in their base class or in a trait they both use, never in a class of its own that
  reads or writes records.
- When moving work out of a handler makes it cleaner, the class it moves to takes only what the handler hands it and
  reads nothing on its own.
- Who may act is decided by the command's policy, through `#[Authorize]`; a policy is not a class the handler uses.

## Example

Both versions issue an invoice for an order: the order's lines are summed, the customer's active discounts taken
off and tax added. Working out the total is a good job for a class of its own.

Wrong: the calculator reads the customer's discounts itself, so the total rests on rows the handler did not lock or
hand it, and the same order can come out at a different total on the next call.

```php
final readonly class IssueInvoiceHandler implements CommandHandler
{
    /**
     * @param  OrderResolver<Order>  $order
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('lines', 'customer')]
        private OrderResolver $order,

        // ----------[ Dependencies ]----------

        private InvoiceCalculator $calculator,

    ) {}

    public function handle(IssueInvoiceCommand $command): Invoice
    {
        $order = $this->order->resolve();

        $total = $this->calculator->totalOf($order);

        return $order->issueInvoice($total);
    }
}

final readonly class InvoiceCalculator
{
    public function totalOf(Order $order): Money
    {
        $discounts = Discount::query()->ofCustomer($order->customer_id)->active()->get();
        $subtotal = Money::sum($order->lines->map->price());
        $discounted = $subtotal->minusPercent($discounts->sum('percent'));

        return $discounted->plusPercent($order->customer->tax_percent);
    }
}
```

Right: the handler reads the customer's active discounts through its resolver and hands them to the calculator,
which only does the arithmetic on what it is handed.

```php
final readonly class IssueInvoiceHandler implements CommandHandler
{
    /**
     * @param  OrderResolver<Order>  $order
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('lines', 'customer.activeDiscounts')]
        private OrderResolver $order,

        // ----------[ Dependencies ]----------

        private InvoiceCalculator $calculator,

    ) {}

    public function handle(IssueInvoiceCommand $command): Invoice
    {
        $order = $this->order->resolve();

        $total = $this->calculator->totalOf($order, $order->customer->activeDiscounts);

        return $order->issueInvoice($total);
    }
}

final readonly class InvoiceCalculator
{
    /**
     * @param  Collection<int, Discount>  $discounts
     */
    public function totalOf(Order $order, Collection $discounts): Money
    {
        $subtotal = Money::sum($order->lines->map->price());
        $discounted = $subtotal->minusPercent($discounts->sum('percent'));

        return $discounted->plusPercent($order->customer->tax_percent);
    }
}
```

A class that acts on the outside is used the same way: the handler hands it what it needs, such as sending the
issued invoice to the customer with `$this->mailer->send($invoice)`.

`tests/Architecture/HandlerDependenciesTest.php` walks the graph of every class a handler uses, injected or called
statically, and fails on one that starts a model query or names a model resolver, itself or through any class it uses. Models, resolvers, commands, value classes, enums, exceptions,
policies and framework classes are left out. A model change outside a handler is refused by `ModelChangeCallersTest`.

# Doc comments in plain English

A doc comment says what the class or method does or gives back, in one plain sentence a newcomer reads at once.

- Say what it does or what it returns: "Sends every bus event to the actors whose states handle it." "The task the
  address names." Never how it does it: no retelling of the steps, loops or checks the code already shows.
- Use the ordinary words for what happens: send, read, write, return, refuse, create, delete. No metaphors and no
  verbs that make code sound alive: never hears, tells, wakes, knows, asks, owns, keeps watch.
- Name things by the words the code uses for them: a state, a stack, an actor, a hook call. Never a picture of them.
- Leave out who calls it, when it was written, what it replaced and what it will become.
- One sentence is the norm; two only when the second says something the first cannot, such as what an empty result
  means. A doc comment that needs three is a method doing too much.
- A comment that only repeats the method's name in other words adds nothing: say what a reader could not guess from
  the name, or keep the line short.

```php
/**
 * Sends every bus event to the actors whose states handle it, and pushes the root states when an actor is created.
 */
final readonly class TellStates
```

# Code style

`composer lint` runs Pint, and nothing else. The architecture rules find the rest and name the tool that fixes it. What
neither can decide:

## A call reads as a sentence of named values

- An argument never works something out: no call inside a call with arguments, no text put together, no ternary, no closure that
  does a job of its own. Name the value just before the statement, or make it a private method. A call with only plain
  values may stand as an argument.
- A closure is never kept in a variable and never holds another one. Pass a method: `array_map($this->stepAt(...), $places)`.
- A ternary stands alone: the whole value of an assignment, a return, a match arm or an arrow function.
- A local that only the next return hands on is written in place.
- A condition built from two or more facts of the object itself is a method named for the question. It asks the positive
  question, and the caller negates it.
- Pass the object, not two or more of its properties.
- A class does not grow a set of small questions about one value. The value becomes an object that answers them.
- A fallback is never made only to be tested away: `getOrThrow(...)` or `?? throw`.
- A status a page shows is one fact its owner records, never worked out from several sources by the page.

## Layout

- The methods of a model stand in sections: Accessors, Constructors, Mutations, Relations, Predicates, Getters, Asserts, Internals,
  Scopes. Those of a state: Lifecycle, Hooks, Events, Internals. A divider is written `// ----------[ Getters ]----------`.
- A blank line stands between statements that do not belong together, and around a block and a return.
- A keyed array with two or more items has one per line. A list stands on one line while it fits in 120 characters.
- A class is imported under its own name. Two of one name are told apart by their namespace: `use App\Drivers\Claude;` and
  `Claude\TerminalDriver`.
- A method that fills in or replaces one of a parent or an interface carries `#[Override]`.

## Doc comments

- Every class, and every method that is no test, constructor or filled in contract, says in one plain sentence what it does or
  gives back. A second sentence only for what the first cannot say, such as what an empty result means.
- Never how it does it, who calls it, what it replaced or what it will become. No metaphors: code does not know, ask or hear.
- Say what a reader cannot guess from the name.
- A comment with tags names every parameter and the return. Give a column type the generator cannot know with `@column` at `casts()`.

## Laravel and the outside

- Files go through the injected `Filesystem`, never through PHP's own functions. A JSON file we ship is read straight into a Data
  and bound once. A folder comes from the config through `#[Config]`.
- Every HTTP request goes through Laravel's client, the Docker API on its socket included. Never write a request as text.
- A container's environment is an `EnvironmentVariableBag`, never an array.
- Octane keeps the app running: no state of a request in a singleton or a static property.

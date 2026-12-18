# Work is named, never worked out inline

A call reads as a sentence of named values. Work done inside its arguments, or a closure doing a job of its own, gets a name.

- **Inline arguments.** An argument never works something out inline:
  - a call spread over several lines;
  - a call that builds a string from several values (`md5($a.'|'.$b)`, `"{$a}:{$b}"`);
  - in a call whose arguments run over several lines, a call with arguments anywhere inside an argument. That includes a concatenation (`'load_'.str_replace('.', '_', $key)`), arithmetic (`$start + strlen($bytes)`), a ternary or a cast that holds such a call.
- A call whose arguments are all plain values may stand as an argument, also in a call written over several lines. A plain value is a literal, a variable, a property, a constant or a class name, so `__('core.key')` and `AccountMenu::of($href)` stay inline. What gets a local is a call that works something out in its own arguments: a call inside it, a concatenation, arithmetic or a ternary (`md5($a.$b)`, `format(trim($text))`).
- Bind such a value to a local variable named for what it holds, just before the statement, or name it as a private method. Arrays and `new` list their values and are not searched inside. An exception's own `new self(...)` may build its message inline; any other class's `new self(...)` follows the rule.
- **Closures.** A closure is never kept in a variable, never holds another closure, and never loops (`array_any`, `array_filter`, a collection's `contains`) as one side of `&&` or `||`. Write a private method named for the question it answers, and pass it on as a first-class callable: `array_map($this->stepAt(...), $places)`.
- A closure that builds an object from several computed values is a private method too (`typedSecretAt(int $index): TypedSecret`).

`tests/Architecture/InlineArgumentsTest.php` and `tests/Architecture/NestedClosuresTest.php` check this. `php tools/refactor hoist-arguments [--apply] [--list=<names file>] [--in=<folders>]` moves inline arguments into named variables, and lists those it cannot name or move safely. In the names file, each line is `<file>:<line> <name>`.
- **Ternaries and yield from.** A ternary or a `yield from` stands alone: the whole value of an assignment, a return,
  a yield, an array item, a match arm or an arrow function, never inside a larger expression such as an argument, the
  start of a chain (`($a ? $b : $c)->run()`) or an operand. Write it as a local named for what it holds just before the
  statement: `StandaloneTernaryValidator` lists each, and `php tools/refactor ternary-locals --list=<names file> --apply`
  writes them, each line of the file `<file>:<line> <name>`.
- **Pass the object.** A private method that every call hands two or more properties of one object takes the object
  and reads them itself: `UnpackedObjectValidator` lists each, and `php tools/refactor object-parameters --apply` makes
  the change at the method, its reads and its calls.
- **Ask the object.** A class does not grow a set of small private questions about one value (`isAtEnd`, `tokenAt`,
  `refusesAssignment`). The value becomes an object that holds its own place and answers them, and that object is passed
  along or returns the next one.
- A yes or no built from two or more conditions on the object's own state (`$this`), alone or with values the method has,
  is a private method named after it, taking those values: `$isSameSource = ...` becomes
  `isSameSource(MarkWrite $write, Actor $actor, Inbox $inbox): bool`. The whole chain goes: a yes or no it reads that
  is worked out too gets its own method, which it calls, and a local that only holds a call of the object's own method
  is that call in place (`StateQuestionValidator`, `php tools/refactor state-questions --apply`).
- A ! never stands before a comparison, an && or an ||: a comparison takes its opposite operator, and an && or || is
  written out with each side turned around (`is` and `isNot`, `isOneOf` and `isNotOneOf`, `===` and `!==`, a ! taken off
  or put on) and the operator swapped (`NegatedConditionScan`, `php tools/refactor negated-conditions --apply`).
- A filter with a wholly negated predicate uses `filterNot` on an option or `reject` on a collection.
- A yes-or-no method asks the positive question (`isOnline`) and its caller negates it, never a method under a negative
  name whose whole body is a negation; a condition never repeats a check (A && A) or holds one beside its negation
  (A && ! A) (`PositiveQuestionValidator`, `php tools/refactor positive-questions --apply` for a private `! X` question).
- Three or more yes-or-no answers that each pick their own fixed value (a label, a case) through ifs or ternaries hold a
  state: an enum named for it, its case worked out once, and a match on the case gives each value
  (`ChoiceChainValidator`).
- A status, label or state a page shows is one fact its owning domain records and the page reads, never a yes-or-no a
  resolver, reader or page object joins with && or || from two or more sources (`GuessedStatusValidator`).
- A fallback is never made only to be tested away in the next statement: write `getOrThrow(...)` or `?? throw` in
  place of the fallback and the if that throws, and a map that ends in the return where the if returns
  (`TestedFallbackValidator`, `php tools/refactor tested-fallbacks --apply`).
- A return or a yield may chain. A local that only the next return or yield hands on (as its value, the start of its
  chain, or an array argument), or that holds a call with plain arguments which only the next statement passes as an argument of a call over several lines, is written in place there (`InlineLocalValidator`,
  `php tools/refactor inline-locals --apply`); a commented local and a record read keep their own line.
- Wrap a nullable value with `Option::fromValue` and use `filter` or `filterNot` for the other conditions. Pass a method as a first-class callable when it takes no arguments.

# A command handler makes every decision

A decision is any check or working-out whose answer a command handler acts on: whether a change may happen, which
records it reaches, what value a record gets.

- Every decision is made inside the command handler: in a method of the handler, of its base class, or of a trait that
  handlers share. A question a model answers from its own columns and relations is a method of that model, and the
  handler asks it.
- A handler may use a class that acts on the outside with what the handler gives it: it sends an HTTP request, writes or
  reads a file, runs a Docker command or talks to a program. All it hands back is what the outside answered.
- A handler never uses a class that checks or works out something and hands an answer back for it to act on: no
  checker, guard, validator, eligibility or calculator class, and no service whose method answers yes or no, refuses,
  or returns a value the handler decides with.
- Logic two handlers share lives in their base class or in a trait they both use, never in a class of its own.
- Who may act is decided by the command's policy, through `#[Authorize]`; a policy is not a class the handler uses.

`tests/Architecture/HandlerDecisionsTest.php` follows each handler's calls on the classes it uses, injected or called
statically. It fails on a call that is handed a model, or a value read from one, and whose answer decides: the call
stands in a condition, is returned as a yes or no, or is a check that refuses (`assert`, `validate`, `check`, `ensure`,
`require`). Models, resolvers, commands, value classes, enums, exceptions, policies and framework classes are left out.

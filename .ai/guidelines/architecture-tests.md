# Code validators, and their fixes are tools

A check of the project's own code is one architecture rule. It is written once, in one shape, so that every file is
walked once and every rule's facts are kept per file and shared by every worker and worktree.

## The walk

- One process walks every file once, each read, fingerprinted (its path and its content) and parsed once anywhere: its
  tree is kept per file on Redis, and a second parse of an unchanged file fails as `ParsedTwice`.
- A file that carries the `@deprecated` tag, or sits in a folder named `Deprecated`, is never walked.

## A rule is a CodeValidator

- Every rule is a code validator: it extends `Tests\Architecture\Engine\CodeValidator` and sits in its category folder
  under `tests/Architecture/Validators` (Architecture, CodeStyle, Wording, Data, Models, Domains, Pages, Frontend, Tests,
  Infrastructure, Rebuild, and Facts for the scans other rules read); architecture is one category among them. `collect(ParsedFile $file)` gives the facts of
  one file; `validate(array $facts)` judges them across files and gives the findings.
- It is registered in `Tests\Architecture\Engine\CodeValidatorRegistry`: in `VALIDATORS` when `ArchitectureTest` judges it,
  in `FACT_SCANS` when another rule reads its facts.
- It reads only what it is handed: the parsed file, its tree searched through `NodeIndex`, and the parsed file's answers
  for reflection, types, doc comment names and other files' text. It never runs its own regex, file read, parse,
  reflection, tree walk or process; `PureValidatorValidator` fails on one that does. Its own tests are left out.
- It proves itself in its own file. Its own methods stand under `// ----------[ Rule ]----------`; at its bottom, under
  `// ----------[ Tests ]----------`, `tests()` returns `new class($this) extends CodeValidatorTestCase { ... }`.
  That anonymous class holds `fixtures()` first: one `FixtureCase` per idea, naming fixture files under `tests/Fixtures`
  and exactly what the rule finds there. Its `test_` methods say what a fixture cannot, such as a judgement of the
  project against more than the rule's facts; a rule whose tests hold a test is judged on the project by them.
- `ArchitectureTest` runs every registered rule: the project keeps it, its fixtures hold, its fixing tool fixes them, its
  own tests pass, and it proves itself (a fixture or a test). The whole suite runs on demand only, `composer test:architecture`,
  never in `composer test`. `composer test:affected` judges only the changed files, beside the affected tests: every rule
  that reads one of them, its facts of the other files read from the cache, and the proofs of the rules and tools that
  changed. Its run names the seconds of the dearest rules in `storage/framework/architecture-progress.log`.
- A fixture keeps its faults: never run a fixer over `tests/Fixtures`.
- When a new rule first runs on the project, its findings are fixed in the same piece of work, without waiting for the
  owner; a choice one of them needs is written down (see "Decisions and agreements are written down"). A finding is fixed
  at its source, by the rule's own steps, never by loosening the rule.
- Never write a check of the code anywhere else: no script, detector, command or test that reads project files itself.

## A rule that knows its fix has a tool

- When every finding of a rule has one mechanical fix (a rename, a move, a reorder, a hoist), the rule has a refactor
  tool, and the rule's test names it in its message, such as `php tools/refactor trailing-nulls --apply`.
- Every tool extends `Tools\Refactoring\PHP\Support\RefactorTool`, lives in its category folder under `tools/refactoring/PHP/Tools` (CodeStyle, Names, Moves, Domains, Models, Data, Tests, Edits, DeadCode), is listed by its name, in its category's group, in
  `RefactorToolRegistry::ALL`, and runs through the one entry `php tools/refactor <tool> [--apply]`. Without `--apply` it shows
  a diff.
- A tool proves itself like a rule: its steps stand under `// ----------[ Steps ]----------`, and its static `tests()`
  returns `new class extends RefactorToolTestCase { ... }` under the Tests divider. Its `fixtures()` lists one
  `ToolFixtureCase` per idea: the tool as the case builds it and its input files under
  `tests/Fixtures/RefactorTools/<Tool>`. Each input's copy after the tool lies in the `after` folder beside it,
  recorded once with `php tools/refactor record-tool-fixtures --apply` and read before it is kept. A tool that works on a
  whole project rather than on files keeps `test_` methods instead.
- A tool only registers its steps in `steps()`: its own named methods, callable step objects, or reusable steps in
  `tools/refactoring/PHP/Steps` that implement `RefactorStep` (such as `UnusedImportDropper`). The base runs each step over
  one shared `CodebaseTree` of the whole codebase and commits after it; a tool never commits.
- The tree is parsed once, through `ParsedTreeCache` on Redis, the same cache the rules read, and never again. A step
  changes nodes in place and marks the file; reusable steps do the hard edits (`MoveClassesStep`, built with its moves). Files are
  printed with the format-preserving printer and written once, after every tool of the run.
- A tool or step reads, writes, parses, reflects and runs nothing itself (`PureValidatorValidator`); a value the
  run gives it, such as a `--list` file, comes through `ArgumentReceiver`. Fixtures are left out of the tree.
- What a tool cannot fix safely it leaves, and the rule lists it for a hand fix; a case it refuses is fixed by
  extending the tool, never by hand.

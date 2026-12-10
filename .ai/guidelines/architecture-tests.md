# Architecture tests are validators, and their fixes are tools

A check of the project's own code is one architecture rule. It is written once, in one shape, so that every file is
walked once and every rule's facts are kept per file and shared by every worker and worktree.

## A rule is an ArchitectureValidator

- Every rule extends `Tests\Architecture\Engine\ArchitectureValidator`. `collect(ParsedFile $file)` gives the facts of
  one file; `validate(array $facts)` judges them across files and gives the findings.
- It is registered in `Tests\Architecture\Engine\ArchitectureTester`: in `VALIDATORS` when `ArchitectureTest` judges it,
  in `FACT_SCANS` when a named test of its own reads its findings.
- It reads only what it is handed: the parsed file, its tree searched through `NodeIndex`, and the parsed file's answers
  for reflection, types, doc comment names and other files' text. It never runs its own regex, file read, parse,
  reflection, tree walk or process; `PureValidatorValidatorTest` fails on one that does.
- Its test lives in `tests/Architecture`, asserts with the architecture TestCase's `assertNoFindings` or
  `assertNoResults`, and proves the rule on a fixture under `tests/Fixtures` that shows what it finds and what passes.
- A fixture keeps its faults: never run a fixer over `tests/Fixtures`.
- Never write a check of the code anywhere else: no script, detector, command or test that reads project files itself.

## A rule that knows its fix has a tool

- When every finding of a rule has one mechanical fix (a rename, a move, a reorder, a hoist), the rule has a refactor
  tool, and the rule's test names it in its message, such as `php tools/refactor trailing-nulls --apply`.
- Every tool extends `Tools\Refactoring\PHP\Support\RefactorTool`, lives in `tools/refactoring/PHP/Tools`, is listed by its name in
  `RefactorTools::ALL`, and runs through the one entry `php tools/refactor <tool> [--apply]`. Without `--apply` it shows
  a diff.
- A tool only registers its steps in `steps()`: its own named methods, callable step objects, or reusable steps in
  `tools/refactoring/PHP/Steps` that implement `RefactorStep` (such as `DropUnusedImports`). The base runs each step over
  one shared `CodebaseTree` of the whole codebase and commits after it; a tool never commits.
- The tree is parsed once, through `ParsedTreeCache` on Redis, the same cache the rules read, and never again. A step
  changes nodes in place and marks the file; reusable steps do the hard edits (`MoveClassesStep`, built with its moves). Files are
  printed with the format-preserving printer and written once, after every tool of the run.
- A tool or step reads, writes, parses, reflects and runs nothing itself (`PureValidatorValidatorTest`); a value the
  run gives it, such as a `--list` file, comes through `TakesArguments`. Fixtures are left out of the tree.
- What a tool cannot fix safely it leaves, and the rule lists it for a hand fix; a case it refuses is fixed by
  extending the tool, never by hand.

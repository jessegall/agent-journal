# Architecture rules and refactoring tools

The rules of this project are checked by code, and most have a tool that fixes what they find. A finding says what is wrong, what to
do and which tool does it, so the other guidelines do not repeat it.

## Working with them

- A refactoring tool runs only when a rule found something, and then only the tool that rule names. No script, check or
  routine runs one by default.
- `composer test:affected` judges the changed files. Every finding is fixed at its source, in the same piece of work, also one that
  was there before. Never loosen a rule to get past it. When a rule refuses a shape we agreed on, change the rule to fit the shape.
- A rename, a move and any change that repeats across files goes through `php tools/refactor <tool> ... [--apply]`. Never by hand, with
  sed, a regex or a script of your own. Without `--apply` it shows the diff: read that first.
- Give all renames of a piece of work in one run: `php tools/refactor rename --map=old:new,old2:new2`. Others you often need:
  `rename-member`, `move-classes`, `move-frontend`, `extract-contracts`, `extract-components`, `split-component`, `flat-templates`,
  `move-text-keys`. The first doc comment of a tool says what it takes; all stand in `RefactorToolRegistry`.
- Several tools in one line run one after another on one tree. After a tool, rerun the rule and the tests of the files it touched.
- No tool does it, or a tool refuses a case? Extend the tool, or add one. What a tool cannot tell for sure it lists for you.
- A tool that moves or deletes a file also removes the folder that is empty after it.

## Writing a rule

- A rule is a `CodeValidator` in its category under `tests/Architecture/Validators`, registered in `CodeValidatorRegistry`.
  `collect(ParsedFile $file)` gives the facts of one file, `validate(array $facts)` judges them together.
- It reads only what it is handed: the parsed tree through `NodeIndex`, and the answers of the parsed file. It never reads a file,
  parses, reflects or starts a process itself. No script, command or test checks the code in another way.
- It proves itself at its own bottom: `fixtures()` with one `FixtureCase` per idea, and a `test_` method only for what a fixture
  cannot say. A fixture keeps its faults.

## Writing a tool

- A tool extends `RefactorTool` in its category under `tools/refactoring/PHP/Tools`, is listed in `RefactorToolRegistry` and gives its
  `steps()`. A step changes the one shared `CodebaseTree`; the base checks the result and writes it once, at the end.
- It finds everything by walking the syntax tree. It never matches text, loads a project class or starts a program.
- Search `tools/refactoring/PHP/Support`, `tools/refactoring/PHP/Steps` and `tests/Architecture/Support` first. What a shared part lacks is added there.
- It never drops what it does not understand: it stops, or leaves the case and lists it.
- It is quick: seconds on the whole project. It proves itself with a `ToolFixtureCase` per idea; `record-tool-fixtures` writes the
  expected files, and you read them before you keep them.
- A tool that writes code extends `CodeGenerator`, and what it writes carries `#[Generated('<key>')]`. Never edit that by hand.

## PHPStan

PHPStan checks types, and nothing else. Write no PHPStan rule. Write an extension only when a doc comment cannot say the type, and
measure that it is needed and costs no time.

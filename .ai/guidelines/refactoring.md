# Refactoring goes through the refactoring tools

A rename, a move or any change that repeats across files is made by a tool in `tools/refactoring`, never by hand,
by search and replace, or by a one-off script. The tools read the syntax tree, so they change every reference and
nothing else.

- Run a tool first without `--apply` (or `--write`) and read the list it prints. Then run it again with `--apply`.
- Make every rename of a piece of work in one run, never one by one. Collect them first, then give them all to the
  one rename tool, `php tools/refactoring/rename.php --map=old:new,old2:new2,...`, without `--apply` first.
- After a tool runs, rerun the check that asked for the change, and the tests of the files it touched.
- When no tool does the job, or a tool refuses a case, extend the tool or add one beside it, with its fixture. Never
  finish the job by hand. A tool that cannot reach a file is the fault to fix.

## Which tool for which change

- **Any rename** of a class, method, property, constant, variable, TypeScript or Vue name: the one rename tool,
  `php tools/refactoring/rename.php --map=old:new,... [--type=] [--namespace=] [--path=] [--verb]`. Each old part is
  a word or a phrase of a name (`answered`, `answerMessage`), and every name holding it is renamed.
- **A class moved or merged** with every reference and its file: `php tools/refactoring/move.php`.
- **The keys that fill a Data class** after its property is renamed: `php tools/refactoring/rename-data-keys.php`.
- **A command's parameter order** and its callers: `php tools/refactoring/command-parameters.php --write`.
- **Inline arguments, ternaries, if conditions, nested closures** named as locals or private methods:
  `hoist-arguments.php`, `name-ternaries.php`, `name-if-conditions.php`, `name-closures.php`.
- **Long lines**: `break-long-calls.php`, `break-long-conditions.php`, `split-long-strings.php`.
- **Resolver scope constants**: `php tools/refactoring/resolver-scopes.php --apply app/Resolvers domain/*/src/Resolvers`.
- **Spatie value class bases**: `php tools/refactoring/data-bases.php --apply`. **Bus forms**:
  `php tools/refactoring/interacts-with-bus.php --apply`. **Named constructors**:
  `php tools/refactoring/constructor-always-makes.php --apply`.
- **Guideline code blocks**: `php tools/refactoring/guideline-code.php`, which `composer lint` runs.

Each tool's first doc comment says what it does and which flags it takes: read it before you run the tool.

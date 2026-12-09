# Refactoring goes through the refactoring tools

A rename, a move or any change that repeats across files is made by a tool in `tools/refactoring`, never by hand,
by search and replace, or by a one-off script. The tools read the syntax tree, so they change every reference and
nothing else.

- Run a tool first without `--apply` (or `--write`) and read the list it prints. Then run it again with `--apply`.
- After a tool runs, rerun the check that asked for the change, and the tests of the files it touched.
- When no tool does the job, or a tool refuses a case, extend the tool or add one beside it, with its fixture. Never
  finish the job by hand. A tool that cannot reach a file is the fault to fix.

## Which tool for which change

- **A word in names** (a class, method, property, variable, TypeScript or Vue name):
  `php tools/refactoring/name-faults.php rename <word> <new word> [--type=] [--namespace=] [--path=] [--verb]`.
- **A class moved, renamed or merged** with every reference and its file: `php tools/refactoring/move.php`.
- **One member or variable**: `php tools/refactoring/rename-member.php`. **Identifiers by token across folders**:
  `php tools/refactoring/rename-identifiers.php`.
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

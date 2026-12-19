# Refactoring goes through the refactoring tools

A rename, a move or any change that repeats across files is made by a tool run through `php tools/refactor`, never
by hand, by search and replace, or by a one-off script. A tool works on the syntax tree, so it changes every reference
and nothing else.

## A tool reads and changes the syntax tree, nothing else

A change of the code is never made with a text script, sed, a Python snippet or a regex, and a
tool never decides anything by matching text.

- A tool finds what it changes by walking the syntax tree: each node knows its parent, a call resolves to the method it
  reaches (`CallTargetReader`, `MethodCallIndex`), a type to what it extends and implements (`TypeFamilyIndex`), a
  value to its declared type (`TreeTypeReader`). A doc comment is read with its parser (`DocumentationComment`), never
  with a regex.
- No `preg_match`, `preg_replace`, `str_contains` or other matching on code or names inside a tool, a step or a
  support class: a name, a type and a call are nodes, compared as nodes.
- A value is followed through the tree from where it starts: the parameter it fills, the property it is given, the
  method that returns it and every caller and every method of that method's family, to every place that reads it. A
  tool that stops where the value goes on is extended to follow it, never finished by hand.
- What the tree cannot tell, the tool lists for a person with the place where it stopped; it never guesses.

## Running a tool

- `php tools/refactor <tool> [<tool>...] [--in=<folder>,...]` shows each change as a diff and writes nothing. Read it,
  then run the same line with `--apply`. `--check` shows the diffs and exits with 1 when a file would change, for
  `composer lint:check`.
- Several tools in one line run one after another on one tree, each seeing what the one before changed, and the
  files are written once at the end.
- A tool that takes arguments gets the words after its name, its own `--name=value` options and the lines of each
  `--list=<file>`.
- Make every rename of a piece of work in one run: collect them first, then give them all to
  `php tools/refactor rename --map=old:new,old2:new2,...`.
- A tool that moves or deletes a file also deletes each folder that is empty after it. Do the same after a move by hand.
- After a tool runs, rerun the rule that asked for the change and the tests of the files it touched.
- When no tool does the job, or a tool refuses a case, extend the tool or add one beside it. Never finish the job by
  hand.

## How a tool is built

- A tool is a `final` class in its category folder under `tools/refactoring/PHP/Tools` (such as `CodeStyle` or `Models`) that extends `RefactorTool` and lists its work in
  `steps()`, registered by its kebab name in `RefactorToolRegistry::ALL`. A tool that takes arguments implements
  `ArgumentReceiver`.
- A step is a closure (a method of the tool), a `RefactorStep` object, or a step's class. A tree operation more than
  one tool needs is a `RefactorStep` class in `tools/refactoring/PHP/Steps`, built with its settings:
  `new MoveClassesStep($moves, $root)`, `new RenameMembersStep($renames, $with, $root)`.
- A step works only on the tree it is handed: `$tree->files()`, `nodesOf()`, `classDeclaration()`, and on each file
  `import()`, `replace()`, `rewriteText()`, `delete()`, `$tree->textFile($path)` for a file that is not PHP. The tree
  decides the scope: a tool never filters by folder and never reads the project root itself.
- The base parses each file once, commits after each step, checks every changed PHP file still parses and writes
  once at the end. A tool never parses, reads or writes a file, never commits and never runs a process:
  `RefactorToolValidator` and `PureValidatorValidator` fail on one that does. No tool, step or support class runs PHPStan,
  node or any other program: what the tree cannot tell is left for a person.
- A tool that writes code extends `CodeGenerator`: its `key()` names its output, every class it writes carries
  `#[Generated('<key>')]`, and its `writeGenerated` step writes what `generate()` gives and deletes every other file
  with its key, so a moved or removed source leaves nothing behind (`relation-api` is `model-api`, `scope-stubs`).
  `GeneratedCodeValidator` fails on a class written "do not edit by hand" without the attribute, or a key no
  generator writes.
- `rewriteText()` replaces a file's code with text, for a change of layout the tree cannot print; no later step may
  change that file's tree.

## A tool reuses what the tools already have

A tool that walks the tree its own way, slower and with its own faults, while a shared part
already does the job, is a fault.

- Before a tool reads anything beyond the node in hand, find the shared part that reads it, and use it. Search
  `tools/refactoring/PHP/Support`, `tools/refactoring/PHP/Steps` and `tests/Architecture/Support` first: the tree's own
  reads (`files()`, `nodesOf()`, `classDeclaration()`, `methodOf()`), `TypeFamilyIndex` for what a type extends,
  implements or uses, `CallTargetReader` for the method a call reaches, `RenameMembersStep` for a member's whole family
  and every place that names it.
- What a shared part lacks is added to it, never written again inside one tool. A walk or an index that lives private
  in one step and that a second tool needs moves to `Support` first, and both use it.
- An index is built once per run, from the whole tree, and read by key: never a loop over every class or file for each
  node, and never a parent chain walked again for each question.
- A tool never loads a project class (no reflection, no `class_exists`): it reads the tree, so it still runs while a
  class it changed does not load yet.
- A tool is quick: its run on the whole project takes seconds. Time it on the project without `--apply` before the run
  that writes, and make a slow one fast before it writes anything.
- A change of a method's parameters goes to the method's whole family and every call it has; a call a tool cannot
  attribute to the method for sure is left and listed, never guessed.

## A rule names the tool that fixes it

- A rule whose fault a tool can fix says so in its message: `Move them all with php tools/refactor place-classes
  --apply`.
- Its test proves it: `findingsAfterTool(new XTool(), XValidator::class, [fixture])` runs the tool on the fixture
  without writing and returns what the rule still finds, `[]` or exactly the cases the tool leaves for a person.

## Which tool for which change

- **Any rename** of a class, method, property, constant, variable, TypeScript or Vue name: `rename`
  (`--map=old:new,... [--type=] [--namespace=] [--path=] [--verb]`). Members alone: `rename-member`. A renamed scope
  follows its calls through a query, a relation or a builder of its model, and a renamed parameter its named arguments
  in a new, an attribute and a call tied by type; a call neither can tie is listed for a hand fix.
- **A class moved** with every reference and its file, one by one or a whole namespace: `move-classes <Old> <New>`.
  Classes to where their users meet: `place-classes`. Core classes one domain uses: `core-classes-into-their-domains`.
- **An interface for a class other modules inject**: `extract-contracts <Class> <Contract>`; the interface exists already:
  `contract-types <Class> <Contract>`.
- **The keys that fill a Data class** after its property is renamed: `rename-data-keys`.
- **A command's parameter order** and its callers: `command-parameters`. A call's arguments: `reorder-call-arguments`.
- **Inline arguments, ternaries, if conditions, nested closures** named as locals or private methods:
  `hoist-arguments`, `name-ternaries`, `name-if-conditions`, `name-closures`, `inline-if-conditions`.
- **Long lines**: `break-long-calls`, `break-long-conditions`, `split-long-strings`.
- **Models and values**: `constructors-always-make`, `data-bases`, `trailing-nulls`, `null-options`.
- **Names and tests**: `shared-prefix-names`, `test-names-after-subjects`, `typed-test-attributes`, `name-words` (prints
  the words in use).
- **Dead code**: `remove-dead-classes`. **Frontend files moved**: `move-frontend`.
- **Markup that stands in several places** made one component: `extract-components [<folder or Vue file>...]`. What
  differs becomes typed props, events and slots, every place uses the component, and the imports follow. Run it without
  `--apply` first: it prints each component with its name and what it is given, and each group it leaves with the reason.
  Better names come from `--list=<file>`, with `<file>:<line> <Name>` on each line. Write the test of each new component,
  and run the type check: a value that may be missing needs an optional prop.
- **A component with many looks** made one component per look: `split-component <Component> <prop> <value>=<path>...
  default=<path>` replaces every use; a look that is worked out is left.
- **Templates that nest too deep**: `flat-templates`. What a piece reads becomes props, what it calls becomes events, what
  it changes becomes a model, and a constant or function only it uses goes along. Run it without `--apply` first. A
  `--list=<file>` gives each piece its name and the sentence of its doc comment (`<file>:<line> <Name> <sentence>`) and a
  type the code does not write (`<file> <name>: <type>`). What it leaves, such as a value of a form, is moved by hand.
- **Guideline code blocks**: `guideline-code`, which `composer lint` runs. **Screen texts**: `accept-screen-texts`.

Each tool's first doc comment says what it does and which arguments it takes: read it before you run the tool.

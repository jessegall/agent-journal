# Code layout the tools keep

- Every method has a doc comment. A method of the project's own says in one line what it does or gives back; a method
  that implements a project contract inherits the contract's line, and one that implements a vendor's method needs only
  its doc comment, tags included. Test methods and constructors are left out. `MethodDescriptionValidator` lists each
  method that lacks one.
- A statement that yields has a blank line above and below it; one-line yields that follow each other may stand together (`YieldSpacingValidator`, `php tools/refactor yield-blank-lines --apply`).
- A method parameter its body never reads goes, with its argument at every call; an inherited signature, a listener's handle and a state's hook keep theirs (`UnusedParameterValidator`, `php tools/refactor remove-unused-parameters --apply`).
- A returned array is written one item per line. The project's `ArrayLinesFixer` does it:
  `vendor/bin/php-cs-fixer fix --config=tools/code-style/php-cs-fixer.php --path-mode=intersection <paths>`.
- A doc comment that carries tags (`@param`, `@template`, `@phpstan-assert`) also states its `@return`
  (`ReturnTagValidator`, `php tools/refactor return-tags --apply`). Pint keeps a `@return` that repeats the native type.
- Model docs are generated: `composer models:docs` writes each model's doc block from scratch (ide-helper with `--reset`
  and the hooks in `tools/model-docs`) and the scopes stub file. State a column type the generator cannot know with an
  `@column <name> <type>` line in the model's `casts()` doc comment, and declare a count a scope selects as an integer
  cast. After changing a model, a scope or a name, run `composer models:docs` and `composer ide:helpers`.
- A class is imported under its own name. Two classes of one name are told apart by importing their namespaces
  (`use App\Drivers\Claude;` and `Claude\TerminalDriver`), never by an alias (`ImportAliasValidator`,
  `php tools/refactor namespace-imports --apply`).

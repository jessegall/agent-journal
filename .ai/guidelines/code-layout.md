# Code layout the tools keep

- Every method has a doc comment. A method of the project's own says in one line what it does or gives back; a method
  that fills in a contract, the project's or a vendor's, needs none. Test methods and constructors are left out.
  `MethodDescriptionValidator` lists each method that lacks one.
- A class whose methods all fill in contracts needs no doc comment on any of them. Once one method of a class has one, for a
  tag or a sentence, every other gets one too, constructors and tests left out: `{@inheritDoc}` where it fills in a contract, or only its return type. Where
  all methods fill in a contract, a lone doc comment that adds no tag goes (`MixedDocumentationValidator`,
  `php tools/refactor doc-blocks --apply`).
- Once anything in a class has a doc comment, the class itself or any member, every constant of the class has one too,
  saying what it holds (`ConstantDocumentationValidator`, `php tools/refactor constant-doc-blocks --apply`, which writes one
  from the name for a person to sharpen).
- A method that overrides a method of a parent class, or fills in one of an interface, carries `#[Override]`, so PHP
  refuses the class once that method is gone or renamed. Constructors and private methods are left out
  (`OverrideAttributeValidator`, `php tools/refactor override-attributes --apply`).
- A model's methods stand in sections, in this order: Accessors, Constructors, Mutations, Relations, Predicates,
  Getters, Asserts, Internals, Scopes; a static method that is no constructor stands in the section its kind names. Each method stands in the section its kind names: a public method
  that answers yes or no is a predicate, one that changes the record a mutation, a private one an internal
  (`ModelSectionValidator`, `php tools/refactor model-sections --apply`).
- A blank line stands between two statements that do not belong together. They belong together when both set something on
  one object, both make a local, both yield, both call methods of one verb (`singleton` and `singleton`, `assertSame` and
  `assertTrue`), or stand in a run of three or more different calls on one object. A statement over several lines, a block
  and a return always stand apart (`StatementSpacingValidator`, `php tools/refactor statement-spacing --apply`).
- A method parameter its body never reads goes, with its argument at every call; an inherited signature, a listener's handle and a state's hook keep theirs. A parameter of an abstract or interface method that no implementation reads goes from the whole family, and a method handed on as a callable keeps its signature (`UnusedParameterValidator`, `php tools/refactor remove-unused-parameters --apply`).
- A returned or yielded array opens one item per line at every level, even with one item; any other array of two or
  more items that share a line goes one to a line, and an argument that fits its line once joined stands on one line. In a
  call or an array whose values stand on lines of their own, an array that is such a value opens too, also with one item
  (`ArrayLineValidator`, `php tools/refactor array-lines --apply`).
- A returned or yielded call stands on one line when the whole statement fits in 120 characters and no call in it takes
  more than five arguments; else its arguments go one per line. A chain over several lines and a call with an array, a
  closure or a comment keep their layout (`ReturnedCallLayoutValidator`, `php tools/refactor returned-calls --apply`).
- A language file is one flat list: every key written out in full with dots, in segments by the first part of the key, each
  under its divider with a blank line above and below it, and every text on one line however long
  (`LanguageFileValidator`, `php tools/refactor language-files --apply`). Config and language files have no limit to the
  length of a line.
- A divider that opens a section of a class is written `// ----------[ Grammar ]----------`, with one word, or two where
  one does not say it, never a sentence. It has a blank line above and below it, also as the first thing in a class, and stands
  only in a class with two or more; the Tests divider of a rule or a tool may stand alone (`SectionDividerValidator`,
  `php tools/refactor section-dividers --apply`).
- The code style the project keeps beyond Pint is a set of rules with their tools, run by `composer lint`: typed
  constants, attribute order, standalone attributes, ternary returns, model sections, blank lines between statements, and
  array lines. No php-cs-fixer.
- A doc comment that carries tags (`@param`, `@template`, `@phpstan-assert`) also states its `@return`
  (`ReturnTagValidator`, `php tools/refactor return-tags --apply`), and names every parameter of its method with an
  `@param` line, in the parameters' order (`ParameterTagValidator`, `php tools/refactor parameter-tags --apply`). Pint keeps a `@return` that repeats the native type.
- Model docs are generated: `composer models:docs` writes each model's doc block from scratch (ide-helper with `--reset`
  and the hooks in `tools/model-docs`) and the scopes stub file (`php tools/refactor scope-stubs --apply`). State a column type the generator cannot know with an
  `@column <name> <type>` line in the model's `casts()` doc comment, and declare a count a scope selects as an integer
  cast. After changing a model, a scope or a name, run `composer models:docs` and `composer ide:helpers`.
- A class is imported under its own name. Two classes of one name are told apart by importing their namespaces
  (`use App\Drivers\Claude;` and `Claude\TerminalDriver`), never by an alias (`ImportAliasValidator`,
  `php tools/refactor namespace-imports --apply`).

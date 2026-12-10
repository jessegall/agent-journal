# Code layout the tools keep

- Every method has a doc comment. A method of the project's own says in one line what it does or gives back; a method
  that implements a project contract inherits the contract's line, and one that implements a vendor's method needs only
  its doc comment, tags included. Test methods and constructors are left out. `MethodDescriptionValidator` lists each
  method that lacks one.
- A returned array is written one item per line. The project's `ArrayLinesFixer` does it:
  `vendor/bin/php-cs-fixer fix --config=tools/code-style/php-cs-fixer.php --path-mode=intersection <paths>`.

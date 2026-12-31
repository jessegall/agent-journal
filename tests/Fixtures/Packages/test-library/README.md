# Journal Test Library

An extension of two domains: Shelves, and Loans, which needs Shelves. The journal's own tests read and check it.

Start with [Split an extension into domains](../../../../docs/extension-development/split-into-domains.md).

| To see how | Look at |
|---|---|
| an extension names its domains | `src/TestLibraryExtension.php` |
| a lower domain asks a higher one in the same step | `domain/Shelves/src/Contracts/ShelfOpening.php`, `domain/Loans/src/LedgerOnShelfOpening.php` |
| rows stand under the rows of another domain in the menu | `domain/Loans/src/Http/LoanNavigationExtension.php` |
| a value that comes with its message, and a walk the browser draws | `domain/Loans/src/Broadcasts/BookCarryShown.php`, [Live messages](../../../../docs/extension-development/live-messages.md) |
| a typed read for a supplied viewer | `domain/Shelves/src/Http/ShelfNavigationReader.php` |

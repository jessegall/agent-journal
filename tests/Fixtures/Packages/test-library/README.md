# Journal Test Library

An extension of two domains: Shelves, and Loans, which needs Shelves. The journal's own tests read and check it.

Start with [Split an extension into domains](../../../../docs/extension-development/split-into-domains.md).

| To see how | Look at |
|---|---|
| an extension names its domains | `src/TestLibraryExtension.php` |
| a lower domain asks a higher one in the same step | `domain/Shelves/src/Contracts/ShelfOpening.php`, `domain/Loans/src/LedgerOnShelfOpening.php` |
| rows stand under the rows of another domain in the menu | `domain/Loans/src/Http/LoanNavigationExtension.php` |
| a value that comes with its message, and a walk the browser draws | `domain/Loans/src/Broadcasts/BookCarryShown.php`, [Live messages](../../../../docs/extension-development/live-messages.md) |
| a kind of goal beside tasks: what agents hold, what they are offered, who qualifies, taking it back | `domain/Loans/src/Support/LoanGoalSource.php` |
| a state that holds an agent to a goal when it wants to stop, and the root that wakes it | `domain/Loans/src/States/LoanGoalState.php`, `domain/Loans/src/States/LoansRootState.php` |
| a goal that is taken while its new agent still starts, with a brief that pauses with it | `domain/Loans/src/Commands/StartForLoan/StartForLoanHandler.php`, `domain/Loans/src/Support/LoanBrief.php` |
| a typed read for a supplied viewer | `domain/Shelves/src/Http/ShelfNavigationBuilder.php` |
| how much an agent does before a loan | `domain/Loans/src/Support/LoanPositionWriter.php` |

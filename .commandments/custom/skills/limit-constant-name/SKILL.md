---
name: commandments-limit-constant-name
description: Naming a constant that holds a maximum or a minimum, such as the most characters a title holds, or writing that number out in a constant. Read this before you declare one.
---

# A limit constant says limit

A constant that holds the most, the longest or the fewest of something is a limit, and its name says so: it ends
in `LIMIT` (or `MAX`, `MINIMUM` where that reads better).

```php
// Before
/** The most characters a task's title holds. */
public const int TITLE_CHARACTERS = 120;

// After
/** The most characters a task's title holds. */
public const int TITLE_CHARACTER_LIMIT = 120;
```

Rename with the rename tools, so every caller and test follows.

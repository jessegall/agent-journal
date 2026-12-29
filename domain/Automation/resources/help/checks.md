---
position: 1120
---
# Checks

A check is a command the journal runs for you. When it fails, the automation starts.

## Write a check

It runs in the folder of a project. Exit code 0 is a pass, any other code is a failure.

```sh .NET
dotnet test --filter Orders
```

```sh Node.js
npm test -- --workspace orders
```

```sh Java
mvn test -pl orders
```

```sh Python
pytest tests/orders
```

```sh Go
go test ./orders/...
```

```sh PHP
php artisan test --filter=Orders
```

> [!NOTE]
> A check gets {{ automations.check_seconds }} seconds. If a command needs longer, ask an agent to run it as a process.

## Choose how often

| Every | For example |
|---|---|
| 5 min | is the site up |
| 30 min | do the tests on main pass |
| 1 day | are there package updates |
| Manual | only when you choose Run check |

## Give the agent the output

Write `{output}` in the message. The journal replaces it with the exit code and the last {{ automations.check_output }} characters of the command's output.

```text Message
The order tests on main fail. Find out why.

{output}
```

## After a failure

The automation runs when the check first fails. It runs again only after the check has passed in between.

## Checks written by agents

An agent can write a check too. You get a plain description of what the command does, and it runs only after you allow it.

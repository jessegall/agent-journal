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
> A check gets {{ automations.check_seconds }} seconds. For more, let an agent start a process.

## Choose how often

| Every | For example |
|---|---|
| 5 min | does the site answer |
| 30 min | do the tests on main pass |
| 1 day | are there updates for packages |
| By hand | only when you choose Run check |

## Give the agent the output

Write `{output}` in the message. The journal puts the last {{ automations.check_output }} characters of the command there, and the exit code.

```text Message
The order tests on main fail. Find out why.

{output}
```

## After a failure

It runs once, when the check first fails. It can run again after the check has passed.

## A check of an agent

An agent can write a check too. You read what the command does in plain words, and it runs only when you allow it.

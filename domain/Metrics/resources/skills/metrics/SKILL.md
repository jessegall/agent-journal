---
name: Metrics
description: "Read before you keep numbers over time, or draw a chart of numbers that are kept: visitors, queries, orders."
---

```
metrics_store {"metric":"Visitors","value":98}
metrics_store {"metric":"Queries","points":[{"value":141514,"labels":{"update":45}},{"value":143258,"labels":{"update":46}}]}
metrics_read {"metric":"Queries","x":"update"}
```

- One name for one thing that is counted, in the words people use for it. Add the next number under the same name.
- What tells numbers apart goes in `labels`: `{"update":46,"variant":"plain"}`. Without `at` a number gets the time it is saved.
- Sent twice with the same `at` and labels, it is saved once. Lost the answer? Read before you send without `at` again.
- A chart: paste the `chart` block that `metrics_read` gives, as it stands. `split` makes a line for each value of a label.
- A sum or a mean: `metrics_read` with `show`. Do not add the numbers up yourself.
- A wrong number: read it, then `metrics_store` with `replace` (its point), `version` and `value`. Delete with `metrics_delete`.
- Find a metric with `search {"type":"metric","words":"quer","owner":"all"}`.
- Store numbers only: no names of people, no order numbers, no keys.

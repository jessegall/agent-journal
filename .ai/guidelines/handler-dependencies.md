# What a command handler may use

A class a command handler uses is idempotent: given the same input it always gives the same output, and nothing else
it does changes what the command reads, decides or writes. Its only other effect may be on the outside: an HTTP
request, a file, Docker or a program.

- **Deterministic**: it works out its answer from the values the handler hands it. It reads no records, keeps no state
  and changes no records. A validator, a calculator, a formatter or a parser is such a class.
- **On the outside**: it acts on the world with what the handler gives it, such as an HTTP request, a file or a Docker
  command, and hands back what the outside answered.
- It never receives a model, only values, Data and the model's resource. The handler finds the models and calls them;
  every change is a model's own method.

`tests/Machinery/Architecture/HandlerDependenciesTest.php` follows every method a handler calls on a class it uses and
fails on one that reads or changes records, dispatches anything, keeps state past the call or takes a model.

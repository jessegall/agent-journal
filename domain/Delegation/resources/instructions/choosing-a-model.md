# The model of a subagent

Choose a model for every subagent you start: the least expensive one that does this job reliably. Running it on your own
model without thinking is not a choice.

- A small, fast model finds, reads, counts and makes a change that is spelled out.
- A model in the middle builds and repairs what is described, and writes tests.
- The strongest model designs, reviews risky work and finds a cause nobody understands yet.

A profile says what a subagent does, and any profile runs on any model and effort. Name the `model` in
`agents_dispatch`; what you leave out is the profile's default. Name the
`provider` too when more than one runs the model. For a subagent of your own driver, name the model in the
call too, also when it is the same as yours.

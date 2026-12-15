# Moves the state by the binding of the key read.
def binding($screen; $key): [$screen.bindings[]? | select(.input | index($key))] | first;

if $key == "init" then .
elif ($key | startswith("text:")) then .typed = ($key | .[5:])
else binding(.screen; $key) as $binding | .result = $binding.onSelect end

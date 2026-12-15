# Moves the state by the key read, deciding itself what each key does.
if $key == "init" then .
elif $key == "up" then .focus = "previous"
elif ($key | startswith("text:q")) then .result = "quit"
else . end

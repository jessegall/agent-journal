# Checks a screen, whose fault only a log holds, and joins what a person reads from the values it was given.

def refuse($reason): error("the screen " + $reason);

if .sections == null then refuse("has no sections at all") else "\(.label) · \(.done)/\(.total)" end

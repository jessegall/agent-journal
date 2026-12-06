"""One-off: `$x = <expr>->getOrElse(null);` then `if ($x === null || <rest>) { <exit> }` becomes an Option guard plus `if (<rest>)`."""
import re, sys
apply = '--apply' in sys.argv
files = [f for f in sys.argv[1:] if f != '--apply']
pattern = re.compile(
    r"(?P<indent>[ ]+)\$(?P<var>\w+) = (?P<expr>[^;]*?)->getOrElse\(null\);\n"
    r"\n"
    r"(?P=indent)if \(\$(?P=var) === null \|\| (?P<rest>[^\n]+)\) \{\n"
    r"(?P<body>(?P=indent)    (?:return\b|continue;|break;|throw\b)[^\n]*\n)"
    r"(?P=indent)\}\n"
)
total = 0
for f in files:
    s = open(f).read()
    m = pattern.search(s)
    if not m or '??' in m.group('expr'):
        continue
    i = m.group('indent')
    holder = '$found' if '$found' not in s else '$found' + m.group('var')[0].upper() + m.group('var')[1:]
    new = (f"{i}{holder} = {m.group('expr')};\n\n{i}if ({holder}->isEmpty()) {{\n{m.group('body')}{i}}}\n\n"
           f"{i}${m.group('var')} = {holder}->get();\n\n{i}if ({m.group('rest')}) {{\n{m.group('body')}{i}}}\n")
    s2 = s[:m.start()] + new + s[m.end():]
    total += 1
    print(f)
    if apply:
        open(f, 'w').write(s2)
print('total', total)

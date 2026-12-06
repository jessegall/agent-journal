"""One-off: turns `$x = <expr>->getOrElse(null);` followed by `if ($x === null) { <exit> }` into an Option guard."""
import re, sys
apply = '--apply' in sys.argv
files = [f for f in sys.argv[1:] if f != '--apply']
pattern = re.compile(
    r"(?P<indent>[ ]+)\$(?P<var>\w+) = (?P<expr>[^;]*?)->getOrElse\(null\);\n"
    r"\n"
    r"(?P=indent)if \(\$(?P=var) === null\) \{\n"
    r"(?P<body>(?:(?P=indent)    [^\n]*\n|\n)+?)"
    r"(?P=indent)\}\n"
)
total = 0
for f in files:
    s = open(f).read()
    def fix(m):
        global total
        body_lines = m.group('body').strip().splitlines()
        if not re.match(r"\s*(return\b|continue;|break;|throw\b)", body_lines[-1]):
            return m.group(0)
        total += 1
        i = m.group('indent')
        holder = '$found' if '$found' not in s else '$found' + m.group('var')[0].upper() + m.group('var')[1:]
        return (f"{i}{holder} = {m.group('expr')};\n\n{i}if ({holder}->isEmpty()) {{\n{m.group('body')}{i}}}\n\n"
                f"{i}${m.group('var')} = {holder}->get();\n")
    new = pattern.sub(fix, s, count=1)
    if new != s:
        print(f)
        if apply:
            open(f, 'w').write(new)
print('total', total)

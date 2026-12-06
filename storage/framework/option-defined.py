"""One-off: turns `$x = <expr>->getOrElse(null);` followed by `if ($x !== null) { body }` into an isDefined block."""
import re, sys
apply = '--apply' in sys.argv
files = [f for f in sys.argv[1:] if f != '--apply']
pattern = re.compile(
    r"(?P<indent>[ ]+)\$(?P<var>\w+) = (?P<expr>[^;]*?)->getOrElse\(null\);\n"
    r"\n"
    r"(?P=indent)if \(\$(?P=var) !== null\) \{\n"
    r"(?P<body>(?:(?P=indent)    [^\n]*\n|\n)+?)"
    r"(?P=indent)\}\n"
)
total = 0
for f in files:
    s = open(f).read()
    out = s
    for m in pattern.finditer(s):
        if '??' in m.group('expr') or '$found' in s:
            continue
        rest = s[m.end():]
        nxt = re.search(r"\n    (public|private|protected) ", rest)
        method_rest = rest[:nxt.start()] if nxt else rest
        if re.search(r"\$" + m.group('var') + r"\b", method_rest):
            continue
        i = m.group('indent')
        new = (f"{i}$found = {m.group('expr')};\n\n{i}if ($found->isDefined()) {{\n"
               f"{i}    ${m.group('var')} = $found->get();\n{m.group('body')}{i}}}\n")
        out = out.replace(m.group(0), new, 1)
        total += 1
        break
    if out != s:
        print(f)
        if apply:
            open(f, 'w').write(out)
print('total', total)

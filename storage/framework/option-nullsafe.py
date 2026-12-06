"""One-off: `$x = $this->fooResolver-><expr>->getOrElse(null);` followed by `$x?->call();` becomes forAll on the Option."""
import re, sys
apply = '--apply' in sys.argv
files = [f for f in sys.argv[1:] if f != '--apply']
pattern = re.compile(
    r"(?P<indent>[ ]+)\$(?P<var>\w+) = (?P<expr>(?:\$this->(?P<prop>\w+)Resolver|(?P<cls>[A-Z]\w+)Resolver::)[^;]*?)->getOrElse\(null\);\n"
    r"(?P=indent)\$(?P=var)\?->(?P<call>\w+)\(\);\n"
)
total = 0
for f in files:
    s = open(f).read()
    def fix(m):
        global total
        model = m.group('cls') or (m.group('prop')[0].upper() + m.group('prop')[1:])
        total += 1
        i = m.group('indent'); v = m.group('var')
        return f"{i}${v} = {m.group('expr')};\n{i}${v}->forAll(static fn ({model} $held) => $held->{m.group('call')}());\n"
    new = pattern.sub(fix, s)
    if new != s:
        print(f)
        if apply:
            open(f, 'w').write(new)
print('total', total)

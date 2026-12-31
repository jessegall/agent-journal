# What to press on a screen the driver's table answers: `enter` on the chosen line, `down` to get there, nothing else.
# A menu is known by how much of what it asks stands on the screen, words that only it has counting far more; the likest
# one must be clearly ahead of the next, and so must the answer. A screen holding a `never` phrase is left to the user.
#   jq -Rrs --slurpfile table screens/claude.json -f screen-answer.jq

# Small letters and no marks; a word with a digit, an address or a path is left out.
def words:
    ascii_downcase | [splits("\\s+") | select(test("[0-9@/\\\\]") | not)] | join(" ")
    | [splits("[^a-z]+") | select(. != "")];

def likeness($wanted; $line):
    ([$line[] | select(IN($wanted[]))] | unique | length) as $shared
    | if $shared == 0 then 0 else 2 * $shared / (($wanted | unique | length) + ($line | unique | length)) end;

# The best of the scored entries when it reaches the floor and leads the next by the margin, or nothing.
def clear_winner($floor; $margin):
    sort_by(-.score) | select(length > 0 and .[0].score >= $floor and (length == 1 or .[0].score - .[1].score >= $margin))
    | .[0];

$table[0] as $known
| [split("\n")[] | select(. != "")] as $lines
| ($lines | (map(test("▔▔▔")) | rindex(true)) as $rule | if $rule == null then . else .[$rule + 1:] end) as $shown
# A list that asks to select is a question of the program itself, which only its user answers.
| select($shown | length > 1 and (last | test("enter (to )?(confirm|continue)|press enter"; "i")))
| ($shown | join(" ") | words) as $seen
| (" " + ($seen | join(" ")) + " ") as $text
| select(all($known.never[]; . as $phrase | $text | contains(" " + $phrase + " ") | not))
| [$known.dialogs[] | select(.asks) | {choose: (.choose | words), asked: (.asks | words | unique)}] as $menus
| (reduce $menus[].asked[] as $word ({}; .[$word] += 1)) as $counts
| def weight: . as $word | 1 / ($counts[$word] | . * . * .);
[$menus[] | . + {score: ((([.asked[] | select(IN($seen[])) | weight] | add) // 0) / ([.asked[] | weight] | add))}]
| clear_winner(0.8; 0.15) as $menu
| [$shown[:-1][] | {marked: test("^(❯|›)"), words: (sub("^(❯|›) *"; "") | words)}
    | . + {score: likeness($menu.choose; .words)}]
| (clear_winner(0.7; 0.2)) as $answer
| (map(select(.marked)) | last) as $at
| if $at == null then empty elif $at.words == $answer.words then "enter" else "down" end

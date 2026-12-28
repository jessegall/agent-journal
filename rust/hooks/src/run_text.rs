//! What of a line runs, the same as PHP reads it (Domain\Core\Agents\Support\RunText).

/// The line with an underscore for every text it only holds: a here document, a text in quotes and a comment.
pub fn run_text_of(source: &str) -> String {
    let mut text = String::with_capacity(source.len());
    let mut rest = source;

    while let Some(sign) = rest.chars().next() {
        let follows_space = text.ends_with(|sign: char| sign.is_ascii_whitespace());

        if let Some(after) = after_unrun(rest, sign, follows_space) {
            text.push('_');
            rest = after;
        } else {
            text.push(sign);
            rest = rest.split_at(sign.len_utf8()).1;
        }
    }

    text
}

/// What comes after the text that starts here and does not run; none when what starts here runs.
fn after_unrun(rest: &str, sign: char, follows_space: bool) -> Option<&str> {
    match sign {
        '<' => after_here_document(rest),
        '\'' => rest.strip_prefix(sign)?.split_once(sign).map(|(_, after)| after),
        '"' => after_double_quotes(rest.strip_prefix(sign)?),
        '#' if follows_space => Some(rest.find('\n').map_or("", |end| rest.split_at(end).1)),
        _ => None,
    }
}

/// What comes after the closing quote; none for a text that is never closed.
fn after_double_quotes(text: &str) -> Option<&str> {
    let mut signs = text.char_indices();

    while let Some((place, sign)) = signs.next() {
        match sign {
            '"' => return text.split_at(place).1.strip_prefix(sign),
            '\\' => _ = signs.next(),
            _ => {}
        }
    }

    None
}

/// What comes after the line that ends the here document; none for one that never ends.
fn after_here_document(rest: &str) -> Option<&str> {
    let opening = rest.strip_prefix("<<")?;
    let opening = opening.strip_prefix('-').unwrap_or(opening).trim_start();
    let quote = opening.chars().next().filter(|sign| matches!(sign, '\'' | '"'));
    let named = quote.and_then(|quote| opening.strip_prefix(quote)).unwrap_or(opening);
    let (name, after) = named.split_at(named.find(|sign| !is_word_sign(sign)).unwrap_or(named.len()));
    let mut text = quote.map_or(Some(after), |quote| after.strip_prefix(quote))?;

    if name.is_empty() {
        return None;
    }

    loop {
        text = text.split_once('\n')?.1;

        let line = text.split('\n').next()?;

        if line.trim_start() == name {
            return Some(text.split_at(line.len()).1);
        }
    }
}

/// Whether the sign can stand in a word.
pub fn is_word_sign(sign: char) -> bool {
    sign.is_ascii_alphanumeric() || sign == '_'
}

/// What stands before and after each place in the text where the word stands on its own.
pub fn places_of<'text>(text: &'text str, word: &'text str) -> impl Iterator<Item = (&'text str, &'text str)> {
    text.match_indices(word)
        .map(move |(start, _)| (text.split_at(start).0, text.split_at(start + word.len()).1))
        .filter(|(before, after)| !before.ends_with(is_word_sign) && !after.starts_with(is_word_sign))
}

/// Whether a command starts after this text, also as the first one of a branch or a round.
pub fn starts_command(before: &str, openers: &[&str]) -> bool {
    let read = before.trim_end();
    let space = before.split_at(read.len()).1;
    let follows_opener = || {
        !space.is_empty()
            && openers
                .iter()
                .any(|opener| read.strip_suffix(opener).is_some_and(|start| !start.ends_with(is_word_sign)))
    };

    read.is_empty() || space.contains('\n') || read.ends_with([';', '&', '|', '(', '{']) || follows_opener()
}

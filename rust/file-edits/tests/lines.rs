//! The lines that differ between two texts.

use file_edits::lines::{ChangedLines, LineType};

/// The lines as `diff -U 3` prints them.
fn printed(lines: &ChangedLines) -> String {
    lines.entries.iter().fold(String::new(), |mut text, line| {
        text.push(match line.r#type {
            LineType::Add => '+',
            LineType::Del => '-',
            LineType::Context => ' ',
        });
        text.push_str(&line.text);
        text.push('\n');
        text
    })
}

/// A text of this many numbered lines, in which the given line reads otherwise.
fn numbered(count: usize, changed: usize) -> String {
    (1..=count).map(|number| if number == changed { "other\n".to_owned() } else { format!("{number}\n") }).collect()
}

#[test]
fn a_changed_line_has_three_lines_around_it() {
    let lines = ChangedLines::between(&numbered(20, 0), &numbered(20, 10));

    assert_eq!((lines.added, lines.removed), (1, 1));
    assert_eq!(printed(&lines), " 7\n 8\n 9\n-10\n+other\n 11\n 12\n 13\n");
}

#[test]
fn a_new_file_only_adds_and_a_deleted_one_only_removes() {
    let made = ChangedLines::between("", "a\nb\n");
    let deleted = ChangedLines::between("a\nb\n", "");

    assert_eq!((made.added, made.removed, printed(&made)), (2, 0, "+a\n+b\n".to_owned()));
    assert_eq!((deleted.added, deleted.removed, printed(&deleted)), (0, 2, "-a\n-b\n".to_owned()));
}

#[test]
fn a_line_loses_its_end_also_the_one_of_windows() {
    let lines = ChangedLines::between("a\r\n", "a\r\nb");

    assert_eq!(printed(&lines), " a\n+b\n");
}

#[test]
fn a_large_change_counts_whole_and_shows_its_first_lines() {
    let lines = ChangedLines::between("", &numbered(2000, 0));

    assert_eq!(lines.added, 2000);
    assert_eq!(lines.entries.len(), 600);
}

#[test]
fn a_long_line_is_cut_between_two_characters() {
    let lines = ChangedLines::between("", &"é".repeat(1000));

    assert_eq!(lines.entries.iter().map(|line| line.text.chars().count()).collect::<Vec<_>>(), [400]);
}

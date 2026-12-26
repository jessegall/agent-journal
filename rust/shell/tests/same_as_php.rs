//! Every line in the file that `SHELL_READS` names reads as PHP read it, down to each argument and redirect.
//!
//! PHP writes that file, so this runs only when the variable is set. It goes once PHP reads no lines any more.

#![allow(clippy::indexing_slicing, reason = "a part that a JSON value does not have reads as null")]

use std::error::Error;
use std::{env, fs};

use serde_json::{Value, json};
use shell::{
    Actions, Argument, Dialect, Join, Outcome, Redirect, Rules, Segment, SegmentClassification, ShellLine, ValueType,
    WrappedLine, Wrapping, shape_of,
};

const RULES: &str = include_str!("../../../resources/shell/classification-rules.json");

#[test]
fn every_line_reads_as_php_read_it() -> Result<(), Box<dyn Error>> {
    let Ok(file) = env::var("SHELL_READS") else {
        return Ok(());
    };
    let rules = Rules::from_json(RULES)?;
    let mut differences = Vec::new();
    let mut count = 0;

    for wanted in fs::read_to_string(file)?.lines() {
        let wanted: Value = serde_json::from_str(wanted)?;
        let source = wanted["source"].as_str().ok_or("a line without a source")?;
        let found = read_of(&rules, source, wanted["dialect"].as_str().unwrap_or_default());

        if found != wanted {
            differences.push(difference_of(&wanted, &found));
        }

        count += 1;
    }

    println!("{count} lines compared, {} differ", differences.len());
    differences.sort_by_key(String::len);
    let shown = differences.iter().take(25).cloned().collect::<Vec<_>>().join("\n\n");

    assert!(count > 0, "the file holds no line");
    assert!(differences.is_empty(), "{} of {count} differ:\n{shown}", differences.len());

    Ok(())
}

/// The parts in which two reads differ, with the line.
fn difference_of(wanted: &Value, found: &Value) -> String {
    let parts = ["outcome", "position", "single", "segments", "comp", "does", "shapes", "wrapped", "literal", "tokens"]
        .into_iter()
        .filter(|part| wanted[part] != found[part]);
    let parts: Vec<_> =
        parts.map(|part| first_difference(part, &wanted[part].to_string(), &found[part].to_string())).collect();

    format!("{} {}\n{}", wanted["dialect"], wanted["source"], parts.join("\n"))
}

/// The place where two texts start to differ, with a little around it.
fn first_difference(part: &str, wanted: &str, found: &str) -> String {
    let same = wanted.chars().zip(found.chars()).take_while(|(wanted, found)| wanted == found).count();
    let around = |text: &str| text.chars().skip(same.saturating_sub(60)).take(160).collect::<String>();

    format!("  {part}: php  {}\n  {part}: rust {}", around(wanted), around(found))
}

/// What the reader makes of a line, in the form in which PHP writes it.
fn read_of(rules: &Rules, source: &str, dialect: &str) -> Value {
    let line = ShellLine::read(
        source,
        match dialect {
            "zsh" => Dialect::Zsh,
            "sh" => Dialect::Sh,
            _ => Dialect::Bash,
        },
    );

    let does = rules.classify(&line);

    json!({
        "does": {
            "known": does.is_known(),
            "actions": names_of(does.actions()),
            "reads": does.is_read_only(),
            "segments": does.segments.iter().map(classification_of).collect::<Vec<_>>(),
        },
        "shapes": line.segments.iter().map(shape_in).collect::<Vec<_>>(),
        "wrapped": wrapped_of(&wrap(&line, true)),
        "literal": wrapped_of(&wrap(&line, false)),
        "tokens": WRAPPING.unfilled_tokens_of(&line),
        "source": source,
        "dialect": dialect,
        "outcome": match line.outcome {
            Outcome::Complete => "complete",
            Outcome::Unsupported => "unsupported",
            Outcome::Invalid => "invalid",
            Outcome::LimitExceeded => "limit_exceeded",
        },
        "position": line.refusal.map(|refusal| refusal.position),
        "single": ShellLine::is_single_command(source),
        "segments": line.segments.iter().map(segment_of).collect::<Vec<_>>(),
        "comp": line.compound_redirects.iter().map(redirect_of).collect::<Vec<_>>(),
    })
}

fn segment_of(segment: &Segment<'_>) -> Value {
    json!({
        "s": segment.span.start,
        "e": segment.span.end,
        "join": match segment.join {
            Join::And => "and",
            Join::Or => "or",
            Join::Pipe => "pipe",
            Join::PipeWithErrors => "pipe_with_errors",
            Join::Sequence => "sequence",
            Join::Background => "background",
            Join::End => "end",
        },
        "asg": segment.assignments.iter().map(argument_of).collect::<Vec<_>>(),
        "prog": segment.program.as_ref().map(argument_of),
        "args": segment.arguments.iter().map(argument_of).collect::<Vec<_>>(),
        "red": segment.redirects.iter().map(redirect_of).collect::<Vec<_>>(),
    })
}

fn argument_of(argument: &Argument<'_>) -> Value {
    let substitutions = argument.substitutions().into_iter().map(|value| {
        let name = if value.value_type == ValueType::ProcessSubstitution { "process" } else { "command" };

        json!([value.span.start, value.span.end, format!("{name}_substitution")])
    });

    json!({
        "s": argument.span.start,
        "e": argument.span.end,
        "lit": argument.literal().map(|text| String::from_utf8_lossy(&text).into_owned()),
        "q": argument.is_quoted(),
        "subs": substitutions.collect::<Vec<_>>(),
    })
}

fn redirect_of(redirect: &Redirect<'_>) -> Value {
    json!({
        "t": redirect.redirect_type.text(),
        "d": redirect.descriptor,
        "tgt": argument_of(&redirect.target),
        "s": redirect.span.start,
        "e": redirect.span.end,
        "doc": redirect.here_document.as_ref().map(|document| json!({
            "delim": String::from_utf8_lossy(&document.delimiter),
            "q": document.is_quoted,
            "tabs": document.strips_tabs,
            "body": [document.body.start, document.body.end],
            "arg": document.body_argument.as_ref().map(argument_of),
        })),
    })
}

fn classification_of(segment: &SegmentClassification<'_>) -> Value {
    json!({
        "p": segment.program,
        "a": names_of(segment.actions),
        "u": segment.unresolved.iter().map(|reason| reason.name()).collect::<Vec<_>>(),
        "t": segment.tools,
        "r": segment.only_reads.name(),
    })
}

fn names_of(actions: Actions) -> Vec<&'static str> {
    actions.iter().map(|action| action.name()).collect()
}

const WRAPPING: Wrapping<'_> = Wrapping { token_types: &["secret"], fills_tokens: true, marks_line: true };

/// The line wrapped, with a number for each id.
fn wrap(line: &ShellLine<'_>, fills_tokens: bool) -> WrappedLine {
    let mut count = 0;

    Wrapping { fills_tokens, ..WRAPPING }.wrap(line, || {
        count += 1;

        format!("<{count}>")
    })
}

fn wrapped_of(wrapped: &WrappedLine) -> Value {
    json!([wrapped.source, wrapped.segments.iter().map(|segment| &segment.text).collect::<Vec<_>>()])
}

/// The shape of a command under the name of its program without its folder.
fn shape_in(segment: &Segment<'_>) -> Option<String> {
    let written = segment.program.as_ref()?.literal()?;
    let written = String::from_utf8_lossy(&written);
    let name = written.trim_end_matches('/').rsplit('/').next().unwrap_or_default();

    Some(shape_of(segment, name))
}

//! What a line consists of: commands, and lists of them inside each other.

use crate::{Join, Redirect, Segment};

/// One command, or commands that belong together.
pub(crate) enum Node<'a> {
    /// A program with its arguments, and the lists its substitutions run.
    Command(Box<Segment<'a>>, Vec<List<'a>>),
    /// A subshell or a group with the redirects after it, and the lists the substitutions in those run.
    Compound(List<'a>, Vec<Redirect<'a>>, Vec<List<'a>>),
    /// Commands joined to each other.
    Joined(List<'a>),
    /// A construct that is not read, such as a loop.
    Unsupported,
}

/// Commands after each other, each with how it is joined to the next one.
#[derive(Default)]
pub(crate) struct List<'a> {
    /// The commands with their joins; the last one ends the list, or runs in the background.
    pub nodes: Vec<(Node<'a>, Join)>,
}

impl<'a> List<'a> {
    /// Whether it holds no command.
    pub fn is_empty(&self) -> bool {
        self.nodes.is_empty()
    }

    /// Leaves a last `;` or newline out, so the join after the list counts for its last command.
    pub fn end_openly(&mut self) {
        if let Some((_, join)) = self.nodes.last_mut()
            && *join == Join::Sequence
        {
            *join = Join::End;
        }
    }

    /// Adds its commands in order, the last one joined as given.
    pub fn push_segments(&self, after: Join, segments: &mut Vec<Segment<'a>>) {
        for (node, join) in &self.nodes {
            let join = if *join == Join::End { after } else { *join };

            match node {
                Node::Command(segment, lists) => {
                    segments.push(Segment { join, ..Segment::clone(segment) });

                    for list in lists {
                        list.push_segments(Join::End, segments);
                    }
                }
                Node::Compound(list, _, lists) => {
                    list.push_segments(join, segments);

                    for list in lists {
                        list.push_segments(Join::End, segments);
                    }
                }
                Node::Joined(list) => list.push_segments(join, segments),
                Node::Unsupported => {}
            }
        }
    }

    /// Adds the redirects of the subshells and groups in it.
    pub fn push_compound_redirects(&self, redirects: &mut Vec<Redirect<'a>>) {
        for (node, _) in &self.nodes {
            match node {
                Node::Command(_, lists) => {
                    for list in lists {
                        list.push_compound_redirects(redirects);
                    }
                }
                Node::Compound(list, own, lists) => {
                    redirects.extend_from_slice(own);
                    list.push_compound_redirects(redirects);

                    for list in lists {
                        list.push_compound_redirects(redirects);
                    }
                }
                Node::Joined(list) => list.push_compound_redirects(redirects),
                Node::Unsupported => {}
            }
        }
    }

    /// Whether everything in it could be read.
    pub fn is_supported(&self) -> bool {
        self.nodes.iter().all(|(node, _)| match node {
            Node::Command(_, lists) => lists.iter().all(List::is_supported),
            Node::Compound(list, _, lists) => list.is_supported() && lists.iter().all(List::is_supported),
            Node::Joined(list) => list.is_supported(),
            Node::Unsupported => false,
        })
    }
}

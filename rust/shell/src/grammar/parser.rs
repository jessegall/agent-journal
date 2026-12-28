//! Reads commands from tokens.

use std::borrow::Cow;
use std::sync::Arc;

use crate::grammar::construct::{Construct, ends_inner_list, is_closer, starts_command};
use crate::grammar::draft::Draft;
use crate::grammar::node::{List, Node};
use crate::lexing::{Operator, Token};
use crate::{Argument, Join, Limit, Reason, Redirect, Refusal, Segment, Value, ValueType};

/// A place between the tokens of a line that moves on while its commands are read.
pub(super) struct Parser<'t, 'a> {
    tokens: Vec<&'t Token<'a>>,
    index: usize,
    end: usize,
    depth: usize,
    definitions: usize,
    /// Whether the commands inside loops and conditions are read too.
    reads_constructs: bool,
}

/// Reads one part of a line.
type Reading<'t, 'a> = fn(&mut Parser<'t, 'a>) -> Result<Node<'a>, Refusal>;

impl<'t, 'a> Parser<'t, 'a> {
    /// The start of the tokens of a whole line of `length` bytes.
    pub fn new(tokens: &'t [Token<'a>], length: usize) -> Self {
        Self::within(tokens, length, 0, 0)
    }

    /// The start of tokens that stand inside so many others.
    fn within(tokens: &'t [Token<'a>], end: usize, depth: usize, definitions: usize) -> Self {
        let tokens = tokens.iter().filter(|token| token.span().is_some()).collect();

        Self { tokens, index: 0, end, depth, definitions, reads_constructs: false }
    }

    /// The same place, from where the commands inside loops and conditions are read too.
    pub fn reading_constructs(self) -> Self {
        Self { reads_constructs: true, ..self }
    }

    // ----------[ Grammar ]----------

    /// The commands of all tokens; nothing may be left after them.
    pub fn whole_list(mut self) -> Result<List<'a>, Refusal> {
        let list = self.list()?;

        if self.is_at_end() { Ok(list) } else { Err(self.refusal(Reason::TokensLeft)) }
    }

    /// The commands up to the end, or up to what closes the list they stand in.
    fn list(&mut self) -> Result<List<'a>, Refusal> {
        let mut list = List::default();
        self.skip_line_breaks();

        while !self.is_at_list_end() {
            let node = self.and_or()?;
            let separator = self.accept(&[Operator::Semicolon, Operator::Ampersand, Operator::Newline]);

            list.nodes.push((node, separator.map_or(crate::Join::End, Operator::join)));
            self.skip_line_breaks();

            if separator.is_none() {
                break;
            }
        }

        list.end_openly();

        Ok(list)
    }

    /// Pipelines joined by `&&` and `||`.
    fn and_or(&mut self) -> Result<Node<'a>, Refusal> {
        self.joined(Self::pipeline, &[Operator::AndIf, Operator::OrIf])
    }

    /// Commands joined by pipes, after a `!` or not.
    fn pipeline(&mut self) -> Result<Node<'a>, Refusal> {
        self.accept_word(b"!");

        self.joined(Self::command, &[Operator::Pipe, Operator::PipeWithErrors])
    }

    /// Parts of the line joined by these operators, after each of which line breaks may stand.
    fn joined(&mut self, read: Reading<'t, 'a>, operators: &[Operator]) -> Result<Node<'a>, Refusal> {
        let mut node = read(self)?;
        let mut nodes = Vec::new();

        while let Some(operator) = self.accept(operators) {
            nodes.push((node, operator.join()));
            self.skip_line_breaks();
            node = read(self)?;
        }

        if nodes.is_empty() {
            return Ok(node);
        }

        nodes.push((node, crate::Join::End));

        Ok(Node::Joined(List { nodes }))
    }

    /// The command at the parser.
    fn command(&mut self) -> Result<Node<'a>, Refusal> {
        if self.is_at(&[Operator::OpenParenthesis]) {
            return self.compound(
                |parser| parser.expect(Operator::OpenParenthesis),
                |parser| parser.expect(Operator::CloseParenthesis),
            );
        }

        if self.is_at_word(b"{") {
            return self.compound(|parser| parser.expect_word(b"{"), |parser| parser.expect_word(b"}"));
        }

        if let Some(construct) = self.peek().and_then(construct_opened_by) {
            if let Some(node) = self.readable_construct(construct)? {
                return Ok(node);
            }

            self.skip_construct(construct)?;

            return Ok(Node::Unsupported);
        }

        if self.starts_simple_command() {
            return self.simple_command();
        }

        Err(self.refusal(Reason::CommandExpected))
    }

    /// The commands between two brackets with the redirects after them.
    fn compound(
        &mut self,
        open: fn(&mut Self) -> Result<(), Refusal>,
        close: fn(&mut Self) -> Result<(), Refusal>,
    ) -> Result<Node<'a>, Refusal> {
        self.depth += 1;
        self.assert_within_depth(self.depth)?;

        open(self)?;
        let list = self.list()?;

        if list.is_empty() {
            return Err(self.refusal(Reason::EmptyList));
        }

        close(self)?;
        self.depth -= 1;

        self.with_redirects(list)
    }

    /// The commands that belong together, with the redirects after them.
    fn with_redirects(&mut self, list: List<'a>) -> Result<Node<'a>, Refusal> {
        let redirects = self.redirects()?;
        let values = redirects.iter().flat_map(Redirect::arguments).flat_map(Argument::substitutions);
        let lists = values.map(|value| self.substitution(value)).collect::<Result<_, _>>()?;

        Ok(Node::Compound(list, redirects, lists))
    }

    /// A program with its arguments and redirects, or the definition of a function.
    fn simple_command(&mut self) -> Result<Node<'a>, Refusal> {
        let mut draft = Draft::new(self.position());

        while self.starts_simple_command() {
            match self.next()? {
                Token::Argument(argument) => draft.add_argument(argument.clone()),
                token => draft.add_redirect(self.redirect_of(token)?),
            }

            if !self.is_at(&[Operator::OpenParenthesis]) {
                continue;
            }

            if draft.has_only_program() {
                self.expect(Operator::OpenParenthesis)?;
                self.expect(Operator::CloseParenthesis)?;
                self.skip_function_body()?;

                return Ok(Node::Unsupported);
            }

            if draft.ends_with_empty_assignment() {
                return Err(self.refusal(Reason::ArrayAssignment));
            }
        }

        let lists =
            draft.substitutions().into_iter().map(|value| self.substitution(value)).collect::<Result<_, _>>()?;

        Ok(Node::Command(Box::new(draft.into_segment()), lists))
    }

    /// The commands a substitution runs.
    fn substitution(&self, value: &Value<'a>) -> Result<List<'a>, Refusal> {
        let depth = self.depth + 1;
        self.assert_within_depth(depth)?;

        let inner = Parser::within(&value.tokens, value.span.end, depth, self.definitions);

        Parser { reads_constructs: self.reads_constructs, ..inner }.whole_list()
    }

    /// The redirects at the parser.
    fn redirects(&mut self) -> Result<Vec<Redirect<'a>>, Refusal> {
        let mut redirects = Vec::new();

        while matches!(self.peek(), Some(Token::Redirect(_))) {
            let token = self.next()?;
            redirects.push(self.redirect_of(token)?);
        }

        Ok(redirects)
    }

    /// The redirect a token starts, with the target after it.
    fn redirect_of(&mut self, token: &Token<'a>) -> Result<Redirect<'a>, Refusal> {
        let (Token::Redirect(redirect), Some(Token::Argument(target))) = (token, self.peek()) else {
            return Err(self.refusal(Reason::TargetExpected));
        };
        self.index += 1;

        Ok(Redirect {
            redirect_type: redirect.redirect_type,
            descriptor: redirect.descriptor,
            target: target.clone(),
            span: redirect.span.through(target.span),
            here_document: redirect.here_document.clone(),
        })
    }

    // ----------[ Constructs ]----------

    /// The loop or condition at the parser with the commands in it, when those are read; none for any other construct,
    /// with the parser where it was.
    fn readable_construct(&mut self, construct: Construct) -> Result<Option<Node<'a>>, Refusal> {
        if !self.reads_constructs {
            return Ok(None);
        }

        let start = self.index;
        self.depth += 1;
        self.assert_within_depth(self.depth)?;

        let parts = match construct {
            Construct::Loop => self.loop_parts()?,
            Construct::Conditional => Some(self.conditional_parts()?),
            Construct::Case | Construct::Arithmetic | Construct::Function => None,
        };
        self.depth -= 1;

        let Some(parts) = parts else {
            self.index = start;

            return Ok(None);
        };

        let mut list = List { nodes: parts.into_iter().map(|part| (part, Join::Sequence)).collect() };
        list.end_openly();

        self.with_redirects(list).map(Some)
    }

    /// What a `for`, `while` or `until` runs, in order; none for a loop of another sort.
    fn loop_parts(&mut self) -> Result<Option<Vec<Node<'a>>>, Refusal> {
        let head = if self.accept_word(b"for") {
            let Some(head) = self.loop_head()? else {
                return Ok(None);
            };

            head
        } else if self.accept_word(b"while") || self.accept_word(b"until") {
            self.inner_list()?
        } else {
            return Ok(None);
        };

        self.expect_word(b"do")?;
        let body = self.inner_list()?;
        self.expect_word(b"done")?;

        Ok(Some(vec![head, body]))
    }

    /// The variable of a `for` as a command that sets it, with the words it goes over; none for one that counts.
    fn loop_head(&mut self) -> Result<Option<Node<'a>>, Refusal> {
        let start = self.position();
        let Some(name) = self.peek().and_then(word_of) else {
            return Ok(None);
        };
        self.index += 1;
        self.skip_line_breaks();

        let mut words = Vec::new();

        if self.accept_word(b"in") {
            while let Some(Token::Argument(word)) = self.peek() {
                words.push(word.clone());
                self.index += 1;
            }
        }

        let lists = words
            .iter()
            .flat_map(Argument::substitutions)
            .map(|value| self.substitution(value))
            .collect::<Result<_, _>>()?;

        self.accept(&[Operator::Semicolon]);
        self.skip_line_breaks();

        let segment = Segment {
            span: crate::Span { start, end: self.position() },
            assignments: vec![assignment_to(&name)],
            program: None,
            arguments: words,
            redirects: Vec::new(),
            join: Join::End,
        };

        Ok(Some(Node::Command(Box::new(segment), lists)))
    }

    /// What an `if` runs, in order: each condition with the commands behind it.
    fn conditional_parts(&mut self) -> Result<Vec<Node<'a>>, Refusal> {
        let mut parts = Vec::new();
        self.expect_word(b"if")?;

        loop {
            parts.push(self.inner_list()?);
            self.expect_word(b"then")?;
            parts.push(self.inner_list()?);

            if !self.accept_word(b"elif") {
                break;
            }
        }

        if self.accept_word(b"else") {
            parts.push(self.inner_list()?);
        }

        self.expect_word(b"fi")?;

        Ok(parts)
    }

    /// The commands up to a word such as `do`, of which there has to be one.
    fn inner_list(&mut self) -> Result<Node<'a>, Refusal> {
        let list = self.list()?;

        if list.is_empty() { Err(self.refusal(Reason::EmptyList)) } else { Ok(Node::Joined(list)) }
    }

    /// Moves past a construct that is not read.
    fn skip_construct(&mut self, construct: Construct) -> Result<(), Refusal> {
        let first = self.next()?;

        if construct == Construct::Function {
            self.next()?;

            if self.accept(&[Operator::OpenParenthesis]).is_some() {
                self.expect(Operator::CloseParenthesis)?;
            }

            return self.skip_function_body();
        }

        if construct.has_closer() {
            self.skip_to_closer(first)?;
        }

        Ok(())
    }

    /// Moves past the body of a function.
    fn skip_function_body(&mut self) -> Result<(), Refusal> {
        self.definitions += 1;

        if Limit::Definitions.is_passed_by(self.definitions) {
            return Err(self.refusal(Reason::PastLimit(Limit::Definitions)));
        }

        self.skip_line_breaks();
        self.command()?;
        self.definitions -= 1;

        Ok(())
    }

    /// Moves past the word that closes the construct and the redirects after it, or to the end when it never closes.
    fn skip_to_closer(&mut self, first: &'t Token<'a>) -> Result<(), Refusal> {
        let mut depth = 1_usize;
        let mut previous = first;

        while depth > 0 && !self.is_at_end() {
            let token = self.next()?;

            if is_in_command_position(previous)
                && let Some(word) = word_of(token)
            {
                if is_closer(&word) {
                    depth -= 1;
                } else if Construct::opened_by(&word).is_some() {
                    depth += 1;
                }
            }

            previous = token;
        }

        self.redirects()?;

        Ok(())
    }

    // ----------[ Tokens ]----------

    /// Whether every token was read.
    fn is_at_end(&self) -> bool {
        self.index >= self.tokens.len()
    }

    /// The next token.
    fn peek(&self) -> Option<&'t Token<'a>> {
        self.tokens.get(self.index).copied()
    }

    /// Reads the next token.
    fn next(&mut self) -> Result<&'t Token<'a>, Refusal> {
        let token = self.peek().ok_or_else(|| self.refusal(Reason::TokenMissing))?;
        self.index += 1;

        Ok(token)
    }

    /// The offset of the next token, or of the end.
    fn position(&self) -> usize {
        self.peek().and_then(Token::span).map_or(self.end, |span| span.start)
    }

    /// The refusal of the line at the next token.
    fn refusal(&self, reason: Reason) -> Refusal {
        reason.at(self.position())
    }

    /// Whether the next token is one of these operators.
    fn is_at(&self, operators: &[Operator]) -> bool {
        self.peek().is_some_and(|token| operators.iter().any(|operator| token.is_operator(*operator)))
    }

    /// Whether the next token is this word without quotes.
    fn is_at_word(&self, word: &[u8]) -> bool {
        self.peek().and_then(word_of).as_deref() == Some(word)
    }

    /// Whether a list of commands ends at the next token.
    fn is_at_list_end(&self) -> bool {
        self.is_at_end()
            || self.is_at(&[Operator::CloseParenthesis, Operator::CaseBreak])
            || self.is_at_word(b"}")
            || (self.reads_constructs && self.peek().and_then(word_of).is_some_and(|word| ends_inner_list(&word)))
    }

    /// Whether the next token is a word or a redirect.
    fn starts_simple_command(&self) -> bool {
        matches!(self.peek(), Some(Token::Argument(_) | Token::Redirect(_)))
    }

    /// Reads the next token when it is one of these operators.
    fn accept(&mut self, operators: &[Operator]) -> Option<Operator> {
        let accepted = operators.iter().copied().find(|operator| self.is_at(&[*operator]))?;
        self.index += 1;

        Some(accepted)
    }

    /// Reads the next token when it is this word without quotes.
    fn accept_word(&mut self, word: &[u8]) -> bool {
        let is_word = self.is_at_word(word);

        if is_word {
            self.index += 1;
        }

        is_word
    }

    /// Reads the next token, which has to be this operator.
    fn expect(&mut self, operator: Operator) -> Result<(), Refusal> {
        self.accept(&[operator]).map(|_| ()).ok_or_else(|| self.refusal(Reason::TokenMissing))
    }

    /// Reads the next token, which has to be this word without quotes.
    fn expect_word(&mut self, word: &[u8]) -> Result<(), Refusal> {
        if self.accept_word(word) { Ok(()) } else { Err(self.refusal(Reason::TokenMissing)) }
    }

    /// Reads the newlines at the parser.
    fn skip_line_breaks(&mut self) {
        while self.accept(&[Operator::Newline]).is_some() {}
    }

    /// Refuses the line when commands stand inside too many others.
    fn assert_within_depth(&self, depth: usize) -> Result<(), Refusal> {
        if Limit::Depth.is_passed_by(depth) { Err(self.refusal(Reason::PastLimit(Limit::Depth))) } else { Ok(()) }
    }
}

/// The text of a token that is a word without quotes, the form of a word such as `done`.
fn word_of<'a>(token: &Token<'a>) -> Option<Cow<'a, [u8]>> {
    match token {
        Token::Argument(argument) if !argument.is_quoted() => argument.literal(),
        _ => None,
    }
}

/// The variable of the name as a line sets it, without the value nobody knows yet.
fn assignment_to<'a>(name: &[u8]) -> Argument<'a> {
    let text = [name, b"="].concat();
    let value = Value::of(ValueType::Literal, crate::Span::default(), Some(Cow::Owned(text)));

    Argument { span: crate::Span::default(), values: Arc::new([value]) }
}

/// The construct a token opens where a command can start.
fn construct_opened_by(token: &Token<'_>) -> Option<Construct> {
    if matches!(token, Token::Arithmetic(_)) {
        return Some(Construct::Arithmetic);
    }

    word_of(token).and_then(|word| Construct::opened_by(&word))
}

/// Whether a command starts after the token.
fn is_in_command_position(previous: &Token<'_>) -> bool {
    matches!(previous, Token::Operator(..)) || word_of(previous).is_some_and(|word| starts_command(&word))
}

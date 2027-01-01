//! The names of a TypeScript, JavaScript or Vue file. A name a module gives away is that module and the name, such
//! as `src/invoice#Invoice`, so two files never share one by chance.

use std::collections::{HashMap, HashSet};
use std::time::{Duration, Instant};

use tree_sitter::{Language, Node, ParseOptions, ParseState, Parser, Tree};

use super::{Doubt, NAMES_A_FILE_MOST, Names, Occurrence, Role, SOURCE_BYTES_MOST, Target};

/// How deep a tree is followed, and how many of its nodes.
const DEPTH_MOST: usize = 256;
const NODES_MOST: usize = 100_000;

/// The most script blocks of one Vue file.
const BLOCKS_MOST: usize = 8;

/// The longest one file may take to be read by the grammar.
const PARSE_TIME: Duration = Duration::from_millis(250);

/// The endings of the files these grammars read.
pub const ENDINGS: [&str; 8] = [".ts", ".tsx", ".js", ".jsx", ".mts", ".mjs", ".cjs", ".vue"];

/// The names of this source; partial when the file is too large, too slow or broken.
pub fn names(path: &str, source: &str) -> Names {
    if source.len() > SOURCE_BYTES_MOST {
        return Names { is_partial: true, ..Names::default() };
    }

    let mut found = Names::default();

    if path.ends_with(".vue") {
        vue(path, source, &mut found);
    } else {
        block(path, source, language_of(path), (0, 0), &mut found);
    }

    found
}

/// The module a file is, as an import of it would name it.
pub fn module_of(path: &str) -> String {
    let stem = ENDINGS
        .iter()
        .filter(|ending| **ending != ".vue")
        .find_map(|ending| path.strip_suffix(ending))
        .unwrap_or(path);
    let stem = stem.strip_suffix(".d").unwrap_or(stem);

    stem.strip_suffix("/index").unwrap_or(stem).to_owned()
}

fn language_of(path: &str) -> Language {
    if path.ends_with(".tsx") {
        tree_sitter_typescript::LANGUAGE_TSX.into()
    } else if path.ends_with("ts") {
        tree_sitter_typescript::LANGUAGE_TYPESCRIPT.into()
    } else {
        tree_sitter_javascript::LANGUAGE.into()
    }
}

fn tree_of(source: &str, language: &Language) -> Option<Tree> {
    let mut parser = Parser::new();

    parser.set_language(language).ok()?;

    let end = Instant::now() + PARSE_TIME;
    let bytes = source.as_bytes();
    let mut late = |_: &ParseState| Instant::now() > end;
    let options = ParseOptions::new().progress_callback(&mut late);

    parser.parse_with_options(&mut |at, _| bytes.get(at..).unwrap_or_default(), None, Some(options))
}

/// The script blocks of a Vue file, each at its own place. Its template is not read, so it says it is partial.
fn vue(path: &str, source: &str, found: &mut Names) {
    found.is_partial = true;

    let Some(tree) = tree_of(source, &tree_sitter_html::LANGUAGE.into()) else { return };
    let root = tree.root_node();
    let mut cursor = root.walk();
    let scripts = root.named_children(&mut cursor).filter(|child| child.kind() == "script_element");

    for script in scripts.take(BLOCKS_MOST) {
        let mut parts = script.walk();
        let mut tag = "";
        let mut body = None;

        for part in script.named_children(&mut parts) {
            match part.kind() {
                "start_tag" => tag = source.get(part.byte_range()).unwrap_or_default(),
                "raw_text" => body = Some(part),
                _ => {}
            }
        }

        let Some(body) = body else { continue };
        let language = if tag.contains("lang=\"tsx\"") {
            tree_sitter_typescript::LANGUAGE_TSX.into()
        } else if tag.contains("lang=\"ts\"") {
            tree_sitter_typescript::LANGUAGE_TYPESCRIPT.into()
        } else {
            tree_sitter_javascript::LANGUAGE.into()
        };
        let Some(text) = source.get(body.byte_range()) else { continue };
        let at = body.start_position();

        block(path, text, language, (at.row, at.column), found);
    }
}

/// The names of one stretch of script that begins at this line and column of the file.
fn block(path: &str, source: &str, language: Language, at: (usize, usize), found: &mut Names) {
    let Some(tree) = tree_of(source, &language) else {
        found.is_partial = true;

        return;
    };
    let root = tree.root_node();
    let mut walk = Walk { path, source, at, module: module_of(path), ..Walk::default() };

    found.is_partial |= root.has_error();
    walk.collect(root);
    walk.visit(root, 0);
    found.is_partial |= walk.is_partial;
    found.occurrences.append(&mut walk.occurrences);
}

/// What a name of the module stands for.
#[derive(Clone)]
enum Bound {
    /// One thing a module gives away, and why that is not sure.
    One(String, Option<Doubt>),
    /// A whole module under one name.
    All(String),
}

/// What holds at the place the walk has reached.
#[derive(Default)]
struct Walk<'a> {
    path: &'a str,
    source: &'a str,
    at: (usize, usize),
    module: String,
    bound: HashMap<String, Bound>,
    class: Option<String>,
    values: HashMap<String, (String, bool)>,
    hidden: HashSet<String>,
    occurrences: Vec<Occurrence>,
    nodes: usize,
    is_partial: bool,
}

impl<'a> Walk<'a> {
    fn text(&self, node: Node<'_>) -> &'a str {
        self.source.get(node.byte_range()).unwrap_or_default()
    }

    fn add(&mut self, node: Node<'_>, target: Target, role: Role, doubt: Option<Doubt>) {
        if self.occurrences.len() == NAMES_A_FILE_MOST {
            self.is_partial = true;

            return;
        }

        let start = node.start_position();
        let column = if start.row == 0 { start.column + self.at.1 } else { start.column };
        let end = column + self.text(node).len();

        self.occurrences.push(Occurrence { target, role, doubt, line: start.row + self.at.0, start: column, end });
    }

    /// Binds what the top of the file imports and declares, as a name may be used above its line.
    fn collect(&mut self, root: Node<'_>) {
        let mut cursor = root.walk();

        for statement in root.named_children(&mut cursor) {
            if statement.kind() == "import_statement" {
                self.import(statement);

                continue;
            }

            let is_default = statement.kind() == "export_statement" && {
                let mut words = statement.walk();

                statement.children(&mut words).any(|word| word.kind() == "default")
            };
            let declared = statement.child_by_field_name("declaration").unwrap_or(statement);
            let mut names = Vec::new();

            if let Some(name) = declared.child_by_field_name("name") {
                names.push(name);
            } else if matches!(declared.kind(), "lexical_declaration" | "variable_declaration") {
                let mut each = declared.walk();

                names.extend(declared.named_children(&mut each).filter_map(|one| one.child_by_field_name("name")));
            }

            for name in names {
                let given = if is_default { "default" } else { self.text(name) };
                let whole = format!("{}#{given}", self.module);

                self.bound.insert(self.text(name).to_owned(), Bound::One(whole, None));
            }
        }
    }

    /// The module an import names, and why it is not sure which file that is.
    fn resolve(&self, written: &str) -> (String, Option<Doubt>) {
        if !written.starts_with('.') {
            return (written.to_owned(), Some(Doubt::UnresolvedImport));
        }

        let mut steps: Vec<&str> = self.path.split('/').collect();

        steps.pop();

        for step in written.split('/') {
            match step {
                "." | "" => {}
                ".." => {
                    steps.pop();
                }
                step => steps.push(step),
            }
        }

        (module_of(&steps.join("/")), None)
    }

    fn source_of(&self, statement: Node<'_>) -> Option<(String, Option<Doubt>)> {
        let written = statement.child_by_field_name("source")?;

        Some(self.resolve(self.text(written).trim_matches(['\'', '"'])))
    }

    fn import(&mut self, statement: Node<'_>) {
        let Some((module, doubt)) = self.source_of(statement) else { return };
        let mut cursor = statement.walk();
        let Some(clause) = statement.named_children(&mut cursor).find(|child| child.kind() == "import_clause") else {
            return;
        };
        let mut parts = clause.walk();

        for part in clause.named_children(&mut parts) {
            match part.kind() {
                "identifier" => self.bind(part, part, format!("{module}#default"), doubt),
                "namespace_import" => {
                    if let Some(name) = part.named_child(0) {
                        self.bound.insert(self.text(name).to_owned(), Bound::All(module.clone()));
                    }
                }
                "named_imports" => {
                    let mut each = part.walk();

                    for one in part.named_children(&mut each) {
                        let Some(name) = one.child_by_field_name("name") else { continue };
                        let called = one.child_by_field_name("alias").unwrap_or(name);
                        let whole = format!("{module}#{}", self.text(name));

                        self.bind(name, called, whole, doubt);
                    }
                }
                _ => {}
            }
        }
    }

    fn bind(&mut self, written: Node<'_>, called: Node<'_>, whole: String, doubt: Option<Doubt>) {
        self.add(written, Target::Class(whole.clone()), Role::Import, doubt);
        self.bound.insert(self.text(called).to_owned(), Bound::One(whole, doubt));
    }

    fn visit(&mut self, node: Node<'_>, depth: usize) {
        self.nodes += 1;

        if depth > DEPTH_MOST || self.nodes > NODES_MOST {
            self.is_partial = true;

            return;
        }

        match node.kind() {
            "import_statement" => return,
            "export_statement" if node.child_by_field_name("source").is_some() => return self.export_from(node),
            "class_declaration" | "class" | "interface_declaration" | "abstract_class_declaration"
            | "enum_declaration" => return self.class(node, depth),
            "function_declaration" | "function_expression" | "arrow_function" | "method_definition" => {
                return self.function(node, depth);
            }
            "variable_declarator" => self.variable(node),
            "type_alias_declaration" => self.declare(node.child_by_field_name("name")),
            "member_expression" => self.member(node),
            "identifier" | "type_identifier" | "shorthand_property_identifier" => self.refer(node),
            _ => {}
        }

        self.children(node, depth);
    }

    fn children(&mut self, node: Node<'_>, depth: usize) {
        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            self.visit(child, depth + 1);
        }
    }

    fn export_from(&mut self, statement: Node<'_>) {
        let Some((module, doubt)) = self.source_of(statement) else { return };
        let mut cursor = statement.walk();

        for clause in statement.named_children(&mut cursor).filter(|child| child.kind() == "export_clause") {
            let mut each = clause.walk();

            for one in clause.named_children(&mut each) {
                if let Some(name) = one.child_by_field_name("name") {
                    let whole = format!("{module}#{}", self.text(name));

                    self.add(name, Target::Class(whole), Role::Import, doubt);
                }
            }
        }
    }

    /// The name of a declaration at the top of the file.
    fn declare(&mut self, name: Option<Node<'_>>) {
        if let Some(name) = name
            && let Some(Bound::One(whole, _)) = self.bound.get(self.text(name))
        {
            self.add(name, Target::Class(whole.clone()), Role::Definition, None);
        }
    }

    fn class(&mut self, node: Node<'_>, depth: usize) {
        let outer = self.class.take();
        let name = node.child_by_field_name("name");

        self.declare(name);

        self.class = name.and_then(|name| match self.bound.get(self.text(name)) {
            Some(Bound::One(whole, _)) => Some(whole.clone()),
            _ => None,
        });

        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            if Some(child) == name {
                continue;
            }

            if matches!(child.kind(), "class_body" | "interface_body" | "enum_body" | "object_type") {
                self.declare_members(child);
            }

            self.visit(child, depth + 1);
        }

        self.class = outer;
    }

    fn declare_members(&mut self, body: Node<'_>) {
        let mut cursor = body.walk();

        for member in body.named_children(&mut cursor) {
            let name = member.child_by_field_name("name").or_else(|| member.child_by_field_name("property"));
            let Some(name) = name.or_else(|| (member.kind() == "property_identifier").then_some(member)) else {
                continue;
            };
            let (owner, called) = (self.class.clone(), self.text(name).to_owned());
            let target = match member.kind() {
                "method_definition" | "method_signature" => Target::Method { owner, name: called },
                "property_identifier" | "enum_assignment" => Target::Constant { owner, name: called },
                _ => Target::Property { owner, name: called },
            };

            self.add(name, target, Role::Definition, None);
        }
    }

    fn function(&mut self, node: Node<'_>, depth: usize) {
        let outer = (self.values.clone(), self.hidden.clone());

        if node.kind() == "function_declaration" {
            self.declare(node.child_by_field_name("name"));
        }

        if let Some(parameters) = node.child_by_field_name("parameters") {
            let mut cursor = parameters.walk();

            for parameter in parameters.named_children(&mut cursor) {
                self.parameter(parameter);
            }
        }

        let name = node.child_by_field_name("name");
        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            if Some(child) != name {
                self.visit(child, depth + 1);
            }
        }

        (self.values, self.hidden) = outer;
    }

    /// The one class a type annotation names, when it names exactly one the file knows.
    fn annotated(&self, node: Node<'_>) -> Option<String> {
        let named = node.child_by_field_name("type")?.named_child(0)?;

        match self.bound.get(self.text(named))? {
            Bound::One(whole, None) if named.kind() == "type_identifier" => Some(whole.clone()),
            _ => None,
        }
    }

    fn parameter(&mut self, node: Node<'_>) {
        let Some(name) = node.child_by_field_name("pattern").filter(|name| name.kind() == "identifier") else {
            return;
        };
        let called = self.text(name).to_owned();
        let mut words = node.walk();
        let is_property =
            node.children(&mut words).any(|word| matches!(word.kind(), "accessibility_modifier" | "readonly"));

        if is_property {
            let target = Target::Property { owner: self.class.clone(), name: called.clone() };

            self.add(name, target, Role::Definition, None);
        }

        match self.annotated(node) {
            Some(class) => {
                if is_property {
                    self.values.insert(format!("this.{called}"), (class.clone(), false));
                }

                self.values.insert(called.clone(), (class, false));
            }
            None => {
                self.values.remove(&called);
            }
        }

        self.hidden.insert(called);
    }

    /// A constant or variable: at the top of the file it is a declaration, inside a function it hides its name.
    fn variable(&mut self, node: Node<'_>) {
        let Some(name) = node.child_by_field_name("name").filter(|name| name.kind() == "identifier") else { return };
        let called = self.text(name).to_owned();
        let is_top = node
            .parent()
            .and_then(|declaration| declaration.parent())
            .is_some_and(|above| matches!(above.kind(), "program" | "export_statement"));
        let made = node
            .child_by_field_name("value")
            .filter(|value| value.kind() == "new_expression")
            .and_then(|value| value.child_by_field_name("constructor"))
            .and_then(|class| match self.bound.get(self.text(class)) {
                Some(Bound::One(whole, None)) => Some((whole.clone(), true)),
                _ => None,
            })
            .or_else(|| self.annotated(node).map(|class| (class, false)));

        match made {
            Some(value) => self.values.insert(called.clone(), value),
            None => self.values.remove(&called),
        };

        if is_top {
            self.declare(Some(name));
        } else {
            self.hidden.insert(called);
        }
    }

    /// A use of a name the file imports or declares at its top.
    fn refer(&mut self, node: Node<'_>) {
        let Some(parent) = node.parent() else { return };
        let is_declaring = matches!(parent.kind(), "variable_declarator" | "required_parameter" | "optional_parameter")
            && parent.child_by_field_name("value") != Some(node);

        if is_declaring || self.hidden.contains(self.text(node)) {
            return;
        }

        let Some(Bound::One(whole, doubt)) = self.bound.get(self.text(node)).cloned() else { return };
        let role = match parent.kind() {
            "new_expression" => Role::New,
            "extends_clause" | "class_heritage" | "extends_type_clause" => Role::Extends,
            "call_expression" => Role::Call,
            "jsx_closing_element" => return,
            _ if node.kind() == "type_identifier" => Role::Type,
            _ => Role::Named,
        };

        self.add(node, Target::Class(whole), role, doubt);
    }

    fn member(&mut self, node: Node<'_>) {
        let (Some(object), Some(property)) =
            (node.child_by_field_name("object"), node.child_by_field_name("property"))
        else {
            return;
        };
        let called = self.text(property).to_owned();
        let is_call = node.parent().is_some_and(|parent| parent.kind() == "call_expression");
        let written = self.text(object);

        if let Some(Bound::All(module)) = self.bound.get(written) {
            let role = if is_call { Role::Call } else { Role::Named };

            self.add(property, Target::Class(format!("{module}#{called}")), role, None);

            return;
        }

        let (owner, doubt) = match self.bound.get(written) {
            _ if written == "this" => (self.class.clone(), None),
            Some(Bound::One(whole, doubt)) if !self.hidden.contains(written) => (Some(whole.clone()), *doubt),
            _ => match self.values.get(written) {
                Some((class, true)) => (Some(class.clone()), None),
                Some((class, false)) => (Some(class.clone()), Some(Doubt::DeclaredType)),
                None => (None, Some(Doubt::UnknownReceiver)),
            },
        };

        if is_call {
            self.add(property, Target::Method { owner, name: called }, Role::Call, doubt);
        } else {
            self.add(property, Target::Property { owner, name: called }, Role::Access, doubt);
        }
    }
}

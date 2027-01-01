//! The names of a PHP file: namespaces, imports and what each class, function and member is called.

use std::collections::HashMap;
use std::time::{Duration, Instant};

use tree_sitter::{Node, ParseOptions, ParseState, Parser};

use super::{Doubt, NAMES_A_FILE_MOST, Names, Occurrence, Role, SOURCE_BYTES_MOST, Target};

/// How deep a tree is followed, and how many of its nodes.
const DEPTH_MOST: usize = 256;
const NODES_MOST: usize = 100_000;

/// The longest one file may take to be read by the grammar.
const PARSE_TIME: Duration = Duration::from_millis(250);

/// The names of this PHP source; partial when the file is too large, too slow or broken.
pub fn names(source: &str) -> Names {
    let partial = Names { occurrences: Vec::new(), is_partial: true };
    let mut parser = Parser::new();

    if source.len() > SOURCE_BYTES_MOST || parser.set_language(&tree_sitter_php::LANGUAGE_PHP.into()).is_err() {
        return partial;
    }

    let end = Instant::now() + PARSE_TIME;
    let bytes = source.as_bytes();
    let mut late = |_: &ParseState| Instant::now() > end;
    let options = ParseOptions::new().progress_callback(&mut late);
    let parsed = parser.parse_with_options(&mut |at, _| bytes.get(at..).unwrap_or_default(), None, Some(options));
    let Some(tree) = parsed else {
        return partial;
    };

    let mut walk = Walk { source, is_partial: tree.root_node().has_error(), ..Walk::default() };

    walk.visit(tree.root_node(), 0);

    Names { occurrences: walk.occurrences, is_partial: walk.is_partial }
}

/// The class of a value, and whether the code itself proves it.
#[derive(Clone)]
struct Held {
    class: String,
    is_proven: bool,
}

/// What holds at the place the walk has reached.
#[derive(Default)]
struct Walk<'a> {
    source: &'a str,
    namespace: String,
    imports: HashMap<String, Vec<String>>,
    function_imports: HashMap<String, String>,
    class: Option<String>,
    parent: Option<String>,
    properties: HashMap<String, String>,
    variables: HashMap<String, Held>,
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

        let text = self.text(node);
        let shown = text.rsplit(['\\', '$']).next().map_or(0, str::len);
        let start = node.start_position();
        let end = start.column + text.len();

        self.occurrences.push(Occurrence { target, role, doubt, line: start.row, start: end - shown, end });
    }

    fn visit(&mut self, node: Node<'_>, depth: usize) {
        self.nodes += 1;

        if depth > DEPTH_MOST || self.nodes > NODES_MOST {
            self.is_partial = true;

            return;
        }

        match node.kind() {
            "namespace_definition" => self.namespace(node, depth),
            "namespace_use_declaration" => self.import(node),
            "class_declaration" | "interface_declaration" | "trait_declaration" | "enum_declaration" => {
                self.class(node, depth);
            }
            "method_declaration" | "function_definition" | "anonymous_function" | "arrow_function" => {
                self.function(node, depth);
            }
            _ => {
                self.name_in(node);
                self.children(node, depth);
            }
        }
    }

    fn children(&mut self, node: Node<'_>, depth: usize) {
        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            self.visit(child, depth + 1);
        }
    }

    fn namespace(&mut self, node: Node<'_>, depth: usize) {
        self.namespace = node.child_by_field_name("name").map_or_else(String::new, |name| self.text(name).to_owned());
        self.imports.clear();
        self.function_imports.clear();

        if let Some(body) = node.child_by_field_name("body") {
            self.visit(body, depth + 1);
            self.namespace.clear();
        }
    }

    fn import(&mut self, node: Node<'_>) {
        let mut cursor = node.walk();
        let mut group = node.walk();
        let mut prefix = String::new();
        let mut clauses = Vec::new();
        let mut kind = "";

        for child in node.children(&mut cursor) {
            match child.kind() {
                "function" | "const" => kind = child.kind(),
                "namespace_name" => prefix = format!("{}\\", self.text(child)),
                "namespace_use_clause" => clauses.push(child),
                "namespace_use_group" => clauses.extend(child.named_children(&mut group)),
                _ => {}
            }
        }

        for clause in clauses {
            let mut parts = clause.walk();
            let Some(written) =
                clause.named_children(&mut parts).find(|part| matches!(part.kind(), "name" | "qualified_name"))
            else {
                continue;
            };
            let whole = format!("{prefix}{}", self.text(written).trim_start_matches('\\'));
            let alias = clause.child_by_field_name("alias").map(|alias| self.text(alias));
            let called = alias.unwrap_or_else(|| whole.rsplit('\\').next().unwrap_or_default()).to_lowercase();

            match kind {
                "function" => {
                    self.add(written, Target::Function(whole.clone()), Role::Import, None);
                    self.function_imports.insert(called, whole);
                }
                "const" => {}
                _ => {
                    self.add(written, Target::Class(whole.clone()), Role::Import, None);
                    self.imports.entry(called).or_default().push(whole);
                }
            }
        }
    }

    /// The whole names a written class name can mean, and why that is not sure.
    fn resolve(&self, node: Node<'_>) -> (Vec<String>, Option<Doubt>) {
        let written = self.text(node);

        match written.to_lowercase().as_str() {
            "self" | "static" => return (self.class.clone().into_iter().collect(), None),
            "parent" => return (self.parent.clone().into_iter().collect(), None),
            _ => {}
        }

        if let Some(whole) = written.strip_prefix('\\') {
            return (vec![whole.to_owned()], None);
        }

        if node.kind() == "relative_name" {
            let rest = written.split_once('\\').map_or(written, |(_, rest)| rest);

            return (vec![self.inside(rest)], None);
        }

        let (first, rest) = written.split_once('\\').map_or((written, None), |(first, rest)| (first, Some(rest)));

        let Some(imported) = self.imports.get(&first.to_lowercase()) else {
            return (vec![self.inside(written)], None);
        };

        let doubt = (imported.len() > 1).then_some(Doubt::AmbiguousImport);
        let whole = imported.iter().map(|import| match rest {
            Some(rest) => format!("{import}\\{rest}"),
            None => import.clone(),
        });

        (whole.collect(), doubt)
    }

    /// The name as it stands in the current namespace.
    fn inside(&self, name: &str) -> String {
        if self.namespace.is_empty() { name.to_owned() } else { format!("{}\\{name}", self.namespace) }
    }

    fn refer(&mut self, node: Node<'_>, role: Role) {
        if !matches!(node.kind(), "name" | "qualified_name" | "relative_name") {
            return;
        }

        let (wholes, doubt) = self.resolve(node);

        for whole in wholes {
            self.add(node, Target::Class(whole), role, doubt);
        }
    }

    fn refer_to_all(&mut self, node: Node<'_>, role: Role) {
        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            self.refer(child, role);
        }
    }

    fn class(&mut self, node: Node<'_>, depth: usize) {
        let outer = (self.class.take(), self.parent.take(), std::mem::take(&mut self.properties));

        if let Some(name) = node.child_by_field_name("name") {
            let whole = self.inside(self.text(name));

            self.add(name, Target::Class(whole.clone()), Role::Definition, None);
            self.class = Some(whole);
        }

        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            if child.kind() == "base_clause" && node.kind() == "class_declaration" {
                let mut names = child.walk();

                self.parent = child.named_children(&mut names).next().and_then(|name| self.resolve(name).0.pop());
            }

            if child.kind() == "declaration_list" {
                self.collect_properties(child);
            }
        }

        let mut again = node.walk();

        for child in node.named_children(&mut again) {
            if Some(child) != node.child_by_field_name("name") {
                self.visit(child, depth + 1);
            }
        }

        (self.class, self.parent, self.properties) = outer;
    }

    /// The class each typed property of this body holds, the promoted ones included.
    fn collect_properties(&mut self, body: Node<'_>) {
        let mut cursor = body.walk();

        for member in body.named_children(&mut cursor) {
            if member.kind() == "property_declaration" {
                let Some(class) = self.single_type(member) else { continue };
                let mut elements = member.walk();

                for element in member.named_children(&mut elements) {
                    if let Some(name) = element.child_by_field_name("name") {
                        self.properties.insert(self.text(name).trim_start_matches('$').to_owned(), class.clone());
                    }
                }
            }

            let Some(parameters) = member.child_by_field_name("parameters") else { continue };
            let mut each = parameters.walk();

            for parameter in parameters.named_children(&mut each) {
                if parameter.kind() != "property_promotion_parameter" {
                    continue;
                }

                if let (Some(class), Some(name)) = (self.single_type(parameter), parameter.child_by_field_name("name"))
                {
                    self.properties.insert(self.text(name).trim_start_matches('$').to_owned(), class);
                }
            }
        }
    }

    /// The one class the type of this node names, when it names exactly one.
    fn single_type(&self, node: Node<'_>) -> Option<String> {
        let written = node.child_by_field_name("type")?;
        let named = if written.kind() == "optional_type" { written.named_child(0)? } else { written };

        if named.kind() != "named_type" {
            return None;
        }

        let (mut wholes, doubt) = self.resolve(named.named_child(0)?);

        doubt.is_none().then(|| wholes.pop()).flatten()
    }

    fn function(&mut self, node: Node<'_>, depth: usize) {
        let outer = self.variables.clone();

        if matches!(node.kind(), "method_declaration" | "function_definition") {
            self.variables.clear();
        }

        let name = node.child_by_field_name("name");

        if let Some(name) = name {
            let called = self.text(name);
            let target = if node.kind() == "method_declaration" {
                Target::Method { owner: self.class.clone(), name: called.to_owned() }
            } else {
                Target::Function(self.inside(called))
            };

            self.add(name, target, Role::Definition, None);
        }

        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            if Some(child) != name {
                self.visit(child, depth + 1);
            }
        }

        self.variables = outer;
    }

    /// Takes the name this node itself declares or uses; its children are walked after it.
    fn name_in(&mut self, node: Node<'_>) {
        match node.kind() {
            "object_creation_expression" => {
                if let Some(class) = node.named_child(0) {
                    self.refer(class, Role::New);
                }
            }
            "base_clause" | "class_interface_clause" => self.refer_to_all(node, Role::Extends),
            "use_declaration" => self.refer_to_all(node, Role::Trait),
            "named_type" => self.refer_to_all(node, Role::Type),
            "attribute" => {
                if let Some(class) = node.named_child(0) {
                    self.refer(class, Role::Attribute);
                }
            }
            "binary_expression" => {
                if node.child_by_field_name("operator").is_some_and(|operator| operator.kind() == "instanceof")
                    && let Some(class) = node.child_by_field_name("right")
                {
                    self.refer(class, Role::Named);
                }
            }
            "simple_parameter" | "variadic_parameter" => self.parameter(node),
            "property_promotion_parameter" => {
                self.parameter(node);
                self.declare_property(node.child_by_field_name("name"));
            }
            "property_element" => self.declare_property(node.child_by_field_name("name")),
            "const_element" | "enum_case" => self.declare_constant(node),
            "assignment_expression" => self.assignment(node),
            "function_call_expression" => self.call(node),
            "member_call_expression" | "nullsafe_member_call_expression" => self.member(node, true),
            "member_access_expression" | "nullsafe_member_access_expression" => self.member(node, false),
            "scoped_call_expression" | "scoped_property_access_expression" | "class_constant_access_expression" => {
                self.scoped(node);
            }
            _ => {}
        }
    }

    fn parameter(&mut self, node: Node<'_>) {
        let Some(name) = node.child_by_field_name("name") else { return };
        let variable = self.text(name).to_owned();

        match self.single_type(node) {
            Some(class) if node.kind() != "variadic_parameter" => {
                self.variables.insert(variable, Held { class, is_proven: false });
            }
            _ => {
                self.variables.remove(&variable);
            }
        }
    }

    fn declare_property(&mut self, name: Option<Node<'_>>) {
        if let Some(name) = name {
            let target = Target::Property {
                owner: self.class.clone(),
                name: self.text(name).trim_start_matches('$').to_owned(),
            };

            self.add(name, target, Role::Definition, None);
        }
    }

    fn declare_constant(&mut self, node: Node<'_>) {
        let named = node.child_by_field_name("name").or_else(|| node.named_child(0));

        if let (Some(name), Some(owner)) = (named, self.class.clone()) {
            let target = Target::Constant { owner: Some(owner), name: self.text(name).to_owned() };

            self.add(name, target, Role::Definition, None);
        }
    }

    fn assignment(&mut self, node: Node<'_>) {
        let Some(left) = node.child_by_field_name("left").filter(|left| left.kind() == "variable_name") else {
            return;
        };
        let variable = self.text(left).to_owned();
        let made = node
            .child_by_field_name("right")
            .filter(|right| right.kind() == "object_creation_expression")
            .and_then(|right| right.named_child(0))
            .filter(|class| matches!(class.kind(), "name" | "qualified_name" | "relative_name"))
            .and_then(|class| {
                let (mut wholes, doubt) = self.resolve(class);

                doubt.is_none().then(|| wholes.pop()).flatten()
            });

        match made {
            Some(class) => self.variables.insert(variable, Held { class, is_proven: true }),
            None => self.variables.remove(&variable),
        };
    }

    fn call(&mut self, node: Node<'_>) {
        let Some(function) = node.child_by_field_name("function") else { return };

        if !matches!(function.kind(), "name" | "qualified_name" | "relative_name") {
            return;
        }

        let written = self.text(function);
        let imported = self.function_imports.get(&written.to_lowercase()).cloned();
        let whole = imported.unwrap_or_else(|| match written.strip_prefix('\\') {
            Some(whole) => whole.to_owned(),
            None => self.inside(written),
        });

        self.add(function, Target::Function(whole), Role::Call, None);
    }

    /// The class of the value left of an arrow, and why that is not sure.
    fn receiver(&self, object: Node<'_>) -> (Option<String>, Option<Doubt>) {
        let held = match object.kind() {
            "variable_name" if self.text(object) == "$this" => return (self.class.clone(), None),
            "variable_name" => self.variables.get(self.text(object)).cloned(),
            "member_access_expression" => {
                let is_own = object.child_by_field_name("object").is_some_and(|inner| self.text(inner) == "$this");
                let property = object.child_by_field_name("name").map(|name| self.text(name));

                property
                    .filter(|_| is_own)
                    .and_then(|property| self.properties.get(property))
                    .map(|class| Held { class: class.clone(), is_proven: false })
            }
            _ => None,
        };

        match held {
            Some(Held { class, is_proven }) => (Some(class), (!is_proven).then_some(Doubt::DeclaredType)),
            None => (None, Some(Doubt::UnknownReceiver)),
        }
    }

    fn member(&mut self, node: Node<'_>, is_call: bool) {
        let (Some(object), Some(name)) = (node.child_by_field_name("object"), node.child_by_field_name("name")) else {
            return;
        };

        if name.kind() != "name" {
            return;
        }

        let (owner, doubt) = self.receiver(object);
        let called = self.text(name).to_owned();

        if is_call {
            self.add(name, Target::Method { owner, name: called }, Role::Call, doubt);
        } else {
            self.add(name, Target::Property { owner, name: called }, Role::Access, doubt);
        }
    }

    /// What stands around a double colon.
    fn scoped(&mut self, node: Node<'_>) {
        let scope = node.child_by_field_name("scope").or_else(|| node.named_child(0));
        let name = node.child_by_field_name("name").or_else(|| node.named_child(1));
        let (Some(scope), Some(name)) = (scope, name) else { return };
        let is_call = node.kind() == "scoped_call_expression";
        let is_written = matches!(scope.kind(), "name" | "qualified_name" | "relative_name" | "relative_scope");
        let (owner, doubt) = if is_written {
            let (mut wholes, doubt) = self.resolve(scope);

            if scope.kind() != "relative_scope" {
                let role = if is_call { Role::StaticCall } else { Role::Access };

                for whole in &wholes {
                    self.add(scope, Target::Class(whole.clone()), role, doubt);
                }
            }

            (wholes.pop(), doubt)
        } else {
            self.receiver(scope)
        };
        let called = self.text(name).trim_start_matches('$').to_owned();

        match node.kind() {
            "scoped_call_expression" if name.kind() == "name" => {
                self.add(name, Target::Method { owner, name: called }, Role::Call, doubt);
            }
            "scoped_property_access_expression" if name.kind() == "variable_name" => {
                self.add(name, Target::Property { owner, name: called }, Role::Access, doubt);
            }
            "class_constant_access_expression" if name.kind() == "name" && !called.eq_ignore_ascii_case("class") => {
                self.add(name, Target::Constant { owner, name: called }, Role::Access, doubt);
            }
            _ => {}
        }
    }
}

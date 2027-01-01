//! The names of a C#, Python, Go, Java or Rust file. A name is where it can come from and the name, such as
//! `billing/invoice#Invoice`; a name that may come from more places than one holds them all, as `A|B#Invoice`.

use std::collections::{HashMap, HashSet};
use std::time::{Duration, Instant};

use tree_sitter::{Language, Node, ParseOptions, ParseState, Parser};

use super::{Doubt, NAMES_A_FILE_MOST, Names, Occurrence, Role, SOURCE_BYTES_MOST, Target};

/// How deep a tree is followed, and how many of its nodes.
const DEPTH_MOST: usize = 256;
const NODES_MOST: usize = 100_000;

/// The longest one file may take to be read by the grammar.
const PARSE_TIME: Duration = Duration::from_millis(250);

/// The languages read here.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Tongue {
    /// C#.
    CSharp,
    /// Python.
    Python,
    /// Go.
    Go,
    /// Java.
    Java,
    /// Rust.
    Rust,
}

impl Tongue {
    /// The language of this file, when it is one of these.
    pub fn of(path: &str) -> Option<Self> {
        match path.rsplit_once('.')?.1 {
            "cs" => Some(Self::CSharp),
            "py" => Some(Self::Python),
            "go" => Some(Self::Go),
            "java" => Some(Self::Java),
            "rs" => Some(Self::Rust),
            _ => None,
        }
    }

    /// How the names of its files end.
    pub fn endings(self) -> &'static [&'static str] {
        match self {
            Self::CSharp => &[".cs"],
            Self::Python => &[".py"],
            Self::Go => &[".go"],
            Self::Java => &[".java"],
            Self::Rust => &[".rs"],
        }
    }

    fn grammar(self) -> Language {
        match self {
            Self::CSharp => tree_sitter_c_sharp::LANGUAGE.into(),
            Self::Python => tree_sitter_python::LANGUAGE.into(),
            Self::Go => tree_sitter_go::LANGUAGE.into(),
            Self::Java => tree_sitter_java::LANGUAGE.into(),
            Self::Rust => tree_sitter_rust::LANGUAGE.into(),
        }
    }

    /// Where a file's own names come from, when the file does not say so itself.
    fn scope_of(self, path: &str) -> String {
        let folder = path.rsplit_once('/').map_or("", |(folder, _)| folder);
        let stem = path.rsplit_once('.').map_or(path, |(stem, _)| stem);

        match self {
            Self::Go => folder.to_owned(),
            Self::Python => stem.strip_suffix("/__init__").unwrap_or(stem).to_owned(),
            Self::Rust => {
                ["/mod", "/lib", "/main"].iter().find_map(|last| stem.strip_suffix(last)).unwrap_or(stem).to_owned()
            }
            Self::CSharp | Self::Java => String::new(),
        }
    }
}

/// The names of this source; partial when the file is too large, too slow or broken.
pub fn names(tongue: Tongue, path: &str, source: &str) -> Names {
    let partial = Names { is_partial: true, ..Names::default() };
    let mut parser = Parser::new();

    if source.len() > SOURCE_BYTES_MOST || parser.set_language(&tongue.grammar()).is_err() {
        return partial;
    }

    let end = Instant::now() + PARSE_TIME;
    let bytes = source.as_bytes();
    let mut late = |_: &ParseState| Instant::now() > end;
    let options = ParseOptions::new().progress_callback(&mut late);
    let parsed = parser.parse_with_options(&mut |at, _| bytes.get(at..).unwrap_or_default(), None, Some(options));
    let Some(tree) = parsed else { return partial };
    let root = tree.root_node();
    let mut walk = Walk {
        tongue: Some(tongue),
        source,
        scope: tongue.scope_of(path),
        is_partial: root.has_error(),
        ..Walk::default()
    };

    walk.collect(root, 0);
    walk.visit(root, 0);

    Names { occurrences: walk.occurrences, is_partial: walk.is_partial }
}

/// What holds at the place the walk has reached.
#[derive(Default)]
struct Walk<'a> {
    tongue: Option<Tongue>,
    source: &'a str,
    scope: String,
    /// What a name the file imports or declares stands for.
    bound: HashMap<String, String>,
    /// The names that stand for a whole module or package.
    modules: HashMap<String, String>,
    /// The places that give all their names away.
    wide: Vec<String>,
    class: Option<String>,
    values: HashMap<String, (String, bool)>,
    hidden: HashSet<String>,
    occurrences: Vec<Occurrence>,
    nodes: usize,
    is_partial: bool,
}

fn is_name(node: Node<'_>) -> bool {
    matches!(node.kind(), "identifier" | "type_identifier")
}

/// Whether this declares a type, or what stands for one.
fn is_type_declaration(tongue: Tongue, kind: &str) -> bool {
    match tongue {
        Tongue::CSharp => matches!(
            kind,
            "class_declaration"
                | "interface_declaration"
                | "struct_declaration"
                | "record_declaration"
                | "enum_declaration"
        ),
        Tongue::Java => {
            matches!(kind, "class_declaration" | "interface_declaration" | "record_declaration" | "enum_declaration")
        }
        Tongue::Python => kind == "class_definition",
        Tongue::Go => kind == "type_spec",
        Tongue::Rust => matches!(kind, "struct_item" | "enum_item" | "trait_item" | "type_item"),
    }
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
        let end = start.column + self.text(node).len();

        self.occurrences.push(Occurrence { target, role, doubt, line: start.row, start: start.column, end });
    }

    /// The name as it stands in the scope of this file.
    fn own(&self, name: &str) -> String {
        format!("{}#{name}", self.scope)
    }

    /// Every place a name that is neither imported nor declared here may come from.
    fn reachable(&self, name: &str) -> String {
        let mut scopes = vec![self.scope.as_str()];

        scopes.extend(self.wide.iter().map(String::as_str));

        format!("{}#{name}", scopes.join("|"))
    }

    /// Binds what the file imports and declares, as a name may be used above its line.
    fn collect(&mut self, node: Node<'_>, depth: usize) {
        let Some(tongue) = self.tongue else { return };

        self.nodes += 1;

        if depth > DEPTH_MOST || self.nodes > NODES_MOST {
            self.is_partial = true;

            return;
        }

        match (tongue, node.kind()) {
            (Tongue::CSharp, "namespace_declaration" | "file_scoped_namespace_declaration") => {
                if let Some(name) = node.child_by_field_name("name") {
                    self.scope = self.text(name).to_owned();
                }
            }
            (Tongue::Java, "package_declaration") => {
                if let Some(name) = node.named_child(0) {
                    self.scope = self.text(name).to_owned();
                }
            }
            (Tongue::CSharp, "using_directive") => return self.using(node),
            (Tongue::Java, "import_declaration") => return self.java_import(node),
            (Tongue::Python, "import_statement" | "import_from_statement") => return self.python_import(node),
            (Tongue::Go, "import_spec") => return self.go_import(node),
            (Tongue::Rust, "use_declaration") => {
                if let Some(argument) = node.child_by_field_name("argument") {
                    self.rust_use(argument, "", depth);
                }

                return;
            }
            (_, kind) if is_type_declaration(tongue, kind) => {
                if let Some(name) = node.child_by_field_name("name") {
                    let (called, whole) = (self.text(name).to_owned(), self.own(self.text(name)));

                    self.bound.insert(called, whole);
                }
            }
            _ => {}
        }

        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            self.collect(child, depth + 1);
        }
    }

    fn bind(&mut self, written: Node<'_>, called: &str, whole: String) {
        self.add(written, Target::Class(whole.clone()), Role::Import, None);
        self.bound.insert(called.to_owned(), whole);
    }

    fn using(&mut self, node: Node<'_>) {
        let alias = node.child_by_field_name("name");
        let mut cursor = node.walk();
        let Some(path) = node
            .named_children(&mut cursor)
            .filter(|child| Some(*child) != alias)
            .find(|child| matches!(child.kind(), "identifier" | "qualified_name"))
        else {
            return;
        };

        match alias {
            Some(alias) => {
                if let Some((scope, name)) = self.text(path).rsplit_once('.') {
                    let written = path.child_by_field_name("name").unwrap_or(path);
                    let (called, whole) = (self.text(alias).to_owned(), format!("{scope}#{name}"));

                    self.bind(written, &called, whole);
                }
            }
            None => self.wide.push(self.text(path).to_owned()),
        }
    }

    fn java_import(&mut self, node: Node<'_>) {
        let mut cursor = node.walk();
        let is_wide = node.named_children(&mut cursor).any(|child| child.kind() == "asterisk");
        let Some(path) = node.named_child(0) else { return };

        if is_wide {
            self.wide.push(self.text(path).to_owned());
        } else if let (Some(scope), Some(name)) = (path.child_by_field_name("scope"), path.child_by_field_name("name"))
        {
            let (called, whole) =
                (self.text(name).to_owned(), format!("{}#{called}", self.text(scope), called = self.text(name)));

            self.bind(name, &called, whole);
        }
    }

    /// The path of a Python module as it is written, from the project when it says how far up it starts.
    fn module(&self, written: &str) -> String {
        let dots = written.len() - written.trim_start_matches('.').len();
        let rest = written.trim_start_matches('.').replace('.', "/");

        if dots == 0 {
            return rest;
        }

        let mut steps: Vec<&str> = self.scope.split('/').collect();

        steps.truncate(steps.len().saturating_sub(dots));
        steps.extend(Some(rest.as_str()).filter(|rest| !rest.is_empty()));

        steps.join("/")
    }

    fn python_import(&mut self, node: Node<'_>) {
        let from = node.child_by_field_name("module_name").map(|name| self.module(self.text(name)));
        let mut cursor = node.walk();

        for one in node.children_by_field_name("name", &mut cursor) {
            let written = one.child_by_field_name("name").unwrap_or(one);
            let called = one.child_by_field_name("alias").map_or_else(|| self.text(written), |alias| self.text(alias));

            match &from {
                Some(module) => {
                    let whole = format!("{module}#{}", self.text(written));

                    self.bind(written, called, whole);
                }
                None => {
                    let module = self.module(self.text(written));

                    self.modules.insert(called.to_owned(), module);
                }
            }
        }
    }

    fn go_import(&mut self, node: Node<'_>) {
        let Some(path) = node.child_by_field_name("path") else { return };
        let path = self.text(path).trim_matches(['"', '`']);
        let called = node
            .child_by_field_name("name")
            .map_or_else(|| path.rsplit('/').next().unwrap_or(path), |name| self.text(name));

        self.modules.insert(called.to_owned(), path.to_owned());
    }

    /// The module a Rust path names, from the project where it says where it starts.
    fn rust_path(&self, written: &str) -> String {
        let mut steps: Vec<&str> = Vec::new();

        for step in written.split("::") {
            match step {
                "crate" => {}
                "self" => steps = self.scope.split('/').collect(),
                "super" => {
                    if steps.is_empty() {
                        steps = self.scope.split('/').collect();
                    }

                    steps.pop();
                }
                step => steps.push(step),
            }
        }

        steps.join("/")
    }

    fn rust_use(&mut self, node: Node<'_>, prefix: &str, depth: usize) {
        if depth > DEPTH_MOST {
            return;
        }

        let joined = |rest: &str| if prefix.is_empty() { rest.to_owned() } else { format!("{prefix}::{rest}") };

        match node.kind() {
            "scoped_use_list" => {
                let path = node.child_by_field_name("path").map_or("", |path| self.text(path));
                let inner = joined(path);

                if let Some(list) = node.child_by_field_name("list") {
                    let mut cursor = list.walk();

                    for one in list.named_children(&mut cursor) {
                        self.rust_use(one, &inner, depth + 1);
                    }
                }
            }
            "use_as_clause" => {
                let (Some(path), Some(alias)) = (node.child_by_field_name("path"), node.child_by_field_name("alias"))
                else {
                    return;
                };
                let whole = joined(self.text(path));

                self.rust_bind(path.child_by_field_name("name").unwrap_or(path), &whole, self.text(alias));
            }
            "scoped_identifier" => {
                if let Some(name) = node.child_by_field_name("name") {
                    let whole = joined(self.text(node));

                    self.rust_bind(name, &whole, self.text(name));
                }
            }
            "identifier" => {
                let whole = joined(self.text(node));

                self.rust_bind(node, &whole, self.text(node));
            }
            _ => {}
        }
    }

    fn rust_bind(&mut self, written: Node<'_>, path: &str, called: &str) {
        let (module, name) = path.rsplit_once("::").unwrap_or(("", path));
        let whole = format!("{}#{name}", self.rust_path(module));

        // A use may name a module as well as what a module holds.
        self.modules.insert(called.to_owned(), self.rust_path(path));
        self.bind(written, called, whole);
    }

    fn visit(&mut self, node: Node<'_>, depth: usize) {
        let Some(tongue) = self.tongue else { return };

        self.nodes += 1;

        if depth > DEPTH_MOST || self.nodes > 2 * NODES_MOST {
            self.is_partial = true;

            return;
        }

        let kind = node.kind();

        if matches!(
            kind,
            "using_directive" | "import_declaration" | "use_declaration" | "import_statement" | "import_from_statement"
        ) {
            return;
        }

        let outer = (self.class.clone(), self.values.clone(), self.hidden.clone());

        match kind {
            _ if is_type_declaration(tongue, kind) => self.type_declaration(node),
            "impl_item" => self.class = node.child_by_field_name("type").and_then(|name| self.class_of(name)),
            "method_declaration"
            | "method_elem"
            | "function_definition"
            | "function_declaration"
            | "function_item"
            | "function_signature_item"
            | "constructor_declaration" => self.function(node),
            "property_declaration" => self.member_declaration(node.child_by_field_name("name"), false),
            "field_declaration" => self.fields(node),
            "enum_member_declaration" | "enum_constant" | "enum_variant" => {
                self.member_declaration(node.child_by_field_name("name"), true);
            }
            "const_item" | "static_item" | "const_spec" => self.value_declaration(node),
            "parameter" | "formal_parameter" | "parameter_declaration" | "typed_parameter" => self.typed(node),
            "variable_declaration"
            | "local_variable_declaration"
            | "let_declaration"
            | "short_var_declaration"
            | "assignment" => self.local(node),
            "member_access_expression" => self.member(node, "expression", "name"),
            "attribute" if tongue == Tongue::Python => self.member(node, "object", "attribute"),
            "selector_expression" => self.member(node, "operand", "field"),
            "field_access" => self.member(node, "object", "field"),
            "method_invocation" => self.invocation(node),
            "field_expression" => self.member(node, "value", "field"),
            "scoped_identifier" if tongue == Tongue::Rust => self.scoped(node),
            "qualified_type" => self.qualified(node),
            _ if is_name(node) => self.refer(node),
            _ => {}
        }

        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            self.visit(child, depth + 1);
        }

        // A local name lasts as long as the function or type it stands in.
        if is_type_declaration(tongue, kind)
            || matches!(
                kind,
                "impl_item"
                    | "method_declaration"
                    | "function_definition"
                    | "function_declaration"
                    | "function_item"
                    | "constructor_declaration"
            )
        {
            (self.class, self.values, self.hidden) = outer;
        }
    }

    fn type_declaration(&mut self, node: Node<'_>) {
        if let Some(name) = node.child_by_field_name("name") {
            let whole = self.own(self.text(name));

            self.add(name, Target::Class(whole.clone()), Role::Definition, None);
            self.class = Some(whole);
        }
    }

    /// The type a written name means.
    fn class_of(&self, node: Node<'_>) -> Option<String> {
        let tongue = self.tongue?;

        match node.kind() {
            "pointer_type" | "reference_type" | "generic_type" => {
                self.class_of(node.child_by_field_name("type").or_else(|| node.named_child(0))?)
            }
            "type" => self.class_of(node.named_child(0)?),
            "qualified_type" => {
                let package = node.child_by_field_name("package")?;
                let name = node.child_by_field_name("name")?;

                Some(format!("{}#{}", self.modules.get(self.text(package))?, self.text(name)))
            }
            "identifier" | "type_identifier" => {
                let written = self.text(node);

                self.bound.get(written).cloned().or_else(|| (tongue != Tongue::Python).then(|| self.reachable(written)))
            }
            _ => None,
        }
    }

    fn function(&mut self, node: Node<'_>) {
        let receiver = node.child_by_field_name("receiver").and_then(|receivers| receivers.named_child(0));

        if let Some(receiver) = receiver {
            self.class = receiver.child_by_field_name("type").and_then(|name| self.class_of(name));
        }

        let Some(name) = node.child_by_field_name("name") else { return };
        let called = self.text(name).to_owned();

        if node.kind() == "constructor_declaration" {
            self.refer(name);
        } else if let Some(owner) = self.class.clone() {
            self.add(name, Target::Method { owner: Some(owner), name: called }, Role::Definition, None);
        } else {
            let whole = self.own(&called);

            self.add(name, Target::Class(whole.clone()), Role::Definition, None);
            self.bound.insert(called, whole);
        }
    }

    fn member_declaration(&mut self, name: Option<Node<'_>>, is_constant: bool) {
        let (Some(name), Some(owner)) = (name, self.class.clone()) else { return };
        let called = self.text(name).to_owned();
        let target = if is_constant {
            Target::Constant { owner: Some(owner), name: called }
        } else {
            Target::Property { owner: Some(owner), name: called }
        };

        self.add(name, target, Role::Definition, None);
    }

    /// A field of a type, which holds its value for the methods of that type.
    fn fields(&mut self, node: Node<'_>) {
        let mut cursor = node.walk();
        let held: Vec<Node<'_>> = node.named_children(&mut cursor).collect();
        let declaration = held.iter().find(|child| child.kind() == "variable_declaration").copied().unwrap_or(node);
        let class = declaration.child_by_field_name("type").and_then(|written| self.class_of(written));
        let mut each = declaration.walk();
        let mut names: Vec<Node<'_>> = declaration
            .named_children(&mut each)
            .filter(|child| child.kind() == "variable_declarator")
            .filter_map(|child| child.child_by_field_name("name"))
            .collect();

        if names.is_empty() {
            names.extend(node.child_by_field_name("name"));
        }

        for name in names {
            if let Some(class) = &class {
                self.values.insert(format!("this.{}", self.text(name)), (class.clone(), false));
            }

            self.member_declaration(Some(name), false);
        }
    }

    fn value_declaration(&mut self, node: Node<'_>) {
        let Some(name) = node.child_by_field_name("name") else { return };

        if self.class.is_some() {
            self.member_declaration(Some(name), true);
        } else {
            let whole = self.own(self.text(name));

            self.add(name, Target::Class(whole.clone()), Role::Definition, None);
            self.bound.insert(self.text(name).to_owned(), whole);
        }
    }

    fn hold(&mut self, name: &str, value: Option<(String, bool)>) {
        match value {
            Some(value) => self.values.insert(name.to_owned(), value),
            None => self.values.remove(name),
        };
        self.hidden.insert(name.to_owned());
    }

    fn typed(&mut self, node: Node<'_>) {
        let name = node
            .child_by_field_name("name")
            .or_else(|| node.child_by_field_name("pattern"))
            .or_else(|| node.named_child(0).filter(|child| child.kind() == "identifier"));
        let Some(name) = name else { return };
        let class = node.child_by_field_name("type").and_then(|written| self.class_of(written));

        self.hold(self.text(name), class.map(|class| (class, false)));
    }

    /// The type a value is made of here, when the code says it.
    fn made(&self, value: Node<'_>) -> Option<String> {
        match value.kind() {
            "object_creation_expression" | "composite_literal" | "struct_expression" => {
                self.class_of(value.child_by_field_name("type").or_else(|| value.child_by_field_name("name"))?)
            }
            // A call of a class makes one in Python.
            "call" => self.bound.get(self.text(value.child_by_field_name("function")?)).cloned(),
            "expression_list" => self.made(value.named_child(0)?),
            _ => None,
        }
    }

    fn local(&mut self, node: Node<'_>) {
        let written = node.child_by_field_name("type").and_then(|written| self.class_of(written));
        let mut pairs = Vec::new();
        let mut cursor = node.walk();

        for child in node.named_children(&mut cursor) {
            if child.kind() == "variable_declarator" {
                let name = child.child_by_field_name("name");
                let value = child.child_by_field_name("value").or_else(|| child.named_child(1));

                pairs.push((name, value));
            }
        }

        if pairs.is_empty() {
            let left = node.child_by_field_name("pattern").or_else(|| node.child_by_field_name("left"));
            let name =
                left.and_then(|left| if left.kind() == "expression_list" { left.named_child(0) } else { Some(left) });
            let value = node.child_by_field_name("value").or_else(|| node.child_by_field_name("right"));

            pairs.push((name, value));
        }

        for (name, value) in pairs {
            let Some(name) = name.filter(|name| name.kind() == "identifier") else { continue };
            let made = value.and_then(|value| self.made(value)).map(|class| (class, true));

            self.hold(self.text(name), made.or_else(|| written.clone().map(|class| (class, false))));
        }
    }

    /// The type of the value left of a dot, and why that is not sure.
    fn receiver(&mut self, object: Node<'_>) -> (Option<String>, Option<Doubt>) {
        let written = self.text(object);

        if matches!(written, "this" | "self") {
            return (self.class.clone(), None);
        }

        let field = written.strip_prefix("this.").or_else(|| written.strip_prefix("self."));
        let held = match field {
            Some(field) => self.values.get(&format!("this.{field}")),
            None => self.values.get(written).or_else(|| self.values.get(&format!("this.{written}"))),
        };

        if let Some((class, is_proven)) = held {
            return (Some(class.clone()), (!is_proven).then_some(Doubt::DeclaredType));
        }

        if is_name(object) && !self.hidden.contains(written) {
            if let Some(class) = self.bound.get(written) {
                return (Some(class.clone()), None);
            }

            // A capital names a type of the same package in C# and Java.
            let is_type = matches!(self.tongue, Some(Tongue::CSharp | Tongue::Java))
                && written.starts_with(|first: char| first.is_uppercase());

            if is_type {
                return (Some(self.reachable(written)), None);
            }
        }

        (None, Some(Doubt::UnknownReceiver))
    }

    fn reach(&mut self, object: Node<'_>, name: Node<'_>, is_call: bool) {
        let written = self.text(object);
        let called = self.text(name).to_owned();

        if !self.hidden.contains(written)
            && let Some(module) = self.modules.get(written)
        {
            let role = if is_call { Role::Call } else { Role::Named };
            let target = Target::Class(format!("{module}#{called}"));

            self.add(name, target, role, None);

            return;
        }

        let (owner, doubt) = self.receiver(object);

        if is_call {
            self.add(name, Target::Method { owner, name: called }, Role::Call, doubt);
        } else {
            self.add(name, Target::Property { owner, name: called }, Role::Access, doubt);
        }
    }

    fn member(&mut self, node: Node<'_>, object: &str, name: &str) {
        let (Some(object), Some(name)) = (node.child_by_field_name(object), node.child_by_field_name(name)) else {
            return;
        };
        let is_call = node.parent().is_some_and(|parent| {
            matches!(parent.kind(), "invocation_expression" | "call" | "call_expression")
                && parent.child_by_field_name("function") == Some(node)
        });

        self.reach(object, name, is_call);
    }

    fn invocation(&mut self, node: Node<'_>) {
        let Some(name) = node.child_by_field_name("name") else { return };

        match node.child_by_field_name("object") {
            Some(object) => self.reach(object, name, true),
            None => {
                let target = Target::Method { owner: self.class.clone(), name: self.text(name).to_owned() };

                self.add(name, target, Role::Call, None);
            }
        }
    }

    /// A Rust path such as `Invoice::new` or `money::round`.
    fn scoped(&mut self, node: Node<'_>) {
        let (Some(path), Some(name)) = (node.child_by_field_name("path"), node.child_by_field_name("name")) else {
            return;
        };
        let written = self.text(path);
        let called = self.text(name).to_owned();
        let is_call = node.parent().is_some_and(|parent| parent.kind() == "call_expression");
        let is_type = written.starts_with(|first: char| first.is_uppercase());

        if is_type {
            let owner = if written == "Self" { self.class.clone() } else { self.class_of(path) };

            if let Some(owner) = owner {
                if written != "Self" {
                    self.add(path, Target::Class(owner.clone()), Role::Named, None);
                }

                let target = if is_call {
                    Target::Method { owner: Some(owner), name: called }
                } else {
                    Target::Constant { owner: Some(owner), name: called }
                };

                self.add(name, target, if is_call { Role::Call } else { Role::Access }, None);
            }

            return;
        }

        let module = self.modules.get(written).cloned().unwrap_or_else(|| self.rust_path(written));
        let role = if is_call { Role::Call } else { Role::Named };

        self.add(name, Target::Class(format!("{module}#{called}")), role, None);
    }

    /// A Go type of another package.
    fn qualified(&mut self, node: Node<'_>) {
        if let (Some(whole), Some(name)) = (self.class_of(node), node.child_by_field_name("name")) {
            self.add(name, Target::Class(whole), Role::Type, None);
        }
    }

    /// A use of a type, or of a name the file imports or declares.
    fn refer(&mut self, node: Node<'_>) {
        let Some(tongue) = self.tongue else { return };
        let Some(parent) = node.parent() else { return };
        let written = self.text(node);
        let is_field = |field: &str| parent.child_by_field_name(field) == Some(node);
        // The names of declarations and members are taken where those are read.
        let is_taken = (is_field("name")
            && !matches!(
                parent.kind(),
                "attribute" | "annotation" | "marker_annotation" | "struct_expression" | "generic_name"
            ))
            || is_field("pattern")
            || is_field("field")
            || (tongue == Tongue::Python && parent.kind() == "attribute")
            || matches!(parent.kind(), "scoped_identifier" | "qualified_type" | "qualified_name");

        if is_taken || self.hidden.contains(written) {
            return;
        }

        let is_type = node.kind() == "type_identifier"
            || (tongue == Tongue::CSharp
                && (is_field("type") || matches!(parent.kind(), "base_list" | "type_argument_list" | "attribute")));
        let whole = match self.bound.get(written) {
            Some(whole) => whole.clone(),
            None if is_type => self.reachable(written),
            None => return,
        };
        let role = match parent.kind() {
            "object_creation_expression" | "composite_literal" | "struct_expression" => Role::New,
            "base_list" | "superclass" | "super_interfaces" | "type_list" => Role::Extends,
            "argument_list" if tongue == Tongue::Python => Role::Named,
            "call" | "call_expression" => Role::Call,
            "attribute" | "annotation" | "marker_annotation" => Role::Attribute,
            _ if is_type || is_field("type") || parent.kind() == "type" => Role::Type,
            _ => Role::Named,
        };

        self.add(node, Target::Class(whole), role, None);
    }
}

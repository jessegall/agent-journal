//! The names one source file declares and uses, as its grammar reads them. It runs nothing and keeps nothing.

pub mod php;
pub mod scoped;
pub mod script;

use serde::{Deserialize, Serialize};

/// The most bytes of a file that is read for its names.
pub const SOURCE_BYTES_MOST: usize = 512 * 1024;

/// The most names taken from one file.
pub const NAMES_A_FILE_MOST: usize = 4_096;

/// What a name stands for.
#[derive(Clone, Debug, Deserialize, Eq, PartialEq, Serialize)]
pub enum Target {
    /// A class, interface, trait or enum, by its whole name.
    Class(String),
    /// A function, by its whole name.
    Function(String),
    /// A method of a class; no owner when nothing proves which class is meant.
    Method {
        /// The whole name of the class.
        owner: Option<String>,
        /// The name of the method.
        name: String,
    },
    /// A property of a class; no owner when nothing proves which class is meant.
    Property {
        /// The whole name of the class.
        owner: Option<String>,
        /// The name of the property, without its dollar sign.
        name: String,
    },
    /// A constant or enum case of a class; no owner when nothing proves which class is meant.
    Constant {
        /// The whole name of the class.
        owner: Option<String>,
        /// The name of the constant.
        name: String,
    },
}

/// What a name does where it stands.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
pub enum Role {
    /// It is declared here.
    Definition,
    /// It is imported.
    Import,
    /// An object of it is made.
    New,
    /// It is the type of a value.
    Type,
    /// It is extended or implemented.
    Extends,
    /// A class takes in its trait.
    Trait,
    /// It is used as an attribute.
    Attribute,
    /// It is called on the class.
    StaticCall,
    /// It is called.
    Call,
    /// It is read or written.
    Access,
    /// It is named in another way, such as after `instanceof`.
    Named,
}

/// Why it is not sure that a name means what it seems to mean.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
pub enum Doubt {
    /// Two imports take the same name.
    AmbiguousImport,
    /// Only the declared type of a value says which class it is.
    DeclaredType,
    /// Nothing says which class the value is.
    UnknownReceiver,
    /// The name stands without the namespace of the declaration.
    NoNamespace,
    /// The import names a package or a short path, so which file it means is not known.
    UnresolvedImport,
}

/// One name at one place.
#[derive(Clone, Debug, Deserialize, Eq, PartialEq, Serialize)]
pub struct Occurrence {
    /// What it stands for.
    pub target: Target,
    /// What it does there.
    pub role: Role,
    /// Why it is not sure, when it is not.
    pub doubt: Option<Doubt>,
    /// The line, counted from zero.
    pub line: usize,
    /// Where it begins in the line, in bytes.
    pub start: usize,
    /// Where it ends in the line, in bytes.
    pub end: usize,
}

/// The names of one file.
#[derive(Clone, Debug, Default, Deserialize, Eq, PartialEq, Serialize)]
pub struct Names {
    /// Every declaration and use, in the order of the file.
    pub occurrences: Vec<Occurrence>,
    /// Whether a part of the file could not be read, so names may be left out.
    pub is_partial: bool,
}

/// The endings of the files that are read with the grammar of this file; none when no grammar reads it.
pub(crate) fn family_of(path: &str) -> &'static [&'static str] {
    if path.ends_with(".php") {
        &[".php"]
    } else if script::ENDINGS.iter().any(|ending| path.ends_with(ending)) {
        &script::ENDINGS
    } else if let Some(tongue) = scoped::Tongue::of(path) {
        tongue.endings()
    } else {
        &[]
    }
}

/// The names of this file, read with the grammar its ending asks for.
pub fn names(path: &str, source: &str) -> Names {
    if path.ends_with(".php") {
        php::names(source)
    } else if let Some(tongue) = scoped::Tongue::of(path) {
        scoped::names(tongue, path, source)
    } else if !family_of(path).is_empty() {
        script::names(path, source)
    } else {
        Names::default()
    }
}

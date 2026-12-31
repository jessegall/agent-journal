//! What a tool reaches outside the folder its agent stays in, the same as PHP finds
//! (Domain\Core\Agents\Support\FolderReach and PathWordReader).

use serde::Deserialize;
use shell::{Dialect, Outcome, Segment, ShellLine, ValueType};

use crate::places::{comparable, folded, from_root, is_in, spelled_length};
use crate::private::{holds_sign_ins, is_private, is_sign_in};
use crate::tool::{ToolType, ToolUse};
use crate::walk::{is_folder_name, walks};
use crate::words::{Command, MOST_WORK, commands_of};

/// The first folders of a path on the machine, as they are compared. An argument that starts elsewhere, such as a search
/// pattern like /hooks/journal, is no path.
const MACHINE_ROOTS: [&str; 19] = [
    "users",
    "home",
    "private",
    "tmp",
    "var",
    "etc",
    "opt",
    "volumes",
    "usr",
    "system",
    "library",
    "applications",
    "mnt",
    "srv",
    "root",
    "media",
    "data",
    "run",
    "proc",
];

/// The commands whose first word is the text they look for.
const SEARCHES: [&str; 6] = ["grep", "egrep", "fgrep", "rg", "ag", "ack"];

/// The options of a search that names its text elsewhere or looks for none.
const OPTIONS_WITHOUT_TEXT: [&str; 3] = ["-f", "--file", "--files"];

/// The commands, next to the searches, that take a whole folder.
const FOLDER_COMMANDS: [&str; 15] =
    ["cd", "pushd", "ls", "tree", "find", "fd", "du", "rm", "cp", "mv", "ln", "rsync", "tar", "chmod", "chown"];

/// The commands that run the command after them.
const CARRIERS: [&str; 9] = ["sudo", "env", "command", "time", "timeout", "nice", "nohup", "xargs", "git"];

/// The tool that searches the contents of the files in a folder.
const SEARCH_TOOL: &str = "Grep";

/// The programs that run containers, whose arguments name paths of the machine and paths in a container.
const CONTAINER_PROGRAMS: [&str; 3] = ["docker", "docker-compose", "podman"];

/// The fields in which a tool that reads or changes files names them.
const FILE_FIELDS: [&str; 3] = ["file_path", "notebook_path", "path"];

/// The most paths outside that are named.
const MOST_NAMED: usize = 32;

/// The most files one patch may change.
pub(crate) const MOST_PATCH_FILES: usize = 1000;

/// What opens the line of a patch that names a file.
const PATCH_FILES: [&str; 4] = ["*** Add File: ", "*** Update File: ", "*** Delete File: ", "*** Move to: "];

/// What ends a path in a line that is not split.
const PATH_ENDS: [char; 15] = [' ', '\t', '\n', '\r', '\'', '"', '`', ';', '|', '&', '<', '>', '(', ')', '$'];

/// What may stand right before a path in a line that is not split.
const BEFORE_PATH: [char; 14] = [' ', '\t', '\n', '\r', '\'', '"', '=', ':', ';', '|', '&', '<', '>', '('];

/// Where an agent that has to stay in its folder may go.
#[derive(Clone, Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Reach {
    /// The folder it stays in.
    pub folder: String,
    /// The folder its run started in, where its processes run.
    start_folder: String,
    /// The home folder of its user.
    home: String,
    /// The folders outside its own that it may use as well, such as those of the caches of its tools.
    open_folders: Vec<String>,
    /// What was named to it outside its folder, which it may read.
    named_folders: Vec<String>,
    /// Whether it may read everything outside that is not private.
    reads_outside: bool,
    /// The folders in which a run saves what its tools gave.
    output_folders: Vec<String>,
    /// The folders in a home folder that a program of an agent keeps its own things in.
    driver_folders: Vec<String>,
}

/// What a tool reaches outside.
#[derive(Debug, Default, Eq, PartialEq)]
pub struct Outside {
    /// Whether the tool only reads.
    pub only_reads: bool,
    /// Each path as it was named.
    pub named: Vec<String>,
    /// Whether one of them is private by its whole path.
    pub has_private: bool,
    /// The folders whose whole contents the tool would go through where that is not allowed.
    pub walked: Vec<String>,
    /// The runs whose saved output the tool uses, by the name that stands for it: it is open when the run is the agent's.
    pub outputs: Vec<(String, String)>,
    /// Why it cannot be told where the tool goes, so it is refused; none when that was told.
    pub unchecked: Option<Unchecked>,
}

/// Why it cannot be told where a tool goes.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Unchecked {
    /// It asks for more work than is done for one tool.
    TooMuch,
    /// Its line cannot be read.
    Unread,
}

/// How a tool may use a place outside.
#[derive(Clone, Copy)]
struct Use<'reach> {
    reach: &'reach Reach,
    only_reads: bool,
}

impl Reach {
    /// Whether a tool's named targets stay in the reported working folder before the run has a folder of its own.
    pub fn stays_in_current_folder(tool: &ToolUse) -> bool {
        let Some(current) = tool.folder.as_deref().filter(|folder| folder.starts_with('/')) else {
            return false;
        };
        let reach = Self::only_within(from_root(current));

        let outside = match tool.sort {
            ToolType::Shell => {
                let Some(command) = field_of(tool, "command") else { return false };
                let line = ShellLine::read(command, Dialect::Bash);

                if line.outcome != Outcome::Complete {
                    return false;
                }

                reach.outside_of_line(&line, current, false)
            }
            ToolType::Write => {
                let files = files_of(tool);

                if files.is_empty() || files.len() > MOST_PATCH_FILES {
                    return false;
                }

                reach.outside_of_files(&files, current, false)
            }
            _ => return false,
        };

        !reach.refuses(&outside)
    }

    /// Whether a tool that reads stays inside the folder with every path it names; a line also has to name each one.
    pub fn reads_inside(folder: &str, tool: &ToolUse) -> bool {
        let reach = Self::only_within(from_root(folder));

        if tool.sort == ToolType::Shell && !reach.spells_out_its_paths(tool) {
            return false;
        }

        reach.outside_of(tool, true).is_some_and(|outside| !reach.refuses(&outside))
    }

    /// Whether nothing the line reads is left to the moment it runs: no unknown word, pattern of hidden names, brace,
    /// home folder, path in an option or step out of the folder.
    fn spells_out_its_paths(&self, tool: &ToolUse) -> bool {
        let (Some(command), Some(current)) = (field_of(tool, "command"), tool.folder.as_deref()) else {
            return false;
        };
        let line = ShellLine::read(command, Dialect::Bash);

        if line.outcome != Outcome::Complete || line.segments.iter().any(expands_as_it_runs) {
            return false;
        }

        let Some(commands) = commands_of(&line, current) else {
            return false;
        };

        commands.iter().all(|command| {
            let mut words = command.arguments.iter().chain(&command.targets);
            let is_moved = !is_among(&["cd", "pushd"], command.program.as_deref())
                || command.arguments.iter().flatten().any(|word| !word.starts_with('-'));

            is_moved
                && !is_among(&["xargs"], command.program.as_deref())
                && words.all(|word| word.as_deref().is_some_and(|word| self.keeps_inside(word, &command.folder)))
        })
    }

    /// Whether the word cannot lead out of the folder in a way the paths of a line do not show.
    fn keeps_inside(&self, word: &str, current: &str) -> bool {
        let is_option_with_path = word.starts_with('-') && !word.contains('=') && word.contains('/');
        let steps_up = word.split('/').any(|step| step == "..");

        !word.starts_with('~')
            && !is_option_with_path
            && (!steps_up || is_in(&self.folder, &from_root(&format!("{current}/{word}"))))
    }

    /// An agent that may use this folder and nothing else.
    fn only_within(folder: String) -> Self {
        Self {
            start_folder: folder.clone(),
            folder,
            home: String::new(),
            open_folders: Vec::new(),
            named_folders: Vec::new(),
            reads_outside: false,
            output_folders: Vec::new(),
            driver_folders: Vec::new(),
        }
    }

    /// What the tool reaches outside the folder; none for a tool this cannot tell of.
    pub fn outside_of(&self, tool: &ToolUse, is_read_only: bool) -> Option<Outside> {
        // A tool of the journal starts its command as a process, which runs there wherever the shell stands.
        if tool.sort == ToolType::Journal {
            let line = ShellLine::read(field_of(tool, "command")?, Dialect::Bash);

            return Some(self.outside_of_line(&line, &self.start_folder, is_read_only));
        }

        let current = tool.folder.as_deref()?;

        let mut outside = match tool.sort {
            ToolType::Shell => {
                let line = ShellLine::read(field_of(tool, "command")?, Dialect::Bash);

                self.outside_of_line(&line, current, is_read_only)
            }
            ToolType::Read | ToolType::Write => {
                let only_reads = tool.sort == ToolType::Read;
                let files = files_of(tool);

                if files.len() > MOST_PATCH_FILES {
                    return Some(Outside { only_reads, unchecked: Some(Unchecked::TooMuch), ..Outside::default() });
                }

                let mut outside = self.outside_of_files(&files, current, only_reads);

                if only_reads && tool.name.as_deref() == Some(SEARCH_TOOL) {
                    self.walk_of_search(tool, current, &mut outside);
                }

                outside
            }
            _ => return None,
        };

        // The folder a tool stands in is a path like any other.
        let using = Use { reach: self, only_reads: outside.only_reads };
        using.add(&mut outside, current, &from_root(current));

        Some(outside)
    }

    /// Adds the folder a search tool goes through, when that is not allowed.
    fn walk_of_search(&self, tool: &ToolUse, current: &str, outside: &mut Outside) {
        let named = field_of(tool, "path").map(str::trim).filter(|path| !path.is_empty());
        let written = named.unwrap_or(current);
        let path = self.path_of_file(written, current);

        if !is_folder_name(&path) {
            return;
        }

        Use { reach: self, only_reads: true }.walk(outside, written, &path);
    }

    /// The full path of a file a tool names, one without it read from the folder the agent stands in.
    fn path_of_file(&self, file: &str, current: &str) -> String {
        let is_whole = file.starts_with('/') || self.is_from_home(file);

        if is_whole { self.whole_of(file) } else { from_root(&format!("{current}/{file}")) }
    }

    /// The paths of the line outside, as the line wrote them. Of a command that runs in such a folder outside, each word
    /// is read as a path in it.
    pub fn outside_of_line(&self, line: &ShellLine<'_>, current: &str, only_reads: bool) -> Outside {
        let using = Use { reach: self, only_reads };
        let mut outside = Outside { only_reads, ..Outside::default() };

        if matches!(line.outcome, Outcome::Invalid | Outcome::LimitExceeded) {
            outside.unchecked = Some(Unchecked::Unread);

            return outside;
        }

        if line.outcome == Outcome::Unsupported {
            match self.written_in(line.source) {
                Some(paths) => paths.iter().for_each(|path| using.add(&mut outside, path, &self.whole_of(path))),
                None => outside.unchecked = Some(Unchecked::TooMuch),
            }

            return outside;
        }

        let Some(commands) = commands_of(line, current) else {
            outside.unchecked = Some(Unchecked::TooMuch);

            return outside;
        };
        let mut work_left = MOST_WORK;
        let is_handed_on = commands.iter().any(|command| is_among(&["xargs"], command.program.as_deref()));

        for command in &commands {
            let folder = self.whole_of(&command.folder);
            let is_open_to_read = using.may_be_open(&folder) || (only_reads && self.reads_outside);
            let holds_private = !is_in(&self.folder, &folder) && holds_sign_ins(&folder);
            let runs_outside = holds_private || (!self.may_use(&folder) && is_open_to_read);
            let words = path_words_of(command);
            let arguments = words.len() - command.targets.iter().flatten().count();
            let mut roots = Vec::new();

            for (place, word) in words.into_iter().enumerate() {
                let Some(left) = work_left.checked_sub(command.folder.len() + word.len()) else {
                    outside.unchecked = Some(Unchecked::TooMuch);

                    return outside;
                };
                work_left = left;

                if let Some(path) = self.path_in(word, &command.folder, runs_outside) {
                    using.add(&mut outside, word, &path);

                    if place < arguments {
                        roots.push((word, path));
                    }
                }
            }

            if !walks(command, is_handed_on) {
                continue;
            }

            if roots.is_empty() {
                roots.push((command.folder.as_str(), folder));
            }

            for (name, path) in roots {
                using.walk(&mut outside, name, &path);
            }
        }

        outside
    }

    /// The files outside, as they were named. One without a full path is read from the folder the agent stands in.
    pub fn outside_of_files(&self, files: &[&str], current: &str, only_reads: bool) -> Outside {
        let using = Use { reach: self, only_reads };
        let mut outside = Outside { only_reads, ..Outside::default() };

        for file in files {
            using.add(&mut outside, file, &self.path_of_file(file, current));
        }

        outside
    }

    /// Whether the tool is refused: it reaches something outside, and does more than read what is not private there.
    pub fn refuses(&self, outside: &Outside) -> bool {
        let is_private = |name: &String| is_private(name, &self.driver_folders);
        let has_private = outside.has_private || outside.named.iter().any(is_private);
        let may_read = outside.only_reads && self.reads_outside && !has_private;

        outside.unchecked.is_some() || !outside.walked.is_empty() || (!outside.named.is_empty() && !may_read)
    }

    /// The paths in the home folder that stand in the text of a line that is not split, such as one with a loop. A path
    /// elsewhere often belongs to a container or to the text of a script there. A colon ends one, but a path that goes
    /// up behind a colon is read whole too. None when they take more work than one line gets.
    fn written_in<'line>(&self, source: &'line str) -> Option<Vec<&'line str>> {
        let homes = ["~/".to_owned(), format!("~{}/", self.user()), format!("{}/", self.home)];
        let mut found = Vec::new();
        let mut work_left = MOST_WORK;

        let homes = homes.map(|home| folded(&home));

        for (start, _) in source.match_indices(['~', '/']) {
            let (before, rest) = source.split_at(start);

            if before.chars().next_back().is_some_and(|sign| !BEFORE_PATH.contains(&sign)) {
                continue;
            }

            for home in &homes {
                let Some(home_length) = spelled_length(rest, home) else {
                    continue;
                };

                let end = rest.find(|sign| sign == ':' || PATH_ENDS.contains(&sign)).unwrap_or(rest.len());
                let (path, after) = rest.split_at(end);
                work_left = work_left.checked_sub(end)?;

                if path.len() <= home_length {
                    continue;
                }

                found.push((start, path));

                if after.starts_with(':') {
                    let whole = after.find(|sign| PATH_ENDS.contains(&sign)).unwrap_or(after.len());
                    work_left = work_left.checked_sub(whole)?;

                    if after.split_at(whole).0.contains("/..") {
                        found.push((start, rest.split_at(end + whole).0));
                    }
                }
            }
        }

        found.sort_unstable();

        Some(found.into_iter().map(|(_, path)| path).collect())
    }

    /// The full path a word names, the value of an option such as `--cwd=/x` included; none for a word that is no path.
    fn path_in(&self, word: &str, folder: &str, runs_outside: bool) -> Option<String> {
        let value = if word.starts_with('-') { word.split_once('=').map_or(word, |(_, value)| value) } else { word };

        // A brace can stand for a path from the home folder.
        let is_braced = ["{~/", ",~/"].iter().any(|start| value.contains(start));

        if is_braced || self.is_from_home(value) || self.is_on_machine(value) {
            return Some(self.whole_of(value));
        }

        (runs_outside || goes_up(value)).then(|| self.whole_of(&format!("{folder}/{value}")))
    }

    /// The path with its home folder and its steps up worked out.
    fn whole_of(&self, path: &str) -> String {
        let whole = match path.strip_prefix('~') {
            Some(rest) if self.is_from_home(path) => {
                let (user, inside) = rest.split_once('/').unwrap_or((rest, ""));
                let home = if user.is_empty() || user == self.user() {
                    self.home.clone()
                } else {
                    let homes = self.home.rsplit_once('/').map_or("", |(homes, _)| homes);

                    format!("{homes}/{user}")
                };

                from_root(&format!("{home}/{inside}"))
            }
            _ => from_root(path),
        };

        self.with_own_home(whole)
    }

    /// The path with its home folder written as the machine does, as another spelling opens the same files.
    fn with_own_home(&self, path: String) -> String {
        let steps = self.home.split('/').filter(|step| !step.is_empty()).count();
        let (start, rest) = path.split_at(path.match_indices('/').nth(steps).map_or(path.len(), |(place, _)| place));

        if comparable(start) == comparable(&self.home) { format!("{}{rest}", self.home) } else { path }
    }

    /// The name of the user of the home folder.
    fn user(&self) -> &str {
        self.home.rsplit('/').next().unwrap_or_default()
    }

    /// Whether the path starts at a home folder, as ~ and ~ada do.
    fn is_from_home(&self, path: &str) -> bool {
        let Some(rest) = path.strip_prefix('~') else {
            return false;
        };
        let user = rest.split('/').next().unwrap_or_default();
        let is_name = user.starts_with(|sign: char| sign.is_alphabetic() || sign == '_');

        user.is_empty() || user == self.user() || (is_name && rest.contains('/'))
    }

    /// Whether the path starts at the root of the machine, in one of the folders that stand there.
    fn is_on_machine(&self, path: &str) -> bool {
        if !path.starts_with('/') {
            return false;
        }

        let whole = from_root(path);
        let first = whole.split('/').nth(1).unwrap_or_default();

        // Steps up that end at the root reach it too.
        path == "/"
            || (first.is_empty() && path.contains(".."))
            || MACHINE_ROOTS.contains(&folded(first).as_str())
            || is_in(&comparable(&self.home), &comparable(&whole))
    }

    /// Whether the agent may use the path as its own.
    fn may_use(&self, path: &str) -> bool {
        is_in(&self.folder, path) || self.open_folders.iter().any(|folder| is_in(folder, path))
    }

    /// The run that saved the path as its output; none for any other path.
    fn run_of(&self, path: &str) -> Option<String> {
        let (_, inside) = path.split_once("/.journal/")?;
        let mut steps = inside.split('/').skip(1);
        let (chats, run, folder) = (steps.next()?, steps.next()?, steps.next()?);
        let is_id = run.len() == 26 && run.bytes().all(|sign| sign.is_ascii_digit() || sign.is_ascii_lowercase());

        (chats == "chats" && is_id && self.output_folders.iter().any(|name| name == folder)).then(|| run.to_owned())
    }

    /// The run whose session the journal gave the skills the path lies in; none for any other path, or one with a private name
    /// below them.
    fn skills_of(&self, path: &str) -> Option<String> {
        let (_, inside) = path.split_once("/.journal/")?;
        let mut steps = inside.splitn(5, '/').skip(1);
        let (sessions, run, folder) = (steps.next()?, steps.next()?, steps.next()?);
        let is_id = run.len() == 26 && run.bytes().all(|sign| sign.is_ascii_digit() || sign.is_ascii_lowercase());
        let is_private_inside = steps.next().is_some_and(|rest| is_private(rest, &self.driver_folders));

        (sessions == "session-folders" && folder == "skills" && is_id && !is_private_inside).then(|| run.to_owned())
    }
}

impl Use<'_> {
    /// Adds the path under its name when it lies outside and is not open.
    fn add(self, outside: &mut Outside, name: &str, path: &str) {
        // A sign-in stays closed also in a folder that is open.
        let is_sign_in = !is_in(&self.reach.folder, path) && is_sign_in(path);

        if !is_sign_in && (self.reach.may_use(path) || self.is_named(path)) {
            return;
        }

        if let Some(run) = self.run_behind(path) {
            if outside.outputs.iter().any(|(known, of)| known == name && *of == run) {
                return;
            }

            if outside.outputs.len() < MOST_NAMED {
                outside.outputs.push((name.to_owned(), run));
            } else {
                outside.unchecked = Some(Unchecked::TooMuch);
            }

            return;
        }

        // Also of a path that is not named any more, as the names are read again for what is private.
        outside.has_private |=
            is_sign_in || is_private(path, &self.reach.driver_folders) || is_private(name, &self.reach.driver_folders);

        if outside.named.len() < MOST_NAMED && !outside.named.iter().any(|known| known == name) {
            outside.named.push(name.to_owned());
        }
    }

    /// Adds the folder a tool goes through, when it may not see all that stands in it.
    fn walk(self, outside: &mut Outside, name: &str, path: &str) {
        if is_in(&self.reach.folder, path) || self.run_behind(path).is_some() {
            return;
        }

        let is_allowed = !holds_sign_ins(path) && (self.reach.may_use(path) || self.is_named(path));

        if !is_allowed && outside.walked.len() < MOST_NAMED && !outside.walked.iter().any(|known| known == name) {
            outside.walked.push(name.to_owned());
        }
    }

    /// Whether the agent may read the path, as somebody named it or a folder around it.
    fn is_named(self, path: &str) -> bool {
        self.only_reads
            && !is_private(path, &self.reach.driver_folders)
            && self.reach.named_folders.iter().any(|folder| is_in(folder, path))
    }

    /// The run that has to be one of the agent for the path to be open: it saved it, or a tool only reads its skills there.
    fn run_behind(self, path: &str) -> Option<String> {
        let skills = || self.reach.skills_of(path).filter(|_| self.only_reads);

        self.reach.run_of(path).or_else(skills)
    }

    /// Whether the path is open, or would be when the run that saved it is one of the agent.
    fn may_be_open(self, path: &str) -> bool {
        self.is_named(path) || self.run_behind(path).is_some()
    }
}

/// Whether a word of the command is a brace or a pattern of hidden names, which a shell turns into other words.
fn expands_as_it_runs(segment: &Segment<'_>) -> bool {
    segment.arguments.iter().flat_map(|argument| argument.values.iter()).any(|value| {
        let text = String::from_utf8_lossy(value.text.as_deref().unwrap_or_default());
        let is_hidden_pattern = |step: &str| step.starts_with('.') && step.contains(['*', '?', '[']);

        value.value_type == ValueType::Literal && (text.contains('{') || text.split('/').any(is_hidden_pattern))
    })
}

/// The files the tool names: in its fields, or in the patch it was given. Of a search also its pattern, when that says
/// where it begins.
/// The files a tool names, those of a patch included.
pub(crate) fn files_of(tool: &ToolUse) -> Vec<&str> {
    let patch = field_of(tool, "command").into_iter().flat_map(str::lines);
    // Codex reads a header also with spaces before it.
    let patched = patch.filter_map(|line| PATCH_FILES.iter().find_map(|header| line.trim_start().strip_prefix(header)));
    let pattern =
        field_of(tool, "pattern").filter(|text| ["/", "~/", "../"].iter().any(|start| text.starts_with(start)));

    FILE_FIELDS
        .iter()
        .filter_map(|field| field_of(tool, field))
        .chain(patched)
        .chain(pattern.filter(|_| tool.sort == ToolType::Read))
        .map(str::trim)
        .collect()
}

fn field_of<'tool>(tool: &'tool ToolUse, field: &str) -> Option<&'tool str> {
    tool.input.get(field)?.as_str()
}

/// The words of the command that can name a path, the files it reads from and writes to included.
fn path_words_of(command: &Command) -> Vec<&str> {
    let words: Vec<_> = command.arguments.iter().map(Option::as_deref).collect();
    let carried = place_of_carried(command, &words);
    let program = carried.and_then(|place| words.get(place).copied().flatten()).or(command.program.as_deref());

    let named = if is_among(&CONTAINER_PROGRAMS, program) {
        of_the_machine(words)
    } else if is_among(&SEARCHES, program) {
        without_searched_text(words, carried)
    } else if is_among(&FOLDER_COMMANDS, program) {
        words
    } else {
        words.into_iter().filter(|word| word.is_none_or(is_more_than_root)).collect()
    };

    named.into_iter().chain(command.targets.iter().map(Option::as_deref)).flatten().collect()
}

/// The place among the words of the command another one runs, such as the grep after xargs; none for one that runs no other.
fn place_of_carried(command: &Command, words: &[Option<&str>]) -> Option<usize> {
    if !is_among(&CARRIERS, command.program.as_deref()) {
        return None;
    }

    words.iter().position(|word| {
        is_among(&SEARCHES, *word) || is_among(&FOLDER_COMMANDS, *word) || is_among(&CONTAINER_PROGRAMS, *word)
    })
}

/// What an option of a container program says about the word after it.
#[derive(Clone, Copy)]
enum ContainerValue {
    Volume,
    Mount,
    Folder,
}

/// The words of a container program that name paths of the machine: of a volume or a mount only its source, and nothing
/// of a folder or a file inside a container. A source that is the root folder stays.
fn of_the_machine(words: Vec<Option<&str>>) -> Vec<Option<&str>> {
    let copies = words.iter().flatten().any(|word| *word == "cp");
    let mut kept = Vec::new();
    let mut value = None;

    for word in words {
        let Some(text) = word else {
            value = None;

            continue;
        };

        match value.take() {
            Some(ContainerValue::Volume) => kept.push(Some(source_of_volume(text))),
            Some(ContainerValue::Mount) => kept.extend(sources_of_mount(text).map(Some)),
            Some(ContainerValue::Folder) => {}
            None => match text {
                "-v" | "--volume" => value = Some(ContainerValue::Volume),
                "--mount" => value = Some(ContainerValue::Mount),
                "-w" | "--workdir" => value = Some(ContainerValue::Folder),
                _ => {
                    if let Some(volume) = text.strip_prefix("--volume=") {
                        kept.push(Some(source_of_volume(volume)));
                    } else if let Some(mount) = text.strip_prefix("--mount=") {
                        kept.extend(sources_of_mount(mount).map(Some));
                    } else if !(text.starts_with("--workdir=") || copies && is_in_container(text))
                        && is_more_than_root(text)
                    {
                        kept.push(Some(text));
                    }
                }
            },
        }
    }

    kept
}

/// The part of a volume before its first colon, the folder of the machine.
fn source_of_volume(volume: &str) -> &str {
    volume.split_once(':').map_or(volume, |(source, _)| if source.is_empty() { volume } else { source })
}

/// The sources a mount names.
fn sources_of_mount(mount: &str) -> impl Iterator<Item = &str> {
    mount.split(',').filter_map(|part| part.strip_prefix("source=").or_else(|| part.strip_prefix("src=")))
}

/// Whether a word of a copy names a file in a container, such as web:/app.
fn is_in_container(word: &str) -> bool {
    word.split_once(':')
        .is_some_and(|(name, _)| !name.is_empty() && !name.contains('/') && !name.starts_with(['.', '~', '-']))
}

/// The words without the text the search looks for: the first after it that is no option and no number of one. A text
/// known only when the line runs counts as one.
fn without_searched_text(mut words: Vec<Option<&str>>, search: Option<usize>) -> Vec<Option<&str>> {
    if words.iter().flatten().any(|word| OPTIONS_WITHOUT_TEXT.contains(word)) {
        return words;
    }

    let start = search.map_or(0, |place| place + 1);
    let text = words.iter().skip(start).position(|word| !word.is_some_and(is_option_or_number));

    if let Some(place) = text {
        words.remove(start + place);
    }

    words
}

fn is_option_or_number(word: &str) -> bool {
    word.starts_with('-') || (!word.is_empty() && word.bytes().all(|sign| sign.is_ascii_digit()))
}

/// Whether the word is more than the root folder alone, also as the value of an option.
fn is_more_than_root(word: &str) -> bool {
    word != "/" && !word.ends_with("=/")
}

/// Whether the command, written with its folder or without it, is one of the names.
fn is_among(names: &[&str], command: Option<&str>) -> bool {
    command.is_some_and(|command| {
        let name = command.trim_end_matches('/').rsplit('/').next().unwrap_or_default();

        names.contains(&name)
    })
}

fn goes_up(path: &str) -> bool {
    path == ".." || path.starts_with("../") || path.contains("/../")
}

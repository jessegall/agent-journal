//! The names a C#, Python, Go, Java or Rust file declares and uses.

use files::symbols::{Doubt, Role, Target, names};

fn class(name: &str) -> Target {
    Target::Class(name.to_owned())
}

fn method(owner: &str, name: &str) -> Target {
    Target::Method { owner: Some(owner.to_owned()), name: name.to_owned() }
}

fn of(path: &str, source: &str, target: &Target) -> Vec<(usize, Role, Option<Doubt>)> {
    names(path, source)
        .occurrences
        .iter()
        .filter(|occurrence| occurrence.target == *target)
        .map(|occurrence| (occurrence.line + 1, occurrence.role, occurrence.doubt))
        .collect()
}

#[test]
fn a_csharp_type_comes_from_its_own_namespace_or_one_it_uses() {
    let source = "using Billing;
namespace Sales;
public class Printer {
    public void Print(Invoice bill) {
        var made = new Invoice();
        made.Send();
        bill.Send();
    }
}
";

    assert_eq!(of("a.cs", source, &class("Sales|Billing#Invoice")), [(4, Role::Type, None), (5, Role::New, None)]);
    assert_eq!(of("a.cs", source, &class("Sales#Printer")), [(3, Role::Definition, None)]);
    assert_eq!(
        of("a.cs", source, &method("Sales|Billing#Invoice", "Send")),
        [(6, Role::Call, None), (7, Role::Call, Some(Doubt::DeclaredType))],
    );
}

#[test]
fn a_python_name_comes_from_the_module_that_imports_it() {
    let source = "from .invoice import Invoice as Bill
def run():
    made = Bill()
    made.send()
";

    assert_eq!(
        of("billing/run.py", source, &class("billing/invoice#Invoice")),
        [(1, Role::Import, None), (3, Role::Call, None)],
    );
    assert_eq!(of("billing/run.py", source, &method("billing/invoice#Invoice", "send")), [(4, Role::Call, None)]);
}

#[test]
fn a_go_name_comes_from_its_package() {
    let source = "package sales
import b \"example.com/shop/billing\"
type Order struct{}
func (o *Order) Run(i *b.Invoice) {
    i.Send()
    x := b.New()
}
";

    assert_eq!(of("sales/o.go", source, &class("example.com/shop/billing#Invoice")), [(4, Role::Type, None)]);
    assert_eq!(of("sales/o.go", source, &class("example.com/shop/billing#New")), [(6, Role::Call, None)]);
    assert_eq!(of("sales/o.go", source, &method("sales#Order", "Run")), [(4, Role::Definition, None)]);
}

#[test]
fn a_java_import_names_its_package() {
    let source = "package sales;
import billing.Invoice;
class Printer {
    void print(Invoice bill) {
        Invoice made = new Invoice();
        made.send();
    }
}
";

    assert_eq!(
        of("Printer.java", source, &class("billing#Invoice")),
        [(2, Role::Import, None), (4, Role::Type, None), (5, Role::Type, None), (5, Role::New, None)],
    );
    assert_eq!(of("Printer.java", source, &method("billing#Invoice", "send")), [(6, Role::Call, None)]);
}

#[test]
fn a_rust_use_names_its_module() {
    let source = "use crate::billing::{Invoice as Bill};
struct Printer;
impl Printer {
    fn print(&self) {
        let made = Bill::new();
    }
}
";

    assert_eq!(
        of("src/print.rs", source, &class("billing#Invoice")),
        [(1, Role::Import, None), (5, Role::Named, None)]
    );
    assert_eq!(of("src/print.rs", source, &method("billing#Invoice", "new")), [(5, Role::Call, None)]);
    assert_eq!(of("src/print.rs", source, &method("src/print#Printer", "print")), [(4, Role::Definition, None)]);
}

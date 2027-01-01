//! The names a TypeScript, JavaScript or Vue file declares and uses.

use files::symbols::{Doubt, Role, Target, names};

const SEND: &str = "import { Invoice as Bill } from './billing/invoice';
import Mailer from './mailer';
import * as money from './money';
import { Order } from '@models/order';

export class Sender extends Mailer {
    send(bill: Bill, other): void {
        const made = new Bill();
        made.post();
        bill.post();
        other.post();
        money.round(1);
        this.send(made, new Order());
    }
}
";

fn class(name: &str) -> Target {
    Target::Class(name.to_owned())
}

fn method(owner: Option<&str>, name: &str) -> Target {
    Target::Method { owner: owner.map(str::to_owned), name: name.to_owned() }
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
fn an_imported_name_means_the_module_it_comes_from() {
    let found = of("src/send.ts", SEND, &class("src/billing/invoice#Invoice"));

    assert_eq!(found, [(1, Role::Import, None), (7, Role::Type, None), (8, Role::New, None)]);
    assert_eq!(of("src/send.ts", SEND, &class("src/money#round")), [(12, Role::Call, None)]);
    assert_eq!(of("src/send.ts", SEND, &class("src/mailer#default")).get(1), Some(&(6, Role::Extends, None)));
    assert_eq!(
        of("src/send.ts", SEND, &class("@models/order#Order")).first().and_then(|place| place.2),
        Some(Doubt::UnresolvedImport)
    );
    assert_eq!(of("src/send.ts", SEND, &class("src/send#Sender")), [(6, Role::Definition, None)]);
}

#[test]
fn a_method_belongs_to_a_class_only_as_far_as_the_code_shows_it() {
    let invoice = method(Some("src/billing/invoice#Invoice"), "post");

    assert_eq!(of("src/send.ts", SEND, &invoice), [(9, Role::Call, None), (10, Role::Call, Some(Doubt::DeclaredType))]);
    assert_eq!(of("src/send.ts", SEND, &method(None, "post")), [(11, Role::Call, Some(Doubt::UnknownReceiver))]);
    assert_eq!(
        of("src/send.ts", SEND, &method(Some("src/send#Sender"), "send")),
        [(7, Role::Definition, None), (13, Role::Call, None)],
    );
}

#[test]
fn a_script_of_a_vue_file_is_read_where_it_stands() {
    let source = "<template><p/></template>\n<script setup lang=\"ts\">\nimport A from './a';\nnew A();\n</script>\n";
    let found = names("src/Card.vue", source);
    let places: Vec<_> = found.occurrences.iter().map(|one| (one.line + 1, one.start, one.role)).collect();

    assert_eq!(places, [(3, 7, Role::Import), (4, 4, Role::New)]);
    assert!(found.is_partial);
}

#[test]
fn a_javascript_file_and_its_jsx_are_read() {
    let source = "import Card from './Card';\nexport default function Page() { return <Card>a</Card>; }\n";

    assert_eq!(of("src/page.jsx", source, &class("src/Card#default")).len(), 2);
    assert_eq!(of("src/page.jsx", source, &class("src/page#default")), [(2, Role::Definition, None)]);
}

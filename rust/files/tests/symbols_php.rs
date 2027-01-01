//! The names a PHP file declares and uses.

use files::symbols::{Doubt, Occurrence, Role, Target, php};

const PRINT: &str = "<?php
namespace Sales;

use Billing\\Invoice as Bill;
use Billing\\{Money, Mail\\Mailer};

final class Printer extends Base implements \\Stringable
{
    public function __construct(private readonly Mailer $mailer) {}

    public function print(Bill $bill, $item): Invoice
    {
        $made = new Bill();
        $made->send();
        $bill->send();
        $item->send();
        $this->mailer->to(Money::of(1));
        self::print($bill, $item);

        return new Invoice();
    }
}
";

fn class(name: &str) -> Target {
    Target::Class(name.to_owned())
}

fn method(owner: Option<&str>, name: &str) -> Target {
    Target::Method { owner: owner.map(str::to_owned), name: name.to_owned() }
}

fn of(source: &str, target: &Target) -> Vec<(usize, Role, Option<Doubt>)> {
    php::names(source)
        .occurrences
        .iter()
        .filter(|occurrence| occurrence.target == *target)
        .map(|Occurrence { line, role, doubt, .. }| (line + 1, *role, *doubt))
        .collect()
}

#[test]
fn an_imported_alias_means_the_imported_class_and_no_other_of_that_name() {
    assert_eq!(
        of(PRINT, &class("Billing\\Invoice")),
        [(4, Role::Import, None), (11, Role::Type, None), (13, Role::New, None)],
    );
    assert_eq!(of(PRINT, &class("Sales\\Invoice")), [(11, Role::Type, None), (20, Role::New, None)]);
    assert_eq!(of(PRINT, &class("Sales\\Printer")), [(7, Role::Definition, None)]);
    assert_eq!(of(PRINT, &class("Billing\\Mail\\Mailer")).first(), Some(&(5, Role::Import, None)));
}

#[test]
fn a_method_belongs_to_a_class_only_as_far_as_the_code_shows_it() {
    assert_eq!(
        of(PRINT, &method(Some("Billing\\Invoice"), "send")),
        [(14, Role::Call, None), (15, Role::Call, Some(Doubt::DeclaredType))],
    );
    assert_eq!(of(PRINT, &method(None, "send")), [(16, Role::Call, Some(Doubt::UnknownReceiver))]);
    assert_eq!(of(PRINT, &method(Some("Billing\\Mail\\Mailer"), "to")), [(17, Role::Call, Some(Doubt::DeclaredType))],);
    assert_eq!(
        of(PRINT, &method(Some("Sales\\Printer"), "print")),
        [(11, Role::Definition, None), (18, Role::Call, None)],
    );
}

#[test]
fn a_name_is_marked_at_its_last_part_and_two_imports_of_one_name_are_in_doubt() {
    let names = php::names(PRINT);
    let import = names.occurrences.first().map(|first| (first.line, first.start, first.end));

    assert_eq!(import, Some((3, 12, 19)));

    let twice = "<?php\nuse A\\Invoice;\nuse B\\Invoice;\nnew Invoice();\n";

    assert_eq!(of(twice, &class("A\\Invoice")).get(1), Some(&(4, Role::New, Some(Doubt::AmbiguousImport))));
    assert_eq!(of(twice, &class("B\\Invoice")).get(1), Some(&(4, Role::New, Some(Doubt::AmbiguousImport))));
}

#[test]
fn a_broken_or_too_large_file_says_it_is_partial() {
    assert!(php::names("<?php class A { public function (").is_partial);
    assert!(php::names(&format!("<?php //{}", "a".repeat(600_000))).is_partial);
    assert!(!php::names(PRINT).is_partial);
}

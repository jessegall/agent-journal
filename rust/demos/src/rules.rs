//! What a request may hold on its way to the app, and what an answer may hold on its way to the browser.

use http::header::{self, HeaderMap, HeaderName, HeaderValue};
use http::{Method, Uri};

/// The cookie the proxy sets; its name is reserved both ways.
pub const COOKIE: &str = "journal_demo";

/// The content policy every answer gets beside the app's own.
pub const POLICY: &str = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; \
    style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; \
    media-src 'self' data: blob:; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-src 'none'; \
    frame-ancestors 'none'; object-src 'none'; worker-src 'none'; \
    sandbox allow-scripts allow-same-origin allow-forms allow-modals allow-downloads";

/// The request headers the app never gets: credentials, what a proxy adds, what belongs to one connection, and what asks
/// for an answer without its whole body.
const NEVER_SENT: [&str; 17] = [
    "authorization",
    "cookie",
    "connection",
    "keep-alive",
    "te",
    "trailer",
    "transfer-encoding",
    "upgrade",
    "forwarded",
    "x-real-ip",
    "range",
    "if-match",
    "if-none-match",
    "if-modified-since",
    "if-unmodified-since",
    "if-range",
    "expect",
];

/// The request headers that start with these are never sent either.
const NEVER_SENT_STARTS: [&str; 3] = ["proxy-", "x-forwarded-", "journal-"];

/// Why a request is refused before the app is asked.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Refusal {
    /// It does not come from the demo's own page.
    NotSameOrigin,
    /// It writes and does not say the demo's origin.
    WrongOrigin,
    /// It holds the proxy's cookie more than once.
    DoubledCookie,
}

/// Whether the request is a page that a browser opens at the top of a tab.
pub fn is_page_visit(method: &Method, headers: &HeaderMap) -> bool {
    *method == Method::GET && is(headers, "sec-fetch-mode", "navigate") && is(headers, "sec-fetch-dest", "document")
}

/// Refuses a request that another site, or a demo beside this one, could have made the browser send.
pub fn guard(method: &Method, headers: &HeaderMap, origin: &str) -> Result<(), Refusal> {
    if !is_page_visit(method, headers) && !is(headers, "sec-fetch-site", "same-origin") {
        return Err(Refusal::NotSameOrigin);
    }

    let writes = !matches!(*method, Method::GET | Method::HEAD) || headers.contains_key(header::UPGRADE);

    if writes && !is(headers, "origin", origin) {
        return Err(Refusal::WrongOrigin);
    }

    Ok(())
}

/// The proxy's cookie of the request; none when there is none.
pub fn grant_of(headers: &HeaderMap) -> Result<Option<String>, Refusal> {
    let mut held = cookies_of(headers).filter(|(name, _)| *name == COOKIE).map(|(_, value)| value.to_owned());
    let first = held.next();

    if held.next().is_some() {
        return Err(Refusal::DoubledCookie);
    }

    Ok(first)
}

/// The headers the app gets: all of the request's but credentials and what proxies add, and its cookies without ours.
pub fn headers_for_app(headers: &HeaderMap) -> HeaderMap {
    let mut sent = HeaderMap::new();

    for (name, value) in headers {
        let kept = !NEVER_SENT.contains(&name.as_str())
            && !NEVER_SENT_STARTS.iter().any(|start| name.as_str().starts_with(start));

        if kept {
            sent.append(name.clone(), value.clone());
        }
    }

    let cookies: Vec<String> = cookies_of(headers)
        .filter(|(name, _)| *name != COOKIE)
        .map(|(name, value)| if name.is_empty() { value.to_owned() } else { format!("{name}={value}") })
        .collect();

    if !cookies.is_empty()
        && let Ok(value) = HeaderValue::from_str(&cookies.join("; "))
    {
        sent.insert(header::COOKIE, value);
    }

    sent
}

/// The headers the browser gets of an answer of the app: none but the few the app may set, and ours.
pub fn headers_for_browser(headers: &HeaderMap, origin: &str, path: &Uri) -> HeaderMap {
    let mut kept = HeaderMap::new();

    for name in [header::CONTENT_TYPE, header::CONTENT_ENCODING, header::CONTENT_LANGUAGE, header::CONTENT_LENGTH] {
        for value in headers.get_all(&name) {
            kept.append(name.clone(), value.clone());
        }
    }

    for value in headers.get_all(header::CONTENT_SECURITY_POLICY) {
        append(&mut kept, header::CONTENT_SECURITY_POLICY, value.to_str().ok().and_then(without_reports));
    }

    for value in headers.get_all(header::SET_COOKIE) {
        append(&mut kept, header::SET_COOKIE, value.to_str().ok().and_then(cleaned_cookie));
    }

    let location = headers.get(header::LOCATION).and_then(|value| value.to_str().ok());

    append(&mut kept, header::LOCATION, location.and_then(|value| resolved(value, origin, path)));

    add_fixed(&mut kept);

    kept
}

/// Puts on an answer what every answer of a demo's address holds.
pub fn add_fixed(headers: &mut HeaderMap) {
    headers.append(header::CONTENT_SECURITY_POLICY, HeaderValue::from_static(POLICY));
    headers.insert(header::CACHE_CONTROL, HeaderValue::from_static("no-store"));
    headers.insert(header::REFERRER_POLICY, HeaderValue::from_static("same-origin"));
    headers.insert(header::X_CONTENT_TYPE_OPTIONS, HeaderValue::from_static("nosniff"));
    headers.insert(HeaderName::from_static("cross-origin-opener-policy"), HeaderValue::from_static("same-origin"));
}

/// The policy without the places it would report to; none when nothing is left.
fn without_reports(policy: &str) -> Option<String> {
    let policies: Vec<String> = policy
        .split(',')
        .map(|one| {
            one.split(';')
                .map(str::trim)
                .filter(|directive| {
                    let name = directive.split_ascii_whitespace().next().unwrap_or_default();

                    !name.is_empty()
                        && !name.eq_ignore_ascii_case("report-uri")
                        && !name.eq_ignore_ascii_case("report-to")
                })
                .collect::<Vec<_>>()
                .join("; ")
        })
        .filter(|one| !one.is_empty())
        .collect();

    (!policies.is_empty()).then(|| policies.join(", "))
}

/// The cookie of the app for the demo's host alone; none for one without a name, which a browser sends back as whatever
/// its value says, and for one that takes the proxy's name.
fn cleaned_cookie(cookie: &str) -> Option<String> {
    let mut parts = cookie.split(';');
    let pair = parts.next()?;
    let (name, _) = pair.split_once('=')?;
    let name = name.trim();

    if name.is_empty() || name.eq_ignore_ascii_case(COOKIE) {
        return None;
    }

    let attributes = parts.filter(|part| {
        let attribute = part.split('=').next().unwrap_or_default().trim();

        !attribute.eq_ignore_ascii_case("domain")
    });

    Some(std::iter::once(pair).chain(attributes).collect::<Vec<_>>().join(";"))
}

/// Where a redirect of the app leads, as an address of the demo itself; none when it leads anywhere else.
fn resolved(location: &str, origin: &str, path: &Uri) -> Option<String> {
    if location.chars().any(|character| character == '\\' || character.is_ascii_control()) {
        return None;
    }

    if let Some(rest) = location.strip_prefix(origin) {
        return (rest.is_empty() || rest.starts_with(['/', '?', '#'])).then(|| location.to_owned());
    }

    if location.starts_with("//") || has_scheme(location) {
        return None;
    }

    if location.starts_with('/') {
        return Some(format!("{origin}{location}"));
    }

    if location.starts_with(['?', '#']) {
        return Some(format!("{origin}{}{location}", path.path()));
    }

    let folder = path.path().rsplit_once('/').map_or("", |(folder, _)| folder);

    Some(format!("{origin}{folder}/{location}"))
}

/// Whether the address names a scheme, such as `https:`.
fn has_scheme(location: &str) -> bool {
    let first = location.split(['/', '?', '#']).next().unwrap_or_default();

    first.contains(':')
}

/// The name and value of each cookie of the request; a cookie without `=` has no name.
fn cookies_of(headers: &HeaderMap) -> impl Iterator<Item = (&str, &str)> {
    headers
        .get_all(header::COOKIE)
        .iter()
        .filter_map(|value| value.to_str().ok())
        .flat_map(|value| value.split(';'))
        .map(str::trim)
        .filter(|cookie| !cookie.is_empty())
        .map(|cookie| cookie.split_once('=').unwrap_or(("", cookie)))
}

/// Whether the header stands once and says exactly this.
pub fn is(headers: &HeaderMap, name: &str, value: &str) -> bool {
    let mut values = headers.get_all(name).iter();

    values.next().is_some_and(|first| first.as_bytes() == value.as_bytes()) && values.next().is_none()
}

/// Appends the value under the name, when there is one.
fn append(headers: &mut HeaderMap, name: HeaderName, value: Option<String>) {
    if let Some(value) = value.and_then(|value| HeaderValue::from_str(&value).ok()) {
        headers.append(name, value);
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    const ORIGIN: &str = "http://shop-k3f9.localhost:54720";

    fn headers(pairs: &[(&'static str, &str)]) -> HeaderMap {
        let mut made = HeaderMap::new();

        for (name, value) in pairs {
            if let Ok(value) = HeaderValue::from_str(value) {
                made.append(*name, value);
            }
        }

        made
    }

    #[test]
    fn only_a_page_visit_may_come_from_another_site() {
        let visit = headers(&[("sec-fetch-mode", "navigate"), ("sec-fetch-dest", "document")]);

        assert_eq!(guard(&Method::GET, &visit, ORIGIN), Ok(()));

        for site in [None, Some("same-site"), Some("cross-site"), Some("none")] {
            let mut asset = headers(&[("sec-fetch-mode", "no-cors"), ("sec-fetch-dest", "script")]);
            let mut post = headers(&[("sec-fetch-mode", "navigate"), ("sec-fetch-dest", "document")]);

            if let Some(site) = site {
                asset.insert("sec-fetch-site", HeaderValue::from_static(site));
                post.insert("sec-fetch-site", HeaderValue::from_static(site));
            }

            assert_eq!(guard(&Method::GET, &asset, ORIGIN), Err(Refusal::NotSameOrigin));
            assert_eq!(guard(&Method::POST, &post, ORIGIN), Err(Refusal::NotSameOrigin));
        }
    }

    #[test]
    fn a_write_says_the_demo_s_own_origin() {
        let from = |origin: &str| headers(&[("sec-fetch-site", "same-origin"), ("origin", origin)]);

        assert_eq!(guard(&Method::POST, &from(ORIGIN), ORIGIN), Ok(()));

        for origin in ["null", "http://other-demo.localhost:54720", "http://localhost:54700"] {
            assert_eq!(guard(&Method::POST, &from(origin), ORIGIN), Err(Refusal::WrongOrigin));
        }

        let silent = headers(&[("sec-fetch-site", "same-origin")]);

        assert_eq!(guard(&Method::DELETE, &silent, ORIGIN), Err(Refusal::WrongOrigin));
    }

    #[test]
    fn the_proxy_cookie_is_read_once_and_never_sent_on() {
        let held = headers(&[("cookie", "XSRF-TOKEN=a; journal_demo=secret; app=b")]);

        assert_eq!(grant_of(&held), Ok(Some("secret".to_owned())));
        assert_eq!(headers_for_app(&held).get("cookie").map(HeaderValue::as_bytes), Some(&b"XSRF-TOKEN=a; app=b"[..]));

        let doubled = headers(&[("cookie", "journal_demo=a; journal_demo=b")]);

        assert_eq!(grant_of(&doubled), Err(Refusal::DoubledCookie));
    }

    #[test]
    fn credentials_and_proxy_headers_never_reach_the_app() {
        let sent = headers_for_app(&headers(&[
            ("authorization", "Bearer a"),
            ("proxy-authorization", "Basic b"),
            ("x-forwarded-for", "1.2.3.4"),
            ("forwarded", "for=1.2.3.4"),
            ("journal-came-at", "1"),
            ("if-none-match", "x"),
            ("accept", "text/html"),
            ("origin", ORIGIN),
        ]));

        let names: Vec<&str> = sent.keys().map(HeaderName::as_str).collect();

        assert_eq!(names, ["accept", "origin"]);
    }

    #[test]
    fn only_the_headers_the_app_may_set_come_back() {
        let answered = headers(&[
            ("content-type", "text/html"),
            ("clear-site-data", "\"cookies\""),
            ("strict-transport-security", "max-age=1"),
            ("alt-svc", "h3=\":1\""),
            ("refresh", "0; url=https://example.com"),
            ("access-control-allow-origin", "*"),
            ("report-to", "{}"),
            ("content-security-policy", "default-src 'self'; report-uri /r; report-to g"),
            ("set-cookie", "app=1; Domain=localhost; Path=/"),
            ("set-cookie", "journal_demo=evil"),
            ("set-cookie", "=journal_demo=evil"),
            ("cache-control", "public"),
        ]);
        let kept = headers_for_browser(&answered, ORIGIN, &Uri::from_static("/a/b"));
        let all =
            |name: &str| -> Vec<&str> { kept.get_all(name).iter().filter_map(|value| value.to_str().ok()).collect() };

        assert_eq!(all("content-security-policy"), ["default-src 'self'", POLICY]);
        assert_eq!(all("set-cookie"), ["app=1; Path=/"]);
        assert_eq!(all("cache-control"), ["no-store"]);
        assert_eq!(all("content-type"), ["text/html"]);
        assert_eq!(kept.len(), 8);
    }

    #[test]
    fn a_redirect_stays_at_the_demo() {
        let path = Uri::from_static("/shop/cart");
        let to = |location: &str| resolved(location, ORIGIN, &path);

        assert_eq!(to("/thanks"), Some(format!("{ORIGIN}/thanks")));
        assert_eq!(to("done?x=1"), Some(format!("{ORIGIN}/shop/done?x=1")));
        assert_eq!(to("?page=2"), Some(format!("{ORIGIN}/shop/cart?page=2")));
        assert_eq!(to(&format!("{ORIGIN}/ok")), Some(format!("{ORIGIN}/ok")));

        for elsewhere in [
            "https://example.com/",
            "//example.com",
            "/\\example.com",
            "javascript:alert(1)",
            "http://localhost:54700/",
            "http://shop-k3f9.localhost:54720.example.com/",
            "http://shop-k3f9.localhost:547201/",
        ] {
            assert_eq!(to(elsewhere), None, "{elsewhere}");
        }
    }
}

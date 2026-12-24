# Release Notes

Released on 2026-12-24. Applies to **1.0.3** (PHP 8.1+, since 1.0.2) and **1.1.2** (PHP 8.3+, since 1.1.1).
Both releases contain the same changes.

This release closes several security issues. An update is recommended for all applications.
Some defaults are stricter now, so please read **Before you update** first.

## Before you update

Check these points for every application:

1. **Set `app.mode`.**
   File, line and stack trace of exceptions are shown in mode `dev` only. Without a mode, an application counts as live.
   If the application fails to start, visitors see a neutral error page in all other modes and the message goes to the PHP error log.
   The message of an exception thrown by a page controller is still shown to visitors in every mode, so do not put secrets into it.
2. **Set `app.hosts`, at least if `app.base.url` is not set.**
   Otherwise the host sent by the client is still used to build URLs.
   List every name in use, including `www.`, `localhost` and IP addresses used by health checks.
3. **Behind a proxy terminating HTTPS: set `session.cookie.secure = true`.**
   PHP only sees HTTP there and cannot enable it by itself.
4. **Embedded in other sites, or receiving POST requests from them (like payment providers)?**
   The session cookie is not sent in these cases anymore.
   Set `session.cookie.samesite = "None"` (quotes are needed), which requires HTTPS.
5. **Check `system.display.errors`.**
   `true` was ignored before and works now, so PHP errors can become visible if `display_errors` is enabled in PHP.
   Use `false` on live systems.
6. **Check your ACL module.**
   If a hook on `Env::initAcl` fails or provides no valid ACL class, the application does not start anymore.
   Before, it started with access for everyone.
7. **Check scripts calling AJAX controllers in live mode.**
   They need a matching `Origin` or `Referer` header now.
   To disable this check for a controller, set `protected bool $checkSameOrigin = FALSE;`.
8. **Check code handling dispatch errors by exception code.**
   The codes 201, 211, 212 and 301 have been replaced by HTTP status codes, see **Changed**.

### New configuration

All pairs are optional and belong into the main config file.

```ini
; deny requests for other hosts, "*." matches subdomains only
app.hosts                = "example.org, *.example.org"

; session cookie, values shown are the defaults
session.cookie.httponly  = true
session.cookie.samesite  = "Lax"

; default: enabled if the request uses HTTPS
session.cookie.secure    = true
```

Existing pairs like `php.session.cookie_samesite` keep working.

## Security

- **Access control:** Deny access if the ACL setup fails, instead of allowing everything.
- **Exception details:** Show file, line and stack trace in development mode only. Stack traces could contain passwords. The request parameter `showException` has no effect outside of development mode.
- **AJAX and API responses:** `respondException()` sends file and line in mode `dev` only. In live mode, the message is replaced by a neutral text and logged.
- **Cross-site scripting:** Escape exception texts on error pages and in messenger messages, and escape output printed by hooks.
- **Denied AJAX requests:** Do not call the action after the request has been denied, if a controller sets `$exitAfterwards = FALSE`. The same applies to API controllers failing on init.
- **AJAX origin:** In live mode, AJAX controllers accept requests from the own host and its subdomains only.
- **Session cookie:** Set `HttpOnly` and `SameSite=Lax`, and `Secure` on HTTPS.
- **Host header:** Requests for unknown hosts can be denied with status 400 by `app.hosts`.
- **Denial of service:** Limit the number of path parts on dispatch to 8, since long paths caused extreme memory usage. Can be changed by `Dispatcher\General::$maxPathParts`, 0 disables the limit.

## Added

- Error page for HTTP errors, like 403 and 404, by view helper `HttpError`.
- `Entity::fromArrays()` and `Entity::fromScratch()`.
- `Language::getDefaultLanguage()` and `Language::isAllowedLanguage()`.
- Hook event `Language::changeLanguage`, called after a visitor switched the language.
- Method `__onInit()` for hook classes, called at the end of construction.

## Changed

- Dispatch errors are thrown as HTTP exceptions with matching status:

  | Case | Before | Now |
  |---|---|---|
  | Controller not found | 201 | 404 |
  | Action not found | 211 | 404 |
  | Invalid action arguments | 212 | 404 |
  | Controller is not a Hydrogen controller | 301 | 500 |
  | Access denied | 403 | 403 |
  | Too many redirects | no code | 508 |

- `respondError()` of AJAX controllers uses the text of the HTTP status if no message is given.
- An invalid default language falls back to the first allowed language.
- HTML within exception messages is shown as text.
- `system.display.errors = false` hides PHP errors, but they are still logged. The error log can grow, since warnings show up which have been suppressed before.

## Fixed

- Hooks: An event could not be called again if there was no hook on the first call.
- Hooks: The result of a hook could be revoked by another hook on the same level.
- Hooks: Messages about failing hooks named the wrong module and mixed up their values.
- Hooks and templates: Close own output buffers only, if an error occurs.
- Request parameters of invalid type, like `?__controller[]=1`, do not cause a fatal error anymore.
- PHP errors, like `TypeError`, lead to the error page, too.
- Page: Load levels given by name are recognized.
- Module sources: The HTTP status of remote sources is read correctly.

## For developers

- Unit tests and PHPStan run on GitHub for every push: PHP 8.1 to 8.5 on 1.0.x and PHP 8.3 to 8.5 on 1.1.x.
- Nullable parameters are declared explicitly to avoid deprecations since PHP 8.4. Remaining ones are caused by dependencies and do not affect behavior.

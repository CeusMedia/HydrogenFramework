# Changelog

Compiled from the commit history and grouped by release tag, newest first.
Commits without details (like "Fix bug."), cleanups and version updates are summarized or left out.

## Unreleased

### Changed
- Require PHP 8.5.
- Use CeusMedia:Common 1.2, Database 0.8, Cache 0.8 and TemplateEngine 0.7.
- Use PHPStan 2.
- Hook: `getPayload` always returns an array, as it always did.
- Remove config option `system.compat.oldCommon`, since CeusMedia:Common does not provide the needed file anymore.

### Security
- Show neutral text instead of exception messages on pages in live mode and note the exception in PHP error log. This applies to page controllers, hooks and templates.
- Hide paths of missing language files in live mode.
- Web runner: show details of exceptions on start only if `displayErrors` is enabled, respond with status 500 and handle PHP errors, too.

### Fixed
- Page: apply config option `app.revision` to common styles, too.
- Web runner: `catchErrors` converts PHP errors to exceptions again, which has been broken since PHP 8.
- Web environment: `getCookie` throws the documented exception if cookie support has not been initialized.
- Database resource: use constants of class `Pdo\Mysql` for MySQL options, since those on class `PDO` are deprecated.

## 1.1.2 (2026-12-24)

### Security
- Deny access if ACL setup fails.
- Escape exception texts on error pages and in messenger, and output of hook calls.
- Show file, line and stack trace of exceptions in development mode only.
- Hide exception details in AJAX and API responses.
- Check same origin on AJAX requests and avoid calling the action after a request has been denied.
- Set HttpOnly, Secure and SameSite on session cookie, configurable by `session.cookie.*`.
- Add optional list of allowed hosts by `app.hosts` and deny requests for other hosts.
- Limit path parts on dispatch.

### Added
- Entity: static construction with `fromArrays` and `fromScratch`.
- Language: support for default language and hook `Language::changeLanguage`.
- Hooks: method `__onInit`.
- View helper for HTTP errors.
- GitHub workflow to run unit tests and PHPStan.

### Changed
- Dispatcher: throw HTTP exceptions on request dispatch errors.
- AJAX controller: use HTTP status text if only a code has been given.
- Refactor language environment resource and update entity construction.
- Keep logging errors if `system.display.errors` is disabled.
- Declare nullable parameters explicitly to avoid deprecations since PHP 8.4.

### Fixed
- Dispatcher: fix bug and ignore request parameters of invalid type.
- Hooks: fix result, release, output buffers and error messages of hook calls.
- Templates: fix output buffering on errors.
- Page: fix load levels given by name.
- Module sources: fix HTTP status check.

## 1.1.1 (2026-03-18)
- Extend module definition by sources.
- Create controller instance without construction at first on dispatch checks.
- Tweak order of ACL rights check.
- Entity: convert types of properties automatically on construction from array, improve handling of default data, disable data check on manual construction.
- Add static constructor for database table.
- Add hook `App::sendResponse:after` on all controllers.
- Support timezone by base config.
- Remote environment: load ACL and fix configuration.
- Add unit tests for entity and database table model.
- Remove support for CeusMedia:Common 0.8 and 0.9.
- Bug fixes.

## 1.1.0 (2025-02-11)
- Require PHP 8.3.
- Define types on all class constants.
- Remove backwards compatibility for CeusMedia:Common and Hydrogen Framework before 1.0.
- Use CeusMedia:Common 1.1, Database 0.7, Cache 0.7 and TemplateEngine 0.6.

## 1.0.0 (2025-02-11)

### Added
- API controller class.
- Entity class, implementing ArrayAccess.
- Custom hooks.
- Response compression negotiation for API and AJAX requests.
- Module definition: theme attribute for files.
- Log resource: allow objects as message.
- Unit tests with example app.

### Changed
- Support PHP 8.1 and drop support for PHP 8.0.
- Calling a hook requires a context object.
- Dispatcher: new strategy supporting case-insensitive class names.
- Controllers: extract common features to abstract controller, base controller becomes web controller, specific controllers are abstract.
- Migrate model to database table model.
- Logic: split into shared and capsuled logic, inheriting from abstract logic.
- View: extract handling of template and content files to view helpers.
- Replace integration of template engine in view by hook on template realization.
- Replace simple config reader by configuration resource.
- Page: refactor load levels and applying of modules.
- Make support for CeusMedia:Common 0.8 configurable by `system.compat.oldCommon`.
- Support PHPUnit 10 and reach PHPStan level 8.
- Bug fixes.

## 0.9.1 (2023-02-04)
- Support PHP 8, use typed members of PHP 7.4.
- Add module and source definition classes and combine them with a new hook system.
- Add view helper for CSS cascade.
- Extend module reader by framework support.
- Move messenger classes into environment resources.
- Load log resource earlier and extend logging strategies during bootstrap.
- Refactor application to use an interface.
- Repair console application.
- Disable compatibility mode by default.
- Remove deprecated classes.
- Add Rector and composer scripts, work towards PHPStan level 7.
- Bug fixes.

## 0.9.0 (2021-09-12)
- Use namespaces.
- Support modules of 0.8 by compatibility mode.
- Call `__onInit` without factory and arguments.
- Adjust to changes of authentication modules.
- Support PHPUnit 9.

## 0.8.x

### 0.8.8.1 (2021-09-12)
- Show class name on failed logic invocation.
- Call `__onInit` without factory and arguments.
- Adjust to changes of authentication modules.

### 0.8.8.0 (2021-05-07)
- Bug fixes.

### 0.8.7.9 (2021-03-25)
- Extract database ACL to module Resource:Authentication and hook.
- Refactor clock to runtime.
- Add minimal demo, reach PHPStan level 2.

### 0.8.7.8 (2021-03-06)
- Use CeusMedia:Database for PDO integration.
- Extend log resource by strategies.
- Improve stylesheet loading and update AJAX controller.
- Remove support for hook handling using `create_function()`.
- Bug fixes.

### 0.8.7.7 (2021-01-31)
- Support PHP 8.
- Update AJAX controller.
- Add PHPStan and complete level 1.

### 0.8.7.6 (2020-11-16)
- Bug fix.

### 0.8.7.5 (2020-11-15)
- Check access before controller action sanity on dispatching.
- Support MIME type for AJAX requests.
- Use environment path in local module library.
- Fix reading of config property `protected`.

### 0.8.7.4 (2020-09-18)
- Extend module reader by deprecation tag.
- Avoid redirect loop in error handling of web site application.

### 0.8.7.3 (2020-08-09)
- Store dispatched controller, action and arguments with double underscore in request object.
- Add shortcut to `callHook` in logic class.

### 0.8.7.2 (2020-07-02)
- Load module config on controller construction if module ID is set.
- Remove SQL from loaded local modules.
- Bug fixes.

### 0.8.7.1 (2020-04-27)
- Support `system.display.errors` to disable error reporting.
- Extend database model to list distinct column values.
- Support jobs in module reader.
- Improve response handling.

### 0.8.7 (2020-01-26)
- Extend environment by framework version.
- Implement console session with dictionary.
- Protect CLI demos against HTTP access.

### 0.8.6.9 (2020-01-25)
- Add hook to define master template.
- Skip empty hooks in captain.
- Move config base key to web environment.
- Use CeusMedia:Database.

### 0.8.6.8 (2019-09-06)
- Update base URL handling in environment.
- Make language file extension configurable.
- Improve integration of PHP environment resource.
- Initialize logic pool in remote environment.
- Add first console demos and basic files for unit testing.

### 0.8.6.7 (2019-03-04)
- Prevent nested hook calls.
- Add logging of hook calls and redirects.
- Update load level handling of scripts and styles.
- Deprecate unused module handler.

### 0.8.6.6 (2018-11-23)
- Add cookie resource in web environment.
- Add basic environment data to page output.
- Update module handling.
- Add support for PHPUnit.

### 0.8.6.5 (2018-09-24)
- Add PHP versioning as resource.

### 0.8.6.4 (2018-08-08)
- Copy redirect from controller to hook and restart from controller to environment.
- Deprecation: add method to set version to compare against.

### 0.8.6.3 (2018-07-26)
- Add run level constants to captain and apply them.
- Add main library config file and deprecation class.

### 0.8.6.2 (2018-07-23)
- Add support for hook run level and a basic hook class.
- Improve creation of logic instances.

### 0.8.6.1 (2018-07-13)
- Extend controller by `getLogic` and `getModel`, logic by `getModel`.
- Add README.

### 0.8.6 (2018-06-20)
- Replace environment interface by abstract class.
- Refactor stylesheet load level to integer 0-9.
- Allow comma separated list on `populateTexts`.
- Add shortcut `hasModule`.
- Deprecate navigation helpers.

### 0.8.5.7 (2018-04-06)
- Ignore not existing classes on class method disclosure.
- Improve default logging and view template handling.

### 0.8.5.6 (2018-04-05)
- Model: improve `getAll` if fields are selected, allow to switch HTML stripping on `editByIndices`.
- Extend log resource by context.
- Extend JavaScript resource by method to add a module script.

### 0.8.5.5 (2018-01-26)
- Extend environment by config path setting.
- Bug fixes.

### 0.8.5.4 (2017-12-20)
- Update language support in environment classes.

### 0.8.5.3 (2017-10-25)
- Add file model classes.
- Use hooks for exception handling.
- Carry HTTP code on responding an error.

### 0.8.5.2 (2017-10-09)
- Add environment modes and their detection.
- Add basic logic classes and evolve logic pool.
- Add abstract model and JSON REST model.
- Allow whitespace before and after module config values.
- Improve AJAX error handling.
- Disable support for template engine in view.

### 0.8.5.1 (2017-06-07)
- Extend `getAllByIndex` and `getAllByIndices` by fields argument.

### 0.8.5 (2017-05-29)
- Extend setting public links by append mode.

### 0.8.4.9 (2017-05-23)
- Allow revision for JavaScript, too.
- Adjust controller detection to changes in module Info:Pages.

### 0.8.4.8 (2017-04-25)
- Set module as body class correctly.
- Improve model key validation.

### 0.8.4.7 (2017-04-10)
- Add AJAX controller.

### 0.8.4.6 (2017-02-07)
- Add hook `Controller::onDetectPath` to detect default and preferred controller path.
- Change handling of failed dispatch.

### 0.8.4.5 (2016-12-17)
- Speed up count queries of models.
- Add make file.

### 0.8.4.4 (2016-12-08)
- Secure HTML output of messenger resource.
- Read accessible links from modules and update detection of rights.
- Add static version of `View::renderContent`.
- Improve support for console applications.

### 0.8.4.3 (2016-09-20)
- Extend model by `getPrimaryKey`.
- Add non-final construction mode and dummy session resource.
- Improve detection of base URI.

### 0.8.4.2 (2016-06-08)
- Use absolute environment URI as local module path.

### 0.8.4.1 (2016-05-27)
- Add support for common styles and images.

### 0.8.4 (2016-05-27)
- Extend helper management.
- Update language handling and stabilize automatic loading.
- Integrate duration phraser into timestamp helper.
- Improve exception handling and style ordering.
- Handle roles without rights correctly.

### 0.8.3 (2016-04-15)
- Reactivate log environment resource, readable via `$env->getLog()`, and use it on failing hook calls.
- Extend controller by method to call hooks and by `setPageTitle`.
- Improve captain and HTTP status codes of AJAX responses.
- Make helpers renderable by default.
- Extend module reader by company email and license title.
- Remove deprecated view helpers (LanguageSelector, DurationPhraser, Piwik tracker) and resources (TokenStore, FieldDefinition), partly replaced by modules.

### 0.8.2 (2015-09-14)
- Extend ACL check in dispatcher.
- Prepare support of module sources.
- Change file extension from `php5` to `php`.

### 0.8.1 (2015-08-18)
- Adjust class calls to current CeusMedia:Common version.
- Fix `populateTexts`, module reader and handling of not rewritten requests.

## 0.8 (2015-07-06) and before

First tagged version. The history starts in April 2010 with almost 2000 commits,
most of them about modules, themes and tools, which have been part of this repository at that time.

# MageSuite_ExtendedException

## Overview

- Module: `MageSuite_ExtendedException`
- Namespace: `MageSuite\ExtendedException`
- Package: `creativestyle/magesuite-extended-exception`
- GitLab repo: `magesuite/extended-exception`
- Project: reusable MageSuite module
- Depends on:
  - `monolog/monolog` ^3.0 (composer): processors take and return `Monolog\LogRecord`
  - `Magento_Store`, `Magento_Config` (not declared): config scope and admin section
- Admin config: Advanced tab (`advanced`), section `extended_exception` (default scope only)
- ACL: `MageSuite_ExtendedException::config_extended_exception`
- Config reader: none; processors read config through the `Service/ScopeConfigProvider.php` trait
- Docs: Confluence page linked in `README.md`

## Summary

Adds request context to every record of Magento's main logger (`system.log`, `exception.log`, `debug.log`): URL, HTTP method and client IP, memory usage and peak, application mode, GET and POST data with credentials masked, cookie names and a whitelist of request headers. Each of the four Monolog processors can be switched off in the admin. It also ships a CLI command and a storefront URL that throw an exception, to test the logging.

## Features

### 1. Monolog processors

- Entry: `etc/di.xml` (global), argument `processors` of `Magento\Framework\Logger\Monolog`, items `0`–`3`: `Processor/WebProcessor.php`, `MemoryPeakUsageProcessor.php`, `MemoryUsageProcessor.php`, `ExtraDataProcessor.php`
- Config: `extended_exception/processors/web_processor`, `memory_peak_processor`, `memory_usage_processor`, `extra_data_processor`, all default `1`
- Logic:
  - Web, MemoryPeak and MemoryUsage extend the Monolog processors and only add a config check; Web is skipped without `REQUEST_URI` (CLI, cron)
  - ExtraData adds `app_mode`, `get`, `post`, `cookies` (names only) and `server` (`RequestDataSanitizer::ALLOWED_SERVER_KEYS`) to `extra`
  - ExtraData skips messages containing `Cron Job` or `cache_clear` (case-insensitive)
- Gotchas:
  - only the `Magento\Framework\Logger\Monolog` type gets the processors; custom loggers (virtual types, own `Logger` classes) do not
  - the item keys `0`–`3` merge by name with any other module that adds processors to the same argument; reuse of a key replaces a processor
  - processors cannot get constructor dependencies for config (the logger is built very early), so the trait reads `ScopeConfigInterface` and `App\State` from the ObjectManager; a `DomainException` (config not loaded yet, e.g. during `setup:install`) reinitialises config and returns the record unchanged (MGS-5282)
  - config is read at store scope although the fields exist only at default scope
  - the Web processor logs the client IP (personal data)

### 2. Masking of credentials (MGS-5897)

- Why: a private security report (CWE-532) found credentials and session data written to log files
- Entry: `Service/RequestDataSanitizer.php`, used by `ExtraDataProcessor::collectRequestData()`
- Logic:
  - values whose key contains `pass`, `pwd`, `secret`, `token`, `form_key`, `authorization`, `api_key`, `cc_number`, `cc_cid`, `cvv` or `card_number` become `******`, recursively in nested arrays
  - cookies: names only; `$_SERVER`: whitelist only (no `HTTP_COOKIE`, `HTTP_AUTHORIZATION`, environment variables); no session data
- Gotchas:
  - other personal data in GET/POST (names, addresses, emails) is still logged unmasked
  - `setExtraData()` replaces the data on every record, so values added through the public `addExtraData()` are overwritten; no caller of these methods found in `vendor/creativestyle` or `app/code`

### 3. Test triggers

- Entry: CLI `exception:throw` (`Console/Command/ThrowException.php`, registered in `CommandList`, `etc/di.xml`); storefront route `extended_exception` → `Controller/Exception/Index.php` (`/extended_exception/exception/index`)
- Logic:
  - the command logs an error and throws a `LocalizedException`; the controller only throws
- Gotchas:
  - the storefront URL is public in every environment, so anyone can write exceptions to the logs

## Tests

- `Test/Integration/Processor/ExtraDataProcessorTest.php`: secrets in GET, nested POST, cookies and server data stay out of the record, non-secret values stay in
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-extended-exception/Test/Integration/` (run as in `mgs-cli`)
- Not covered: the config switches, the Web and memory processors, message exclusions

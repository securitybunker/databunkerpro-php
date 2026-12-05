# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Note: `replaceFileTags` is removed, `getFile` no longer returns file content by default, and
`getAppData` takes request metadata as its 5th argument. See **Removed** and **Changed** before
upgrading.

### Added
- File tags: `addFileTags`, `deleteFileTags`, `renameFileTag`
- Token tags: `addTokenTags`, `deleteTokenTags`, `renameTokenTag`, and `bulkListTokensByTag`.
  `createToken` and `createTokensBulk` already accept `tags` in their options.
- `downloadFile` returns the decrypted file content (FileDownload)
- `getFile` can select a file by `tag`
- `getAppData` takes an optional `$version`, before `$requestMetadata`

### Changed
- `getFile` returns metadata only. Pass `'full' => true` to get the content base64-encoded
  in `filedata`, or use `downloadFile`. The `raw` option is removed.
- `getAppData($mode, $identity, $appname, $version = null, $requestMetadata = null)`: request
  metadata moved from the 4th to the 5th argument

### Removed
- `replaceFileTags`: the server no longer offers FileReplaceTags

### Fixed
- `rawRequest` did not send `X-Bunker-Tenant`, so it failed for tenants other than the default

## [1.1.1] - 2026-08-11

Supersedes 1.1.0, which was tagged and withdrawn before it saw general use. Everything
below shipped in 1.1.1; there is no installable 1.1.0.

Note: this release removes five public methods and renames two. They wrapped internal
portal endpoints that were not part of the public API. See **Removed** and **Fixed**
below before upgrading from 1.0.0.

### Added
- File Storage API: `createFile`, `getFile`, `listUserFiles`, `replaceFileTags`, `deleteFile`
- `bulkListFilesByTag` to list files carrying a tag across all users in a tenant
- Optional `tag` filter on `listUserFiles`
- `bulkListAllUsers`, `deleteUsersBulk`, `listUserVersions`, `deleteAppData`, `listAppDataVersions`

### Fixed
- `bulkListUserRequests` and `bulkListAuditEvents` called `BulkListUserRequests` and
  `BulkListAuditEvents`, which do not exist on the server. They now call
  `BulkListAllUserRequests` and `BulkListAllAuditEvents`, and were renamed to
  `bulkListAllUserRequests` and `bulkListAllAuditEvents` to match.
- Removed `curl_close()` calls, which PHP 8.5 deprecates and which have been a no-op
  since PHP 8.0. They emitted a deprecation notice on every request under PHP 8.5.
- `composer.json` now requires `ext-curl`. The client uses cURL on every request but never
  declared it, so Composer would install on a host without the extension and fail at runtime.

### Removed
- `preloginUser`, `loginUser`, `createCaptcha`, `getUIConf` and `getTenantConf`. These wrapped
  internal portal endpoints that are not part of the public API. `getTenantConf` additionally
  called `TenantGetConf`, which does not exist on the server.

### Changed
- Development dependencies raised: `phpunit/phpunit` to `^9.6`, `squizlabs/php_codesniffer` to `^4.0`
- CI now tests against PHP 7.3, 7.4, 8.0, 8.1, 8.2 and 8.3. PHP 7.3 remains the minimum
  supported version — the client uses no syntax above it.
- README corrected: it claimed PHP 5.6 while `composer.json` has required 7.3 since 1.0.0

## [1.0.0] - 2024-03-21

### Added
- Initial release of DatabunkerPro PHP Client
- Support for PHP 5.6 and higher
- Basic API client functionality
- Comprehensive test suite
- GitHub Actions CI workflow
- Code quality tools (PHPUnit, PHP_CodeSniffer) 
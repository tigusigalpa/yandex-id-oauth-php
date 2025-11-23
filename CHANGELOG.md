# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2024-11-23

### Breaking Changes
- **Return types**: `exchangeCode()`, `exchangeCodeWithPkce()`, and `refreshToken()` now return `TokenResponse` objects instead of arrays
- **Return type**: `getUserInfo()` now returns `UserInfo` object instead of array
- **Constructor**: Added optional `LoggerInterface` parameter to `YandexIdClient`
- **Exception handling**: Methods now throw structured exceptions instead of returning error arrays

### Added
- Custom exception hierarchy (`YandexIdException`, `ApiException`, `InvalidRequestException`, `InvalidStateException`)
- Input validation for all public methods with descriptive error messages
- PSR-3 logging integration with automatic Laravel logger injection
- DTO classes: `TokenResponse` and `UserInfo` with helper methods
- Token revocation support via `revokeToken()` method
- Improved Guzzle HTTP client configuration with timeouts (30s timeout, 10s connect timeout)
- Comprehensive error handling for HTTP requests and JSON parsing
- Helper methods in DTO: `getFullName()`, `getDisplayName()`, `getPrimaryEmail()`, `getAvatarUrl()`, `isValid()`, `isExpired()`
- Development dependencies: PHPUnit, Mockery, PHPStan, PHP_CodeSniffer
- Detailed migration guide in README

### Changed
- Enhanced security with PKCE support improvements
- Better error context in exceptions with request/response details
- Improved state validation for CSRF protection
- Automatic logger injection in Laravel service provider

### Fixed
- Proper handling of null HTTP responses in exceptions
- JSON decode error handling with descriptive messages
- URL validation for configuration parameters

### Security
- Added timeout configurations to prevent hanging requests
- Enhanced input validation prevents injection attacks
- Improved state validation for CSRF protection

## [1.0.0] - 2024-11-23

### Added
- Basic OAuth flow implementation
- Laravel integration with service provider and facade
- PKCE support for enhanced security
- Configuration management
- Basic documentation

[2.0.0]: https://github.com/tigusigalpa/yandex-id-oauth-php/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/tigusigalpa/yandex-id-oauth-php/releases/tag/v1.0.0
# Changelog

All notable changes to this project will be documented in this file.

## [1.1.0] - 2026-05-02
### Added
- **Branch/Tag Support**: You can now specify `version` or `branch` in source configurations.
- **Skip Switch**: Use `REPO_FETCHER_SKIP=1` to disable the plugin temporarily.
- **Custom Cache Directory**: Support for `REPO_FETCHER_CACHE_DIR` environment variable and `repo-fetcher-cache-dir` config key.
- **Improved Safety**: Enhanced path validation to prevent accidental deletions of base directories.
- **Better Logging**: More informative output in verbose mode.

### Fixed
- **Code Style**: Consistent 4-space indentation and PSR-12 compliance.
- **Indentation**: Fixed inconsistent indentation in core files.
- **Error Handling**: More descriptive error messages for cloning and updating failures.

### Changed
- **Branding**: Completed renaming from `monorepo-fetcher` to `repo-fetcher`.

## [1.0.0] - 2026-05-02
### Initial Release
- Renamed from `monorepo-fetcher` to `repo-fetcher`.
- Added support for single-package repositories (mapping root to named subdirectory).
- Added safety checks for `removeRecursive`.

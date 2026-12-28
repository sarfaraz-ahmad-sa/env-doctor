# Changelog

All notable changes to Env Doctor are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.0.0] - 2026-12-28

### Added

- Zero-dependency `.env` parser with quotes, comments, `export` and inline comments.
- Production checks for debug mode, app key, weak/empty DB password, HTTP URL,
  insecure session cookies, debug log level, array cache and sync queue.
- Human-readable and `--json` output with exit codes for CI.
- Dependency-free test suite (19 tests).
- MIT license and documentation.

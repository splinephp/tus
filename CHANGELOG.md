# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While the project is in the `0.x` series the public API is not considered stable:
behaviour may change in any minor release.

## [Unreleased]

## [0.1.0] - 2026-11-29

Initial public release.

### Added

- **A TUS 1.0.0 server for PSR-7.** `TusServer::handleRequest()` takes any
  PSR-7 server request and answers through the PSR-17 response factory passed
  to the constructor, so it works with whichever HTTP implementation the
  application already uses. `OPTIONS`, `POST`, `HEAD`, `PATCH` and `DELETE`
  are handled.

- **Protocol extensions.** `creation`, `creation-with-upload`, `checksum`
  (md5, sha1, sha256 and sha512), `concatenation` and `termination`, plus
  `crosscheck` when the storage backend supports it. A chunk sent with
  `Upload-Checksum` is held back until it is verified: on a mismatch the
  server answers `460`, discards only that chunk and keeps the upload at its
  offset, so the client can send the chunk again.

- **Pluggable storage.** `StorageInterface` describes where uploads and their
  metadata live; `FilesystemStorage` keeps them in a directory, with file
  locking around appends and reads. `completeAndFetch()` moves a finished
  upload to its final directory and `completeAndStream()` returns it as a
  stream.

- **Upload events.** Pass any PSR-14 dispatcher to `setEventDispatcher()` to
  receive `UploadCreated` (which a listener can `reject()`, answering `403`
  before anything is written), `UploadProgressed`, `UploadCompleted` and
  `UploadTerminated`.

- **MIME type validation.** `setAllowedMimeTypes()` checks each finished
  upload against the type sniffed from its contents, never the client's
  `filetype` metadata. A rejected upload is deleted. `UploadCompleted` carries
  the detected type in `mimeType`, so the application picks the final name
  and extension; the server never renames a file.

- **Size limits and cleanup.** `calculateMaxSize()` reads the limit from
  `php.ini`; `cleanTmpDir()` removes upload leftovers older than a day.

[Unreleased]: https://github.com/splinephp/tus/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/splinephp/tus/releases/tag/v0.1.0

# OpenSpout maintenance fork

The 6.0 series requires PHP 8.6 or later in the 8.x series. This fork publishes standard semantic versions from `main` and keeps the Composer package name `openspout/openspout`. Version 5.12.2-patch.1 remains available to projects using PHP 8.3–8.5.

The library is based on upstream [v5.12.2](https://github.com/openspout/openspout/releases/tag/v5.12.2), commit `0fe609da95101d537411f4a978345f2f882eb935`. It retains the existing MIT and historical Apache-2.0 notices. The fork detects libxml failures from `XMLReader::expand()` while reading spreadsheets.

Version 6.0.1 stops XLSX and ODS row iteration when the XML reader reaches the end of its input. The XLSX reader releases its shared-string cache if parsing fails and accepts workbooks whose declared string count differs from the number of entries. See upstream [#430](https://github.com/openspout/openspout/pull/430), [#447](https://github.com/openspout/openspout/pull/447), and [#416](https://github.com/openspout/openspout/pull/416).

Version 6.0.2 removes the legacy PHP reflection branch and uses integer division when converting column indices to spreadsheet column letters.

Version 6.0.3 writes a valid `A1` dimension for empty XLSX sheets. XLSX and ODS writers reuse wrap styles for multiline cells and respect an explicit wrapping preference. The XLSX reader preserves escaped letters in date formats, including the literal `T` in timestamps.

## Install

Configure this repository in the consuming project's root Composer configuration and require the release.

```sh
composer config repositories.cppla-openspout vcs https://github.com/cppla/openspout
composer require 'openspout/openspout:^6.0'
```

## Checks

```sh
composer install --prefer-dist --no-interaction
composer validate --strict
composer check-platform-reqs
vendor/bin/phpunit --no-coverage --no-logging
php -d memory_limit=64M tests/Compatibility/streaming.php
```

Run tests as an ordinary user: the upstream suite includes deliberately unreadable-file fixtures.
The streaming check writes and reads 100,000 XLSX rows and 2,000 rows each of ODS and CSV,
including Unicode, multiline values, leading zeroes, long numeric strings, and formula-like text.
It verifies that XLSX/ODS contain no formula elements/attributes and keeps PHP peak allocations
below 32 MiB under a 64 MiB PHP limit. Generated files are confined to its own temporary directory.
CSV round trips check literal preservation only: CSV has no cell typing and is not claimed safe
for opening untrusted formula-like data in a spreadsheet application.

## Integration requirements

OpenSpout is not a namespace-only replacement for Box Spout 3 or Dcat EasyExcel.
Use a dedicated exporter that retains Dcat's chunked all/current/selected row scopes.
For card secrets and other untrusted strings, explicitly construct `StringCell` rather than
using `Cell::fromValue` or `Row::fromValues`, which can infer formulas.
Reuse immutable `Style` instances across cells. Writers register a wrapping variant once per style for multiline text when the style leaves wrapping unspecified.
The included streaming check demonstrates this supported integration pattern.

## Maintenance

Run the PHP 8.6 suite, the parser regression, the streaming checks, and the consuming application's export tests for releases. The development image includes Xdebug for coverage. Coverage is enabled by the Makefile for PHPUnit and Infection.

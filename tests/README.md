# Tests

`composer test` runs the PHPUnit suite. There is no WordPress to load: the
core functions the library and its dependencies touch are stubbed in
`bootstrap.php`, and the HTTP API answers from a queue
(`Support/FakeHttp.php`) that also records every request, so a test can say
exactly what was asked for and how often.

- **SnapshotTest** -- cleaning, the round trip through an option, only and
  without, carrying last good rates, freshness by date, and rates that jumped.
- **RatesTest** -- each provider asked only for what is missing, failures and
  other bases passed over, the error when nothing came back, and the rounding.
- **Providers/** -- the dataset's endpoints in order and each fallback, and the
  ECB's file read and crossed to another base.
- **StructureTest** -- file length, and other packages named so a build renames them.

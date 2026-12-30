---
name: run-spider-boxes-tests
description: Run Spider Boxes PHPUnit and frontend checks against the Local WordPress site. Use when verifying plugin changes, schema updates, REST contracts, or builder behavior.
---

# Run Spider Boxes tests

1. Confirm Composer and pnpm dependencies are installed.
2. Confirm the Local site MySQL is running. This site uses port `10004`; `tests/bootstrap.php` sets that port for CLI.
3. Run `vendor/bin/phpunit`.
4. Run `pnpm type-check` and `pnpm build` after UI changes.
5. If PHPUnit cannot connect, start the Local site services and retry. Do not point tests at the unrelated MySQL on port 3306.

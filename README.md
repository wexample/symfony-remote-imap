# symfony-remote-imap

Version: 2.0.1

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemoteImap\WexampleSymfonyRemoteImapBundle::class => ['all' => true],
```

Nothing to configure: every account is given at the call.

`symfony-remote-imap` opens mailboxes over IMAP from a Symfony app: it signs in to an account, and tells whether one signs in. It runs on `directorytree/imapengine`, written in plain PHP — the `imap` extension, out of PHP's core since 8.4, is not needed.

It keeps nothing: an account's server and password come from the application, a `symfony-wallet` credential say, and the mailbox it hands out is the caller's to read and disconnect.

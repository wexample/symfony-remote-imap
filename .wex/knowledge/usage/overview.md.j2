## An account

`ImapAccess` is what opens a mailbox: host, username, password, encryption (`ssl`, the default, on 993; `starttls` or `none` on 143) and port, which follows the encryption unless given.

```php
$access = new ImapAccess('ssl0.ovh.net', 'ada@example.com', $password);

// From named values, as a symfony-wallet credential holds them:
$access = ImapAccess::fromArray($credential->getParameterValues());
```

## Checking it

```php
$status = $connector->check($access);   // php-remote's RemoteStatus
```

Up with the number of its folders, down with the server's reason, unconfigured while host, username or password is empty. The latency is measured the way symfony-remote's registry measures a remote's (`RemoteStatus::measure()`). Nothing throws.

IMAP is a family of remotes rather than one: its remotes are the accounts, which the application holds as data. None is listed among the app's remotes; each is checked here, on its access.

## Reading it

```php
$mailbox = $connector->open($access);   // imapengine's Mailbox, signed in

try {
    foreach ($mailbox->folders()->get() as $folder) {
        // $folder->messages()->...
    }
} finally {
    $mailbox->disconnect();
}
```

The connector keeps no connection, which is what lets it serve from a long-lived worker: each call opens its own, the caller closes it.

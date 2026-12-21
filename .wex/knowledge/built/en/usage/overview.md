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
$subjects = $connector->session($access, function (MailboxInterface $mailbox): array {   // imapengine's, signed in
    $subjects = [];

    foreach ($mailbox->inbox()->messages()->withHeaders()->get() as $message) {
        $subjects[] = $message->subject();
    }

    return $subjects;
});
```

The mailbox is handed to the work and closed once it returns or throws — what it throws goes on to whoever asked. The connector keeps no connection, which is what lets it serve from a long-lived worker: each session opens its own.

## The sessions themselves

While symfony-remote's `report_calls` is on, a session is told as php-remote's `RemoteCall`, like a request to an API:

| | |
|---|---|
| remote | `imap` (`ImapConnector::REMOTE_KEY`), whatever the account: the accounts are told apart by their server |
| method, address | `IMAP`, and the server under the scheme of its encryption — `imaps://ssl0.ovh.net:993` —, never the username |
| status | none: nothing in a session answers one. It went through unless something stopped it |
| time | the whole session, from the connection to the leaving |
| bytes | each line sent and each reply read, as the library tells them |
| error | what stopped it — the server's refusal, the timeout, what the work threw —, the password masked wherever it is quoted |

One row is one session, however many commands it took: a folder synchronised in a single session is a single row. The check of an account is a session like another.

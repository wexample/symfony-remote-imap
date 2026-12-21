`symfony-remote-imap` opens mailboxes over IMAP from a Symfony app: it signs in to an account, and tells whether one signs in. It runs on `directorytree/imapengine`, written in plain PHP — the `imap` extension, out of PHP's core since 8.4, is not needed.

It keeps nothing: an account's server and password come from the application, a `symfony-wallet` credential say, and a mailbox is open for the time of the work it is asked for — a session, which the connector closes.

A session is what the app asks of a mail server, as a request is of an API: while the app reports its calls (symfony-remote's `report_calls`, which symfony-remote-traffic turns on), each is told with them — its server, how long it lasted, what went over the wire, what stopped it, and nothing of the account or of the mails.

<?php

namespace Wexample\SymfonyRemoteImap\Service;

use DirectoryTree\ImapEngine\Mailbox;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;

/**
 * Opens mailboxes over IMAP (imapengine, plain PHP: no ext-imap). Keeps no
 * connection: each call hands its mailbox to the caller, who disconnects it.
 *
 * A family of remotes rather than one: its remotes are the accounts, which the
 * application holds as data. None is in the registry of symfony-remote; each is
 * checked here, on its access, the way the registry checks a remote.
 */
final readonly class ImapConnector
{
    /** Seconds a connection waits for the server before giving up. */
    public const int TIMEOUT = 15;

    /** A mailbox signed in; the caller disconnects it. */
    public function open(ImapAccess $access): Mailbox
    {
        $mailbox = new Mailbox([
            'host' => $access->host,
            'port' => $access->port,
            'encryption' => $access->encryption->toTransport(),
            'username' => $access->username,
            'password' => $access->password,
            'timeout' => self::TIMEOUT,
        ]);
        $mailbox->connect();

        return $mailbox;
    }

    /**
     * Whether the account signs in: up with the number of its folders, down
     * with the server's reason, unconfigured while a field is missing.
     */
    public function check(ImapAccess $access): RemoteStatus
    {
        if (! $access->isComplete()) {
            return RemoteStatus::unconfigured('Host, username and password are required.');
        }

        return RemoteStatus::measure(function () use ($access): RemoteStatus {
            $mailbox = $this->open($access);

            try {
                $folders = count($mailbox->folders()->get());
            } finally {
                $mailbox->disconnect();
            }

            return RemoteStatus::up(sprintf('%d folders.', $folders));
        });
    }
}

<?php

namespace Wexample\SymfonyRemoteImap\Service;

use DirectoryTree\ImapEngine\Mailbox;
use Throwable;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;

/**
 * Opens mailboxes over IMAP (imapengine, plain PHP: no ext-imap). Keeps no
 * connection: each call hands its mailbox to the caller, who disconnects it.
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

        $start = microtime(true);

        try {
            $mailbox = $this->open($access);

            try {
                $folders = count($mailbox->folders()->get());
            } finally {
                $mailbox->disconnect();
            }
        } catch (Throwable $e) {
            return RemoteStatus::down($e->getMessage())
                ->withLatency((microtime(true) - $start) * 1000);
        }

        return RemoteStatus::up(sprintf('%d folders.', $folders))
            ->withLatency((microtime(true) - $start) * 1000);
    }
}

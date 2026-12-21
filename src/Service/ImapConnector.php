<?php

namespace Wexample\SymfonyRemoteImap\Service;

use DirectoryTree\ImapEngine\Connection\ImapConnection;
use DirectoryTree\ImapEngine\Connection\Loggers\LoggerInterface;
use DirectoryTree\ImapEngine\Connection\Streams\ImapStream;
use DirectoryTree\ImapEngine\Connection\Streams\StreamInterface;
use DirectoryTree\ImapEngine\Mailbox;
use DirectoryTree\ImapEngine\MailboxInterface;
use Wexample\PhpRemote\Class\RemoteOperation;
use Wexample\PhpRemote\Class\RemoteReporter;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;
use Wexample\SymfonyRemoteImap\Class\ImapWireCounter;

/**
 * Opens mailboxes over IMAP (imapengine, plain PHP: no ext-imap), a session at
 * a time: the mailbox is signed in, handed to the work it is opened for, and
 * closed whatever that work does. No connection is kept.
 *
 * A family of remotes rather than one: its remotes are the accounts, which the
 * application holds as data. None is in the registry of symfony-remote; each is
 * checked here, on its access, the way the registry checks a remote.
 *
 * A session is what is asked of a mail server, as a request is of an API: while
 * the application reports its calls, each is told as one — under REMOTE_KEY, at
 * the address of its server, with how long it lasted, what went over the wire
 * and what stopped it. One row for the whole of it, however many commands it
 * took, and nothing of the account or of the mails.
 */
final readonly class ImapConnector
{
    /** Seconds a connection waits for the server before giving up. */
    public const int TIMEOUT = 15;

    /** The key the sessions are told under, the accounts told apart by their server. */
    public const string REMOTE_KEY = 'imap';

    /** What a session is called, where a request has its method. */
    public const string METHOD = 'IMAP';

    /**
     * @param RemoteReporter|null  $callReporter whom the sessions are told to; none while the application does not report its calls
     * @param StreamInterface|null $stream       what the sessions go over; a socket of the library's own unless said
     */
    public function __construct(
        private ?RemoteReporter $callReporter = null,
        private ?StreamInterface $stream = null,
    ) {
    }

    /**
     * Signs in, hands the mailbox to $work, and signs out once it is done or
     * stopped: what it throws goes on to whoever asked.
     *
     * @template T
     *
     * @param callable(MailboxInterface): T $work
     *
     * @return T
     */
    public function session(
        ImapAccess $access,
        callable $work
    ): mixed {
        if (null === $this->callReporter) {
            return $this->run($access, $work);
        }

        return $this->callReporter->observe(
            self::REMOTE_KEY,
            self::METHOD,
            $access->getAddress(),
            fn (RemoteOperation $operation): mixed => $this->run($access, $work, new ImapWireCounter($operation)),
            [$access->password],
        );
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

        return RemoteStatus::measure(fn (): RemoteStatus => RemoteStatus::up(sprintf(
            '%d folders.',
            $this->session($access, static fn (MailboxInterface $mailbox): int => count($mailbox->folders()->get()))
        )));
    }

    /**
     * @param LoggerInterface|null $wire told each line sent and each reply read, by the library's own connection
     */
    private function run(
        ImapAccess $access,
        callable $work,
        ?LoggerInterface $wire = null
    ): mixed {
        $mailbox = new Mailbox([
            'host' => $access->host,
            'port' => $access->port,
            'encryption' => $access->encryption->toTransport(),
            'username' => $access->username,
            'password' => $access->password,
            'timeout' => self::TIMEOUT,
        ]);
        $mailbox->connect(new ImapConnection($this->stream ?? new ImapStream(), $wire));

        try {
            return $work($mailbox);
        } finally {
            $mailbox->disconnect();
        }
    }
}

<?php

namespace Wexample\SymfonyRemoteImap\Class;

use DirectoryTree\ImapEngine\Connection\Loggers\LoggerInterface;
use Wexample\PhpRemote\Class\RemoteOperation;

/**
 * What the library says of its wire — each line it sends, each reply it
 * reads —, counted into the session being told: the bytes only, never the
 * lines, which carry the password and the mails.
 */
final readonly class ImapWireCounter implements LoggerInterface
{
    /** What ends each line sent, which the library leaves out of what it says. */
    private const int LINE_END = 2;

    public function __construct(
        private RemoteOperation $operation,
    ) {
    }

    public function sent(string $message): void
    {
        $this->operation->addSent(strlen($message) + self::LINE_END);
    }

    public function received(string $message): void
    {
        $this->operation->addReceived(strlen($message));
    }
}

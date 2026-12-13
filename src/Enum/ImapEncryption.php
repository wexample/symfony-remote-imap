<?php

namespace Wexample\SymfonyRemoteImap\Enum;

/**
 * How the connection to the server is secured: TLS from the first byte
 * (`ssl`, port 993), upgraded after a plain greeting (`starttls`, port 143),
 * or not at all.
 */
enum ImapEncryption: string
{
    case Ssl = 'ssl';
    case Starttls = 'starttls';
    case None = 'none';

    /** The value imapengine's `encryption` option takes; empty is plain TCP. */
    public function toTransport(): string
    {
        return match ($this) {
            self::Ssl => 'ssl',
            self::Starttls => 'starttls',
            self::None => '',
        };
    }

    public function defaultPort(): int
    {
        return self::Ssl === $this ? 993 : 143;
    }
}

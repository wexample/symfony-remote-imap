<?php

namespace Wexample\SymfonyRemoteImap\Class;

use Wexample\SymfonyRemoteImap\Enum\ImapEncryption;

/**
 * What opens a mailbox: its server and its account. Built by the application
 * from wherever it keeps them — a symfony-wallet credential, say — and never
 * stored by this package.
 */
final readonly class ImapAccess
{
    public int $port;

    public function __construct(
        public string $host,
        public string $username,
        #[\SensitiveParameter]
        public string $password,
        public ImapEncryption $encryption = ImapEncryption::Ssl,
        ?int $port = null,
    ) {
        $this->port = $port ?? $encryption->defaultPort();
    }

    /**
     * From named values, as a credential holds them: `host`, `port`,
     * `encryption`, `username`, `password`. A missing one is empty, which
     * isComplete() then reports.
     *
     * @param array<string, string|null> $values
     */
    public static function fromArray(array $values): self
    {
        $port = trim((string) ($values['port'] ?? ''));

        return new self(
            host: trim((string) ($values['host'] ?? '')),
            username: trim((string) ($values['username'] ?? '')),
            password: (string) ($values['password'] ?? ''),
            encryption: ImapEncryption::tryFrom((string) ($values['encryption'] ?? '')) ?? ImapEncryption::Ssl,
            port: '' === $port ? null : (int) $port,
        );
    }

    /**
     * Where the mailbox is, as an address: its server and its port, under the
     * scheme its encryption gives it — and nothing of the account.
     */
    public function getAddress(): string
    {
        return sprintf('%s://%s:%d', ImapEncryption::Ssl === $this->encryption ? 'imaps' : 'imap', $this->host, $this->port);
    }

    public function isComplete(): bool
    {
        return '' !== $this->host && '' !== $this->username && '' !== $this->password;
    }
}

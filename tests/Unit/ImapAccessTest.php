<?php

namespace Wexample\SymfonyRemoteImap\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;
use Wexample\SymfonyRemoteImap\Enum\ImapEncryption;

class ImapAccessTest extends TestCase
{
    public function testThePortFollowsTheEncryptionUnlessGiven(): void
    {
        $this->assertSame(993, (new ImapAccess('imap.example.org', 'me', 'secret'))->port);
        $this->assertSame(143, (new ImapAccess('imap.example.org', 'me', 'secret', ImapEncryption::Starttls))->port);
        $this->assertSame(143, (new ImapAccess('imap.example.org', 'me', 'secret', ImapEncryption::None))->port);
        $this->assertSame(1993, (new ImapAccess('imap.example.org', 'me', 'secret', port: 1993))->port);
    }

    public function testAnAccessIsReadFromNamedValuesAsACredentialHoldsThem(): void
    {
        $access = ImapAccess::fromArray(['host' => ' imap.example.org ', 'port' => '143', 'encryption' => 'starttls', 'username' => 'me', 'password' => ' kept as typed ']);

        $this->assertSame('imap.example.org', $access->host);
        $this->assertSame(143, $access->port);
        $this->assertSame(ImapEncryption::Starttls, $access->encryption);
        $this->assertSame(' kept as typed ', $access->password);
        $this->assertTrue($access->isComplete());
    }

    public function testAMissingValueLeavesItIncomplete(): void
    {
        $access = ImapAccess::fromArray(['host' => 'imap.example.org', 'encryption' => 'unknown']);

        // An encryption it does not know is the safest one.
        $this->assertSame(ImapEncryption::Ssl, $access->encryption);
        $this->assertSame(993, $access->port);
        $this->assertFalse($access->isComplete());
    }

    public function testEachEncryptionIsWhatTheTransportCallsIt(): void
    {
        $this->assertSame('ssl', ImapEncryption::Ssl->toTransport());
        $this->assertSame('starttls', ImapEncryption::Starttls->toTransport());
        $this->assertSame('', ImapEncryption::None->toTransport());
    }
}

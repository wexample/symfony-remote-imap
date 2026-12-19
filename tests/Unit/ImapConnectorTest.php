<?php

namespace Wexample\SymfonyRemoteImap\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\PhpRemote\Enum\RemoteState;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;
use Wexample\SymfonyRemoteImap\Enum\ImapEncryption;
use Wexample\SymfonyRemoteImap\Service\ImapConnector;

class ImapConnectorTest extends TestCase
{
    public function testAnIncompleteAccessReadsUnconfiguredWithoutConnecting(): void
    {
        $status = (new ImapConnector())->check(new ImapAccess('imap.example.org', 'me', ''));

        $this->assertSame(RemoteState::Unconfigured, $status->state);
        $this->assertNull($status->latency);
    }

    public function testAServerOutOfReachReadsDownTimedAsTheRegistryTimesARemote(): void
    {
        // Nothing listens there: the connection is refused at once, on the machine itself.
        $status = (new ImapConnector())->check(new ImapAccess('127.0.0.1', 'me', 'secret', ImapEncryption::None, 1));

        $this->assertSame(RemoteState::Down, $status->state);
        $this->assertNotSame('', (string) $status->message);
        $this->assertIsFloat($status->latency);
    }
}

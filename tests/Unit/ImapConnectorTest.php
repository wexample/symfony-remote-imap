<?php

namespace Wexample\SymfonyRemoteImap\Tests\Unit;

use DirectoryTree\ImapEngine\Connection\Streams\FakeStream;
use DirectoryTree\ImapEngine\MailboxInterface;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Throwable;
use Wexample\PhpRemote\Class\RemoteCall;
use Wexample\PhpRemote\Class\RemoteReporter;
use Wexample\PhpRemote\Enum\RemoteState;
use Wexample\SymfonyRemoteImap\Class\ImapAccess;
use Wexample\SymfonyRemoteImap\Enum\ImapEncryption;
use Wexample\SymfonyRemoteImap\Service\ImapConnector;

class ImapConnectorTest extends TestCase
{
    /** What a server says to a mailbox signing in, listing its folders and leaving. */
    private const array SERVER = [
        '* OK IMAP4rev1 Service Ready',
        'TAG1 OK LOGIN completed',
        '* LIST (\HasNoChildren) "/" "INBOX"',
        '* LIST (\HasNoChildren) "/" "Sent"',
        'TAG2 OK LIST completed',
    ];

    /** @var list<RemoteCall> */
    private array $calls = [];

    private function access(): ImapAccess
    {
        return new ImapAccess('mail.example.org', 'me@example.org', 'hunter2-secret');
    }

    /**
     * A connector whose sessions go over the library's fake stream, answering $lines, and are told into $this->calls.
     *
     * @param list<string> $lines
     */
    private function connector(array $lines, bool $reporting = true): ImapConnector
    {
        $dispatcher = new class ($this->calls) implements EventDispatcherInterface {
            /**
             * @param list<RemoteCall> $calls
             */
            public function __construct(
                private array &$calls,
            ) {
            }

            public function dispatch(object $event): object
            {
                $this->calls[] = $event;

                return $event;
            }
        };

        return new ImapConnector($reporting ? new RemoteReporter($dispatcher) : null, (new FakeStream())->feed($lines));
    }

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

    public function testASessionHandsTheMailboxToTheWorkAndIsToldAsOneCall(): void
    {
        $folders = $this->connector(self::SERVER)->session(
            $this->access(),
            static fn (MailboxInterface $mailbox): int => count($mailbox->folders()->get())
        );

        $this->assertSame(2, $folders);
        $this->assertCount(1, $this->calls);
        $call = $this->calls[0];
        $this->assertSame(['imap', 'IMAP', 'imaps://mail.example.org:993'], [$call->remoteKey, $call->method, $call->url]);
        $this->assertSame('mail.example.org:993', $call->getHost());
        // Nothing in a session answers a status: it went through.
        $this->assertNull($call->statusCode);
        $this->assertFalse($call->isFailure());
        // The login, the list and the leaving; the greeting and the answers.
        $this->assertGreaterThan(strlen('TAG1 LOGIN TAG2 LIST TAG3 LOGOUT'), $call->sentBytes);
        $this->assertGreaterThan(strlen('INBOX Sent'), $call->receivedBytes);
    }

    public function testASessionTheServerRefusesIsToldWithItsReasonWhichGoesOnAndNothingOfTheAccount(): void
    {
        $connector = $this->connector(['* OK IMAP4rev1 Service Ready', 'TAG1 NO [AUTHENTICATIONFAILED] Invalid credentials for hunter2-secret']);

        try {
            $connector->session($this->access(), static fn (): int => 1);
            $this->fail('What refused the session is raised to whoever asked.');
        } catch (Throwable $exception) {
            $this->assertStringContainsString('AUTHENTICATIONFAILED', $exception->getMessage());
        }

        $this->assertCount(1, $this->calls);
        $call = $this->calls[0];
        $this->assertTrue($call->isFailure());
        $this->assertNull($call->statusCode);
        $this->assertStringContainsString('AUTHENTICATIONFAILED', (string) $call->error);
        $this->assertStringNotContainsString('hunter2-secret', $call->url.$call->error);
        $this->assertStringNotContainsString('me@example.org', $call->url);
    }

    public function testWhatStopsTheWorkIsToldAndTheMailboxLeftAllTheSame(): void
    {
        try {
            $this->connector(self::SERVER)->session($this->access(), static fn () => throw new \RuntimeException('The folder is gone.'));
            $this->fail('What stopped the work is raised to whoever asked.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('The folder is gone.', $exception->getMessage());
        }

        $this->assertSame('The folder is gone.', $this->calls[0]->error);
        $this->assertTrue($this->calls[0]->isFailure());
    }

    public function testTheCheckOfAnAccountIsASessionLikeAnother(): void
    {
        $status = $this->connector(self::SERVER)->check($this->access());

        $this->assertSame(RemoteState::Up, $status->state);
        $this->assertSame('2 folders.', $status->message);
        $this->assertCount(1, $this->calls);
    }

    public function testWhileCallsAreNotReportedASessionRunsAndNothingIsTold(): void
    {
        $folders = $this->connector(self::SERVER, false)->session(
            $this->access(),
            static fn (MailboxInterface $mailbox): int => count($mailbox->folders()->get())
        );

        $this->assertSame(2, $folders);
        $this->assertSame([], $this->calls);
    }
}

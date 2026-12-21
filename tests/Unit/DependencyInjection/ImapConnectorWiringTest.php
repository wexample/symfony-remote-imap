<?php

namespace Wexample\SymfonyRemoteImap\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\PhpRemote\Class\RemoteReporter;
use Wexample\SymfonyRemoteImap\DependencyInjection\WexampleSymfonyRemoteImapExtension;
use Wexample\SymfonyRemoteImap\Service\ImapConnector;

/**
 * The connector as an application's container builds it: handed whom to tell
 * its sessions to only while the application reports its calls.
 */
class ImapConnectorWiringTest extends TestCase
{
    private function reporterOf(bool $callsReported): ?RemoteReporter
    {
        $container = new ContainerBuilder();
        (new WexampleSymfonyRemoteImapExtension())->load([], $container);
        $container->getDefinition(ImapConnector::class)->setPublic(true);
        // The reporter is a service of the application either way: symfony-remote names it for the calls only while they are reported.
        $container->register(RemoteReporter::class, RemoteReporter::class);

        if ($callsReported) {
            $container->setAlias('wexample_symfony_remote.call_reporter', RemoteReporter::class);
        }

        $container->compile();

        return (new ReflectionProperty(ImapConnector::class, 'callReporter'))->getValue($container->get(ImapConnector::class));
    }

    public function testTheSessionsAreToldWhileTheAppReportsItsCalls(): void
    {
        $this->assertInstanceOf(RemoteReporter::class, $this->reporterOf(true));
    }

    public function testTheyAreNotOtherwiseEvenThoughAutowiringWouldFindTheReporter(): void
    {
        $this->assertNull($this->reporterOf(false));
    }
}

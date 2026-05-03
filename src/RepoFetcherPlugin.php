<?php

namespace Satusdev\RepoFetcher;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\Capable;
use Composer\Plugin\PluginInterface;
use Composer\Plugin\Capability\CommandProvider as CommandProviderCapability;
use Exception;

/**
 * Composer Plugin for Repo Fetcher.
 */
class RepoFetcherPlugin implements PluginInterface, EventSubscriberInterface, Capable
{
    /** @var Composer */
    private $composer;

    /** @var IOInterface */
    private $io;

    /**
     * @return array
     */
    public function getCapabilities(): array
    {
        return [
            CommandProviderCapability::class => CommandProvider::class,
        ];
    }

    /**
     * @param Composer $composer
     * @param IOInterface $io
     */
    public function activate(Composer $composer, IOInterface $io)
    {
        $this->composer = $composer;
        $this->io = $io;
    }

    /**
     * @param Composer $composer
     * @param IOInterface $io
     */
    public function deactivate(Composer $composer, IOInterface $io)
    {
        // No-op
    }

    /**
     * @param Composer $composer
     * @param IOInterface $io
     */
    public function uninstall(Composer $composer, IOInterface $io)
    {
        // No-op
    }

    /**
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'post-install-cmd' => 'onPostInstallOrUpdate',
            'post-update-cmd' => 'onPostInstallOrUpdate',
        ];
    }

    /**
     * Handler for post-install and post-update events.
     */
    public function onPostInstallOrUpdate(): void
    {
        if (getenv('REPO_FETCHER_SKIP') === '1' || (isset($_ENV['REPO_FETCHER_SKIP']) && $_ENV['REPO_FETCHER_SKIP'] === '1')) {
            $this->io->write('<info>RepoFetcherPlugin: Skipping (REPO_FETCHER_SKIP is set).</info>');
            return;
        }

        $this->io->write('<info>RepoFetcherPlugin: Installing items from all configured sources...</info>');

        $fetcher = new RepoFetcher($this->composer, $this->io);
        $sources = $fetcher->getSources();

        if (empty($sources)) {
            if ($this->io->isVerbose()) {
                $this->io->write('<comment>RepoFetcherPlugin: No sources configured.</comment>');
            }
            return;
        }

        try {
            $fetcher->ensureAllReposCloned();
            $fetcher->installAll();
            $this->io->write('<info>RepoFetcherPlugin: All requested items installed successfully.</info>');
        } catch (Exception $e) {
            $this->io->writeError('<error>RepoFetcherPlugin Error: ' . $e->getMessage() . '</error>');
        }
    }
}

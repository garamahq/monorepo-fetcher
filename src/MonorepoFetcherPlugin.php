<?php

namespace Satusdev\MonorepoFetcher;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\PluginInterface;

class MonorepoFetcherPlugin implements PluginInterface, EventSubscriberInterface
{
    /** @var Composer */
    private $composer;

    /** @var IOInterface */
    private $io;

    public function activate(Composer $composer, IOInterface $io)
    {
        $this->composer = $composer;
        $this->io = $io;
    }

    public function deactivate(Composer $composer, IOInterface $io)
    {
        // No-op
    }

    public function uninstall(Composer $composer, IOInterface $io)
    {
        // No-op
    }

    public static function getSubscribedEvents()
    {
        return [
            'post-install-cmd' => 'onPostInstallOrUpdate',
            'post-update-cmd' => 'onPostInstallOrUpdate',
        ];
    }

    public function onPostInstallOrUpdate()
    {
$this->io->write('<info>MonorepoFetcherPlugin: Installing items from all configured monorepo sources...</info>');

$fetcher = new MonorepoFetcher($this->composer, $this->io);

$sources = $fetcher->getSources();
$this->io->write('<comment>Configured sources:</comment> ' . json_encode($sources, JSON_PRETTY_PRINT));

$errors = [];
try {
    $fetcher->ensureAllReposCloned();
} catch (\Exception $e) {
    $this->io->writeError('<error>MonorepoFetcherPlugin: ' . $e->getMessage() . '</error>');
    return;
}

try {
    $fetcher->installAll();
} catch (\Exception $e) {
    $errors[] = $e->getMessage();
}

if (!empty($errors)) {
    $this->io->writeError('<error>MonorepoFetcherPlugin: Some items could not be installed:</error>');
    foreach ($errors as $err) {
        $this->io->writeError('<error>- ' . $err . '</error>');
    }
} else {
    $this->io->write('<info>MonorepoFetcherPlugin: All requested items installed successfully.</info>');
}
    }
}

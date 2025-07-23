<?php

namespace LamahCo\MonorepoInstaller;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\PluginInterface;
use Composer\Plugin\Capable;
use Composer\Plugin\PreCommandRunEvent;

class MonorepoInstallerPlugin implements PluginInterface, EventSubscriberInterface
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
        $this->io->write('<info>MonorepoInstallerPlugin: Installing plugins from monorepo-require...</info>');

        $installer = new MonorepoInstaller($this->composer, $this->io);
        $config = $installer->getConfig();
        $plugins = $installer->getMonorepoRequireList();

        $this->io->write('<comment>Config:</comment> ' . json_encode($config));
        $this->io->write('<comment>monorepo-require:</comment> ' . json_encode($plugins));

        try {
            $installer->ensureMonorepoCloned();
        } catch (\Exception $e) {
            $this->io->writeError('<error>MonorepoInstallerPlugin: ' . $e->getMessage() . '</error>');
            return;
        }

        $errors = [];
        foreach ($plugins as $plugin) {
            try {
                $installer->installPlugin($plugin);
            } catch (\Exception $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $this->io->writeError('<error>MonorepoInstallerPlugin: Some plugins could not be installed:</error>');
            foreach ($errors as $err) {
                $this->io->writeError('<error>- ' . $err . '</error>');
            }
        } else {
            $this->io->write('<info>MonorepoInstallerPlugin: All requested plugins installed successfully.</info>');
        }
    }
}

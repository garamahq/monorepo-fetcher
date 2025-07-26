<?php

namespace Satusdev\MonorepoFetcher;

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

        $themes = [];
        $extra = $this->composer->getPackage()->getExtra();
        if (isset($extra['monorepo-theme-require']) && is_array($extra['monorepo-theme-require'])) {
            $themes = $extra['monorepo-theme-require'];
        }

        $this->io->write('<comment>Config:</comment> ' . json_encode($config));
        $this->io->write('<comment>monorepo-require:</comment> ' . json_encode($plugins));
        $this->io->write('<comment>monorepo-theme-require:</comment> ' . json_encode($themes));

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
        foreach ($themes as $theme) {
            try {
                $installer->installTheme($theme);
            } catch (\Exception $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $this->io->writeError('<error>MonorepoInstallerPlugin: Some plugins or themes could not be installed:</error>');
            foreach ($errors as $err) {
                $this->io->writeError('<error>- ' . $err . '</error>');
            }
        } else {
            $this->io->write('<info>MonorepoInstallerPlugin: All requested plugins and themes installed successfully.</info>');
        }
    }
}

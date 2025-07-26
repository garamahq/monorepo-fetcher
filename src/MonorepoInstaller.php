<?php

namespace Satusdev\MonorepoFetcher;

use Composer\Composer;
use Composer\IO\IOInterface;
use Composer\Json\JsonFile;

class MonorepoInstaller
{
    private $composer;
    private $io;
    private $config;

    public function __construct(Composer $composer, IOInterface $io)
    {
        $this->composer = $composer;
        $this->io = $io;
        $this->config = $this->readConfig();
    }

    private function readConfig()
    {
        $extra = $this->composer->getPackage()->getExtra();
        $default = [
            'cache-dir' => getenv('HOME') . '/.cache/monorepo-installer',
            'use-symlinks' => true,
            'monorepo-url' => 'git@github.com:your-org/wp-monorepo.git',
            'monorepo-path' => 'wp-plugins/plugins',
            'monorepo-theme-path' => 'wp-themes/themes',
        ];
        if (isset($extra['monorepo-installer'])) {
            return array_merge($default, $extra['monorepo-installer']);
        }
        return $default;
    }

    public function getConfig()
    {
        return $this->config;
    }

    public function getMonorepoRequireList()
    {
        $extra = $this->composer->getPackage()->getExtra();
        if (isset($extra['monorepo-require']) && is_array($extra['monorepo-require'])) {
            return $extra['monorepo-require'];
        }
        return [];
    }

    public function getRequiredMonorepoPackages()
    {
        $package = $this->composer->getPackage();
        $requires = $package->getRequires();
        $devRequires = $package->getDevRequires();

        $monorepoPath = $this->config['monorepo-path'];
        $monorepoPackages = [];

        foreach ([$requires, $devRequires] as $deps) {
            foreach ($deps as $name => $link) {
                // Match packages that are likely from the monorepo (customize as needed)
                if (strpos($name, 'wp-plugins/') !== false) {
                    $monorepoPackages[] = $name;
                }
            }
        }
        return array_unique($monorepoPackages);
    }

    public function ensureMonorepoCloned()
    {
        $cacheDir = $this->config['cache-dir'];
        $repoUrl = $this->config['monorepo-url'];

        $this->io->write("<info>[MonorepoInstaller] Checking cache dir: $cacheDir</info>");
        if (!is_dir($cacheDir)) {
            $this->io->write("<info>[MonorepoInstaller] Cache dir does not exist, creating...</info>");
            if (!mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
                throw new \RuntimeException("Failed to create cache dir: $cacheDir");
            }
        }

        if (!is_dir($cacheDir . '/.git')) {
            $this->io->write("<info>[MonorepoInstaller] No .git found, cloning monorepo from $repoUrl to $cacheDir...</info>");
            $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($repoUrl), escapeshellarg($cacheDir));
            $output = [];
            $result = 0;
            exec($cmd, $output, $result);
            $this->io->write("<comment>[MonorepoInstaller] git clone output:</comment> " . implode("\n", $output));
            if ($result !== 0) {
                throw new \RuntimeException("Failed to clone monorepo: $repoUrl\nOutput:\n" . implode("\n", $output));
            }
        } else {
            $this->io->write("<info>[MonorepoInstaller] .git found, updating monorepo in $cacheDir...</info>");
            $cmd = sprintf('cd %s && git fetch --all 2>&1 && git reset --hard origin/HEAD 2>&1', escapeshellarg($cacheDir));
            $output = [];
            $result = 0;
            exec($cmd, $output, $result);
            $this->io->write("<comment>[MonorepoInstaller] git fetch/reset output:</comment> " . implode("\n", $output));
            if ($result !== 0) {
                throw new \RuntimeException("Failed to update monorepo in $cacheDir\nOutput:\n" . implode("\n", $output));
            }
        }

        // Log final directory state
        $this->io->write("<info>[MonorepoInstaller] Final cache dir contents:</info>");
        $lsCmd = sprintf('ls -l %s 2>&1', escapeshellarg($cacheDir));
        $lsOutput = [];
        exec($lsCmd, $lsOutput);
        $this->io->write("<comment>[MonorepoInstaller] $cacheDir:</comment>\n" . implode("\n", $lsOutput));
    }

    private function runShell($cmd)
    {
        $this->io->write("<comment>Running: $cmd</comment>");
        return system($cmd);
    }

    public function installPlugin($pluginName)
    {
        $this->installPackage(
            $pluginName,
            $this->config['monorepo-path'],
            isset($this->config['target-dir']) ? $this->config['target-dir'] : 'web/app/plugins'
        );
    }

    public function installTheme($themeName)
    {
        $this->installPackage(
            $themeName,
            $this->config['monorepo-theme-path'],
            isset($this->config['theme-target-dir']) ? $this->config['theme-target-dir'] : 'web/app/themes'
        );
    }

    private function installPackage($name, $monorepoPath, $targetBase)
    {
        $cacheDir = $this->config['cache-dir'];
        $useSymlinks = $this->config['use-symlinks'];
        $packageDir = $cacheDir . '/' . $monorepoPath . '/' . $name;

        if (!is_dir($packageDir)) {
            throw new \RuntimeException("Package '$name' not found in monorepo at $packageDir");
        }

        $targetDir = $targetBase . '/' . $name;

        // Ensure target parent directory exists
        if (!is_dir(dirname($targetDir))) {
            mkdir(dirname($targetDir), 0777, true);
        }

        // Remove existing target if present
        if (file_exists($targetDir) || is_link($targetDir)) {
            $this->removeRecursive($targetDir);
        }

        if ($useSymlinks && $this->canSymlink()) {
            $this->io->write("<info>Symlinking $packageDir to $targetDir</info>");
            if (!symlink($packageDir, $targetDir)) {
                throw new \RuntimeException("Failed to symlink $packageDir to $targetDir");
            }
        } else {
            $this->io->write("<info>Copying $packageDir to $targetDir</info>");
            $this->copyRecursive($packageDir, $targetDir);
        }
    }

    private function canSymlink()
    {
        // Try to create a temp symlink to test
        $tmpFile = tempnam(sys_get_temp_dir(), 'symlink_test');
        $tmpLink = $tmpFile . '_link';
        $result = @symlink($tmpFile, $tmpLink);
        if ($result) {
            unlink($tmpLink);
            unlink($tmpFile);
            return true;
        }
        @unlink($tmpLink);
        @unlink($tmpFile);
        return false;
    }

    private function copyRecursive($src, $dst)
    {
        $dir = opendir($src);
        @mkdir($dst, 0777, true);
        while (false !== ($file = readdir($dir))) {
            if ($file == '.' || $file == '..') {
                continue;
            }
            $srcPath = $src . '/' . $file;
            $dstPath = $dst . '/' . $file;
            if (is_dir($srcPath)) {
                $this->copyRecursive($srcPath, $dstPath);
            } else {
                copy($srcPath, $dstPath);
            }
        }
        closedir($dir);
    }

    private function removeRecursive($path)
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);
        } elseif (is_dir($path)) {
            $files = array_diff(scandir($path), ['.', '..']);
            foreach ($files as $file) {
                $this->removeRecursive($path . '/' . $file);
            }
            rmdir($path);
        }
    }
}

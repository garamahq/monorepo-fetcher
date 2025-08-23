<?php

namespace Satusdev\MonorepoFetcher;

use Composer\Composer;
use Composer\IO\IOInterface;

class MonorepoInstaller
{
    private $composer;
    private $io;
    private $sources;
    private $useSymlinks;
    private $cacheBaseDir;

    public function __construct(Composer $composer, IOInterface $io)
    {
        $this->composer = $composer;
        $this->io = $io;
        $this->readConfig();
    }

    private function readConfig()
    {
        $extra = $this->composer->getPackage()->getExtra();
        $this->useSymlinks = isset($extra['use-symlinks']) ? $extra['use-symlinks'] : true;
        $this->cacheBaseDir = getenv('HOME') . '/.cache/monorepo-installer';

        if (isset($extra['monorepo-sources']) && is_array($extra['monorepo-sources'])) {
            $this->sources = $extra['monorepo-sources'];
        } else {
            // Backward compatibility: support old config
            $this->sources = [];
            if (isset($extra['monorepo-installer'])) {
                $installer = $extra['monorepo-installer'];
                $this->sources[] = [
                    'type' => 'plugin',
                    'url' => isset($installer['monorepo-url']) ? $installer['monorepo-url'] : '',
                    'path' => isset($installer['monorepo-path']) ? $installer['monorepo-path'] : '',
                    'target' => isset($installer['target-dir']) ? $installer['target-dir'] : 'web/app/plugins',
                    'require' => isset($extra['monorepo-require']) ? $extra['monorepo-require'] : [],
                ];
                $this->sources[] = [
                    'type' => 'theme',
                    'url' => isset($installer['monorepo-url']) ? $installer['monorepo-url'] : '',
                    'path' => isset($installer['monorepo-theme-path']) ? $installer['monorepo-theme-path'] : '',
                    'target' => isset($installer['theme-target-dir']) ? $installer['theme-target-dir'] : 'web/app/themes',
                    'require' => isset($extra['monorepo-theme-require']) ? $extra['monorepo-theme-require'] : [],
                ];
            }
        }
    }

    public function getSources()
    {
        return $this->sources;
    }

    public function ensureAllReposCloned()
    {
        foreach ($this->sources as $source) {
            $cacheDir = $this->getRepoCacheDir($source['url']);
            $repoUrl = $source['url'];

            $this->io->write("<info>[MonorepoInstaller] Checking cache dir: $cacheDir</info>");
            if (!is_dir($cacheDir)) {
                $this->io->write("<info>[MonorepoInstaller] Cache dir does not exist, creating...</info>");
                if (!mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
                    throw new \RuntimeException("Failed to create cache dir: $cacheDir");
                }
            }

            if (!is_dir($cacheDir . '/.git')) {
                $this->io->write("<info>[MonorepoInstaller] No .git found, cloning $repoUrl to $cacheDir...</info>");
                $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($repoUrl), escapeshellarg($cacheDir));
                $output = [];
                $result = 0;
                exec($cmd, $output, $result);
                $this->io->write("<comment>[MonorepoInstaller] git clone output:</comment> " . implode("\n", $output));
                if ($result !== 0) {
                    throw new \RuntimeException("Failed to clone repo: $repoUrl\nOutput:\n" . implode("\n", $output));
                }
            } else {
                $this->io->write("<info>[MonorepoInstaller] .git found, updating repo in $cacheDir...</info>");
                $cmd = sprintf('cd %s && git fetch --all 2>&1 && git reset --hard origin/HEAD 2>&1', escapeshellarg($cacheDir));
                $output = [];
                $result = 0;
                exec($cmd, $output, $result);
                $this->io->write("<comment>[MonorepoInstaller] git fetch/reset output:</comment> " . implode("\n", $output));
                if ($result !== 0) {
                    throw new \RuntimeException("Failed to update repo in $cacheDir\nOutput:\n" . implode("\n", $output));
                }
            }

            // Log final directory state
            $this->io->write("<info>[MonorepoInstaller] Final cache dir contents:</info>");
            $lsCmd = sprintf('ls -l %s 2>&1', escapeshellarg($cacheDir));
            $lsOutput = [];
            exec($lsCmd, $lsOutput);
            $this->io->write("<comment>[MonorepoInstaller] $cacheDir:</comment>\n" . implode("\n", $lsOutput));
        }
    }

    private function getRepoCacheDir($repoUrl)
    {
        // Use a hash of the repo URL to avoid collisions
        return $this->cacheBaseDir . '/' . md5($repoUrl);
    }

    public function installAll()
    {
        foreach ($this->sources as $source) {
            $cacheDir = $this->getRepoCacheDir($source['url']);
            $basePath = rtrim($cacheDir . '/' . $source['path'], '/');
            $targetBase = rtrim($source['target'], '/');
            $items = isset($source['require']) ? $source['require'] : [];

            foreach ($items as $name) {
                $this->installPackage($name, $basePath, $targetBase);
            }
        }
    }

    private function installPackage($name, $repoPath, $targetBase)
    {
        $useSymlinks = $this->useSymlinks;
        $packageDir = $repoPath . '/' . $name;

        if (!is_dir($packageDir)) {
            throw new \RuntimeException("Package '$name' not found in repo at $packageDir");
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

<?php

namespace Satusdev\MonorepoFetcher;

use Composer\Composer;
use Composer\IO\IOInterface;

class MonorepoFetcher
{
private $composer;
private $io;
private $sources;
private $useSymlinks;
private $cacheBaseDir;
private $verbose;

public function __construct(Composer $composer, IOInterface $io)
{
    // Load .env if vlucas/phpdotenv is available
    if (class_exists('Dotenv\Dotenv') && file_exists(__DIR__ . '/../.env')) {
        $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
        $dotenv->load();
    }
    $this->composer = $composer;
    $this->io = $io;
    $this->verbose = getenv('MONOREPO_FETCHER_VERBOSE') === '1' || (isset($_ENV['MONOREPO_FETCHER_VERBOSE']) && $_ENV['MONOREPO_FETCHER_VERBOSE'] === '1');
    $this->readConfig();
}

    private function readConfig()
    {
        $extra = $this->composer->getPackage()->getExtra();
        $this->useSymlinks = isset($extra['use-symlinks']) ? $extra['use-symlinks'] : true;
        $this->cacheBaseDir = getenv('HOME') . '/.cache/monorepo-fetcher';

        if (isset($extra['monorepo-sources']) && is_array($extra['monorepo-sources'])) {
            $this->sources = $extra['monorepo-sources'];
        } else {
            // Backward compatibility: support old config
            $this->sources = [];
if (isset($extra['monorepo-fetcher'])) {
    $fetcher = $extra['monorepo-fetcher'];
    $this->sources[] = [
        'type' => 'plugin',
        'url' => isset($fetcher['monorepo-url']) ? $fetcher['monorepo-url'] : '',
        'path' => isset($fetcher['monorepo-path']) ? $fetcher['monorepo-path'] : '',
        'target' => isset($fetcher['target-dir']) ? $fetcher['target-dir'] : 'web/app/plugins',
        'require' => isset($extra['monorepo-require']) ? $extra['monorepo-require'] : [],
    ];
    $this->sources[] = [
        'type' => 'theme',
        'url' => isset($fetcher['monorepo-url']) ? $fetcher['monorepo-url'] : '',
        'path' => isset($fetcher['monorepo-theme-path']) ? $fetcher['monorepo-theme-path'] : '',
        'target' => isset($fetcher['theme-target-dir']) ? $fetcher['theme-target-dir'] : 'web/app/themes',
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

            if ($this->verbose) {
    $this->io->write("<info>[MonorepoFetcher] Checking cache dir: $cacheDir</info>");
}
            if (!is_dir($cacheDir)) {
                if ($this->verbose) {
    $this->io->write("<info>[MonorepoFetcher] Cache dir does not exist, creating...</info>");
}
                if (!mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
                    throw new \RuntimeException("Failed to create cache dir: $cacheDir. Please check permissions and available disk space.");
                }
            }

            if (!is_dir($cacheDir . '/.git')) {
                if ($this->verbose) {
    $this->io->write("<info>[MonorepoFetcher] No .git found, cloning $repoUrl to $cacheDir...</info>");
}
                if (getenv('MONOREPO_FETCHER_TOKEN') && preg_match('#^https://#', $repoUrl)) {
    // Inject token into HTTPS URL: https://TOKEN@github.com/your-org/wp-monorepo.git
    $token = getenv('MONOREPO_FETCHER_TOKEN');
    $repoUrlWithToken = preg_replace('#^https://#', "https://$token@", $repoUrl);
    $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($repoUrlWithToken), escapeshellarg($cacheDir));
} else {
    $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($repoUrl), escapeshellarg($cacheDir));
}
                $output = [];
                $result = 0;
                exec($cmd, $output, $result);
                if ($this->verbose) {
    $this->io->write("<comment>[MonorepoFetcher] git clone output:</comment> " . implode("\n", $output));
}
                if ($result !== 0) {
                    throw new \RuntimeException("Failed to clone repo: $repoUrl\nOutput:\n" . implode("\n", $output) . "\nPossible causes: invalid repo URL, missing SSH key, or network issues. Try running the command manually or check your SSH configuration.");
                }
            } else {
                if ($this->verbose) {
    $this->io->write("<info>[MonorepoFetcher] .git found, updating repo in $cacheDir...</info>");
}
                $cmd = sprintf('cd %s && git fetch --all 2>&1 && git reset --hard origin/HEAD 2>&1', escapeshellarg($cacheDir));
                $output = [];
                $result = 0;
                exec($cmd, $output, $result);
                if ($this->verbose) {
    $this->io->write("<comment>[MonorepoFetcher] git fetch/reset output:</comment> " . implode("\n", $output));
}
                if ($result !== 0) {
                    throw new \RuntimeException("Failed to update repo in $cacheDir\nOutput:\n" . implode("\n", $output) . "\nPossible causes: remote branch issues, network problems, or local repo corruption. Try deleting the cache directory and re-running Composer.");
                }
            }

            // Log final directory state
            if ($this->verbose) {
    $this->io->write("<info>[MonorepoFetcher] Final cache dir contents:</info>");
}
            $lsCmd = sprintf('ls -l %s 2>&1', escapeshellarg($cacheDir));
            $lsOutput = [];
            exec($lsCmd, $lsOutput);
            if ($this->verbose) {
    $this->io->write("<comment>[MonorepoFetcher] $cacheDir:</comment>\n" . implode("\n", $lsOutput));
}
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
            throw new \RuntimeException("Package '$name' not found in repo at $packageDir. Please check that the package exists in the monorepo and the path is correct.");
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
            if ($this->verbose) {
    $this->io->write("<info>Symlinking $packageDir to $targetDir</info>");
}
            if (!symlink($packageDir, $targetDir)) {
                throw new \RuntimeException("Failed to symlink $packageDir to $targetDir. Check filesystem permissions and symlink support on your OS.");
throw new \RuntimeException("Failed to symlink $packageDir to $targetDir. Check filesystem permissions and symlink support on your OS.");
            }
        } else {
            if ($this->verbose) {
    $this->io->write("<info>Copying $packageDir to $targetDir</info>");
}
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

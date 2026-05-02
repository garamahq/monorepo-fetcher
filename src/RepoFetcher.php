<?php

namespace Satusdev\RepoFetcher;

use Composer\Composer;
use Composer\IO\IOInterface;
use RuntimeException;

/**
 * Main logic for Repo Fetcher.
 * Handles cloning, updating, and symlinking/copying packages from remote repositories.
 */
class RepoFetcher
{
    /** @var Composer */
    private $composer;

    /** @var IOInterface */
    private $io;

    /** @var array */
    private $sources = [];

    /** @var bool */
    private $useSymlinks;

    /** @var string */
    private $cacheBaseDir;

    /** @var bool */
    private $verbose;

    /**
     * @param Composer $composer
     * @param IOInterface $io
     */
    public function __construct(Composer $composer, IOInterface $io)
    {
        // Load .env if vlucas/phpdotenv is available
        if (class_exists('Dotenv\Dotenv') && file_exists(getcwd() . '/.env')) {
            $dotenv = \Dotenv\Dotenv::createImmutable(getcwd());
            $dotenv->safeLoad();
        }

        $this->composer = $composer;
        $this->io = $io;
        $this->verbose = (getenv('REPO_FETCHER_VERBOSE') === '1' || (isset($_ENV['REPO_FETCHER_VERBOSE']) && $_ENV['REPO_FETCHER_VERBOSE'] === '1'));
        $this->readConfig();
    }

    /**
     * Reads configuration from composer.json extra field.
     */
    private function readConfig(): void
    {
        $extra = $this->composer->getPackage()->getExtra();
        $this->useSymlinks = $extra['use-symlinks'] ?? true;
        
        // Allow custom cache dir via env or config
        $this->cacheBaseDir = getenv('REPO_FETCHER_CACHE_DIR') ?: ($extra['repo-fetcher-cache-dir'] ?? getenv('HOME') . '/.cache/repo-fetcher');

        if (isset($extra['repo-fetcher-sources']) && is_array($extra['repo-fetcher-sources'])) {
            $this->sources = $extra['repo-fetcher-sources'];
        } elseif (isset($extra['monorepo-sources']) && is_array($extra['monorepo-sources'])) {
            $this->sources = $extra['monorepo-sources'];
        } else {
            // Backward compatibility: support old nested config
            if (isset($extra['repo-fetcher']) || isset($extra['monorepo-fetcher'])) {
                $fetcher = $extra['repo-fetcher'] ?? $extra['monorepo-fetcher'];
                
                $this->sources[] = [
                    'type' => 'plugin',
                    'url' => $fetcher['monorepo-url'] ?? '',
                    'path' => $fetcher['monorepo-path'] ?? '',
                    'target' => $fetcher['target-dir'] ?? 'web/app/plugins',
                    'require' => $extra['monorepo-require'] ?? [],
                ];
                $this->sources[] = [
                    'type' => 'theme',
                    'url' => $fetcher['monorepo-url'] ?? '',
                    'path' => $fetcher['monorepo-theme-path'] ?? '',
                    'target' => $fetcher['theme-target-dir'] ?? 'web/app/themes',
                    'require' => $extra['monorepo-theme-require'] ?? [],
                ];
            }
        }
    }

    /**
     * @return array
     */
    public function getSources(): array
    {
        return $this->sources;
    }

    /**
     * Clones or updates all configured repositories.
     * @throws RuntimeException
     */
    public function ensureAllReposCloned(): void
    {
        foreach ($this->sources as $source) {
            $repoUrl = $source['url'] ?? '';
            if (empty($repoUrl)) {
                continue;
            }

            $cacheDir = $this->getRepoCacheDir($repoUrl);
            $version = $source['version'] ?? $source['branch'] ?? 'HEAD';

            if ($this->verbose) {
                $this->io->write("<info>[RepoFetcher] Checking cache for $repoUrl (target: $version)</info>");
            }

            if (!is_dir($cacheDir)) {
                if (!mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
                    throw new RuntimeException("Failed to create cache dir: $cacheDir.");
                }
            }

            if (!is_dir($cacheDir . '/.git')) {
                $this->cloneRepo($repoUrl, $cacheDir);
            }

            $this->updateRepo($cacheDir, $version);
        }
    }

    /**
     * @param string $repoUrl
     * @param string $cacheDir
     * @throws RuntimeException
     */
    private function cloneRepo(string $repoUrl, string $cacheDir): void
    {
        if ($this->verbose) {
            $this->io->write("<info>[RepoFetcher] Cloning $repoUrl to $cacheDir...</info>");
        }

        $repoUrlWithToken = $repoUrl;
        $token = getenv('REPO_FETCHER_TOKEN');
        if ($token && preg_match('#^https://#', $repoUrl)) {
            $repoUrlWithToken = preg_replace('#^https://#', "https://$token@", $repoUrl);
        }

        $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($repoUrlWithToken), escapeshellarg($cacheDir));
        $output = [];
        $result = 0;
        exec($cmd, $output, $result);

        if ($result !== 0) {
            throw new RuntimeException("Failed to clone repo: $repoUrl\n" . implode("\n", $output));
        }
    }

    /**
     * @param string $cacheDir
     * @param string $version
     * @throws RuntimeException
     */
    private function updateRepo(string $cacheDir, string $version): void
    {
        if ($this->verbose) {
            $this->io->write("<info>[RepoFetcher] Updating repo in $cacheDir to $version...</info>");
        }

        // Fetch all first
        $cmd = sprintf('cd %s && git fetch --all --tags 2>&1', escapeshellarg($cacheDir));
        exec($cmd, $output, $result);

        // Determine checkout target
        $target = $version === 'HEAD' ? 'origin/HEAD' : $version;
        
        // Hard reset to target
        $cmd = sprintf('cd %s && git reset --hard %s 2>&1', escapeshellarg($cacheDir), escapeshellarg($target));
        $output = [];
        $result = 0;
        exec($cmd, $output, $result);

        if ($result !== 0) {
            // If failed, try checking out as a branch if it exists
            $cmd = sprintf('cd %s && git checkout %s 2>&1 && git reset --hard origin/%s 2>&1', escapeshellarg($cacheDir), escapeshellarg($target), escapeshellarg($target));
            exec($cmd, $output, $result);
            
            if ($result !== 0) {
                throw new RuntimeException("Failed to update repo to $version in $cacheDir\n" . implode("\n", $output));
            }
        }
    }

    /**
     * @param string $repoUrl
     * @return string
     */
    private function getRepoCacheDir(string $repoUrl): string
    {
        return $this->cacheBaseDir . '/' . md5($repoUrl);
    }

    /**
     * Installs all required packages from sources.
     */
    public function installAll(): void
    {
        foreach ($this->sources as $source) {
            $cacheDir = $this->getRepoCacheDir($source['url'] ?? '');
            $basePath = rtrim($cacheDir . '/' . ($source['path'] ?? ''), '/');
            $targetBase = rtrim($source['target'] ?? '', '/');
            $items = $source['require'] ?? [];

            foreach ($items as $item) {
                if (is_string($item)) {
                    $src = $basePath . '/' . $item;
                    $dest = $targetBase . '/' . $item;
                    $name = $item;
                } elseif (is_array($item)) {
                    $srcPath = $item['src'] ?? $item['name'] ?? '';
                    $destPath = $item['dest'] ?? $item['target'] ?? $item['as'] ?? $srcPath;
                    
                    $src = ($srcPath === '.' || $srcPath === '') ? $basePath : $basePath . '/' . $srcPath;
                    $dest = $targetBase . '/' . $destPath;
                    $name = $destPath;
                } else {
                    continue;
                }
                
                $this->installPackage($src, $dest, $targetBase, $name);
            }
        }
    }

    /**
     * @param string $packageDir
     * @param string $targetDir
     * @param string $targetBase
     * @param string $name
     * @throws RuntimeException
     */
    private function installPackage(string $packageDir, string $targetDir, string $targetBase, string $name): void
    {
        $packageDir = rtrim($packageDir, '/');
        $targetDir = rtrim($targetDir, '/');
        $targetBase = rtrim($targetBase, '/');

        if (!is_dir($packageDir)) {
            throw new RuntimeException("Source directory '$packageDir' not found. Check config for '$name'.");
        }

        // Safety check
        $bName = basename($targetDir);
        if ($targetDir === $targetBase || $bName === '.' || $bName === '..' || rtrim($targetDir, '/.') === rtrim($targetBase, '/.')) {
            throw new RuntimeException("Dangerous target path detected: '$targetDir'. Matches or exceeds base '$targetBase'.");
        }

        if (!is_dir(dirname($targetDir))) {
            mkdir(dirname($targetDir), 0777, true);
        }

        if (file_exists($targetDir) || is_link($targetDir)) {
            $this->removeRecursive($targetDir);
        }

        if ($this->useSymlinks && $this->canSymlink()) {
            if ($this->verbose) {
                $this->io->write("<info>[RepoFetcher] Symlinking $packageDir -> $targetDir</info>");
            }
            if (!symlink($packageDir, $targetDir)) {
                throw new RuntimeException("Failed to symlink $packageDir to $targetDir.");
            }
        } else {
            if ($this->verbose) {
                $this->io->write("<info>[RepoFetcher] Copying $packageDir -> $targetDir</info>");
            }
            $this->copyRecursive($packageDir, $targetDir);
        }
    }

    /**
     * Forcefully refreshes the cache by deleting and re-cloning repositories.
     */
    public function refreshCache(): void
    {
        foreach ($this->sources as $source) {
            $repoUrl = $source['url'] ?? '';
            if (empty($repoUrl)) {
                continue;
            }

            $cacheDir = $this->getRepoCacheDir($repoUrl);
            if (is_dir($cacheDir)) {
                $this->io->write("<info>[RepoFetcher] Refreshing cache for $repoUrl...</info>");
                $this->removeRecursive($cacheDir);
            }
        }
        $this->ensureAllReposCloned();
    }

    /**
     * Removes cached repositories that are no longer in the configuration.
     */
    public function pruneCache(): void
    {
        if (!is_dir($this->cacheBaseDir)) {
            return;
        }

        $validHashes = [];
        foreach ($this->sources as $source) {
            $repoUrl = $source['url'] ?? '';
            if ($repoUrl) {
                $validHashes[] = md5($repoUrl);
            }
        }

        $cachedDirs = array_diff(scandir($this->cacheBaseDir), ['.', '..']);
        foreach ($cachedDirs as $dir) {
            $path = $this->cacheBaseDir . '/' . $dir;
            if (is_dir($path) && !in_array($dir, $validHashes)) {
                $this->io->write("<info>[RepoFetcher] Pruning unused cache: $dir</info>");
                $this->removeRecursive($path);
            }
        }
    }
            if ($this->verbose) {
                $this->io->write("<info>[RepoFetcher] Symlinking $packageDir -> $targetDir</info>");
            }
            if (!symlink($packageDir, $targetDir)) {
                throw new RuntimeException("Failed to symlink $packageDir to $targetDir.");
            }
        } else {
            if ($this->verbose) {
                $this->io->write("<info>[RepoFetcher] Copying $packageDir -> $targetDir</info>");
            }
            $this->copyRecursive($packageDir, $targetDir);
        }
    }

    /**
     * @return bool
     */
    private function canSymlink(): bool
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

    /**
     * @param string $src
     * @param string $dst
     */
    private function copyRecursive(string $src, string $dst): void
    {
        $dir = opendir($src);
        @mkdir($dst, 0777, true);
        while (false !== ($file = readdir($dir))) {
            if ($file === '.' || $file === '..') {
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

    /**
     * @param string $path
     */
    private function removeRecursive(string $path): void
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

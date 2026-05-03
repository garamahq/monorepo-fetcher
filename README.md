<div align="center">
  <h1>Composer Repo Fetcher 🚀</h1>
  <p>A Composer plugin to selectively install packages from remote repositories or monorepos, designed for Bedrock-based WordPress projects.</p>
  <img src="https://img.icons8.com/color/96/wordpress.png" alt="WordPress Logo"/>
</div>

<div align="center">

[![License](https://img.shields.io/github/license/satusdev/repo-fetcher.svg)](https://opensource.org/licenses/MIT)
[![Conventional Commits](https://img.shields.io/badge/Conventional%20Commits-1.0.0-%23FE5196?logo=conventionalcommits&logoColor=white)](https://conventionalcommits.org)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D7.4-8892bf.svg)](https://php.net)

</div>

## Overview ⏩️

**Composer Repo Fetcher** helps you install specific subdirectories or full repositories into your project. It's especially useful for WordPress projects (Bedrock/Sage) where you want to pull private plugins or themes without the overhead of creating a full Composer package for every small item.

## Table of Contents 📄

- [Features ✨](#features-)
- [Installation 🛠️](#installation-️)
- [Configuration ⚙️](#configuration-️)
- [Environment Variables 🔐](#environment-variables-)
- [SSH Deploy Key Setup 🔑](#ssh-deploy-key-setup-)
- [Advanced Usage 🗺️](#advanced-usage-)
- [CLI Commands 🖥️](#cli-commands-)
- [Troubleshooting 🐞](#troubleshooting-)
- [License 📜](#license-)

## Features ✨

- **Selective install:** Only pull the subdirectories you need.
- **Single-repo support:** Map a repository's root to a named local directory.
- **Version Support:** Pin to specific branches, tags, or commit hashes.
- **Caching:** Clones remote repositories locally for lightning-fast repeated installs.
- **Symlinking or copying:** Defaults to symlinks for easy development, falls back to copying.
- **Safety first:** Robust path validation prevents accidental deletion of project files.
- **CI/CD Ready:** Skip execution via environment variables.

## Installation 🛠️

1. **Add repository to your `composer.json`:**
   ```json
   "repositories": [
     {
       "type": "vcs",
       "url": "https://github.com/satusdev/repo-fetcher"
     }
   ]
   ```
2. **Require the plugin:**
   ```bash
   composer require satusdev/repo-fetcher:dev-main
   ```

## Configuration ⚙️

Add to your `extra` field in `composer.json`:

### 1. Monorepo (Multiple packages in one repo)
```json
"extra": {
  "repo-fetcher-sources": [
    {
      "url": "git@github.com:your-org/wp-monorepo.git",
      "version": "main",
      "path": "plugins",
      "target": "web/app/plugins",
      "require": ["my-plugin", "another-plugin"]
    }
  ]
}
```

### 2. Single Repository (Root mapping)
```json
"extra": {
  "repo-fetcher-sources": [
    {
      "url": "git@github.com:user/my-special-plugin.git",
      "version": "v1.2.3",
      "target": "web/app/plugins",
      "require": [
        { "src": ".", "dest": "my-plugin-name" }
      ]
    }
  ]
}
```

## Environment Variables 🔐

| Variable | Description | Default |
| :--- | :--- | :--- |
| `REPO_FETCHER_SKIP` | Set to `1` to skip the plugin execution (useful for CI/CD). | `0` |
| `REPO_FETCHER_VERBOSE` | Set to `1` to see detailed logs of cloning and mapping. | `0` |
| `REPO_FETCHER_TOKEN` | Personal Access Token for private HTTPS repositories. | `null` |
| `REPO_FETCHER_CACHE_DIR` | Custom location for the repository cache. | `~/.cache/repo-fetcher` |

## Advanced Usage 🗺️

### Mapping Subdirectories to Custom Names
```json
"require": [
    { "src": "src/my-plugin-subdir", "dest": "my-plugin" }
]
```

### Using different branches per source
```json
"repo-fetcher-sources": [
    {
        "url": "...",
        "version": "develop",
        "require": ["my-plugin"]
    }
]
```

## SSH Deploy Key Setup 🔑

If using private repositories via SSH:

1. Save your private key (e.g., `~/.ssh/id_rsa_wp_repo`).
2. Set permissions: `chmod 600 ~/.ssh/id_rsa_wp_repo`.
3. Add to `~/.ssh/config`:
   ```
   Host github.com
     IdentityFile ~/.ssh/id_rsa_wp_repo
     IdentitiesOnly yes
   ```
4. Test access: `ssh -T git@github.com`.

## CLI Commands 🖥️

Repo Fetcher adds the following commands to Composer:

- `composer repo-fetcher:refresh` — Forcefully clears the cache and re-fetches all configured repositories. Useful if a repository state becomes corrupted.
- `composer repo-fetcher:prune` — Removes repositories from the local cache that are no longer present in your `composer.json` configuration.

## Troubleshooting 🐞

- **Dangerous target path:** Ensure `dest` is a specific subdirectory name, not `.` or a parent folder.
- **Cache issues:** If you need a fresh start, delete the cache: `rm -rf ~/.cache/repo-fetcher`.
- **Permission errors:** Ensure the target directories are writable by the user running Composer.

## License 📜

MIT License - see [LICENSE](LICENSE) for details.

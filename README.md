# Monorepo Installer Composer Plugin

A Composer plugin to selectively install only the needed packages from a remote
monorepo, designed for Bedrock-based WordPress projects using plugins from a
shared repository (e.g. `wp-plugins/plugins`).

## Features

- Install only the plugins/packages you require from a monorepo.
- Supports symlinking (or copying) plugin folders into your project.
- Caches the monorepo locally for fast repeated installs.
- Integrates with Composer's autoloading and dependency resolution.
- CLI commands for cache refresh and prune (planned).

## Installation

### 1. Add this repository as a Composer VCS repository

In your project's `composer.json`:

```json
"repositories": [
  {
    "type": "vcs",
    "url": "https://github.com/lamah-co/composer-monorepo-installer"
  }
]
```

### 2. Require the plugin

```bash
composer require lamah-co/monorepo-installer
```

### 3. Configure GitHub token

This repository is private, create a GitHub personal access token with access to
this repo and add it to your Composer auth config (e.g. `auth.json`):

```json
{
	"github-oauth": {
		"github.com": "YOUR_TOKEN_HERE"
	}
}
```

> **Note:** You do not need to publish this plugin to Packagist. Composer will
> fetch it directly from GitHub.

## Configuration

Add a `monorepo-installer` section and a `monorepo-require` array to your root
`composer.json`:

```json
"extra": {
  "monorepo-installer": {
    "cache-dir": "/home/nadbad/.cache/monorepo-installer",
    "use-symlinks": false,
    "monorepo-url": "git@github.com:lamah-co/wp-plugins.git",
    "monorepo-path": "plugins",
    "target-dir": "web/app/plugins"
  },
  "monorepo-require": [
    "bulk-image-importer",
    "media-sync",
    "code-snippets"
  ]
}
```

> **Security Note:**  
> For production or team use, do NOT use a personal access token in your
> config.  
> Instead, use the dedicated wp-plugins SSH deploy key stored in Bitwarden
> (wd@lamah.com).  
> This is more secure and scalable for multiple servers.

- `cache-dir`: Where to clone/cache the monorepo.  
  **Always use the absolute path (e.g.
  `/home/youruser/.cache/monorepo-installer`) instead of `~` to avoid path
  expansion issues.**
- `use-symlinks`: Use symlinks if possible, otherwise copy.  
  **Set to `false` unless you are sure symlinks work on your platform. Copying
  is safer and avoids permission or path issues.**
- `monorepo-url`: Git URL of your monorepo.
- `monorepo-path`: Path inside the monorepo where plugins are found.  
  **If your monorepo root contains a `plugins/` folder, set this to
  `"plugins"`.**
- `target-dir`: Where to copy/symlink plugins in your project (default:
  `web/app/plugins`).
- `monorepo-require`: List of plugin folder names to fetch from the monorepo.

## SSH Deploy Key Setup

The recommended way to access the private monorepo on all servers is to use the
dedicated SSH deploy key stored in Bitwarden (wd@lamah.com).

**Step-by-step:**

1. Retrieve the private key from Bitwarden and save it to your server as
   `~/.ssh/id_rsa_wp_plugins`.
2. Set permissions:
   ```bash
   chmod 600 ~/.ssh/id_rsa_wp_plugins
   ```
3. Add to your `~/.ssh/config`:
   ```
   Host github.com
     IdentityFile ~/.ssh/id_rsa_wp_plugins
     IdentitiesOnly yes
   ```
4. Test access:

   ```bash
   ssh -T git@github.com
   ```

   You should see a success message if the key is set up correctly.

5. Use the SSH URL in your composer.json config:
   ```
   "monorepo-url": "git@github.com:lamah-co/wp-plugins.git"
   ```

> **Note:** Never commit private keys to your repository. Only store them
> securely (e.g. Bitwarden).

1. **List plugins to fetch from the monorepo** in the `monorepo-require` array
   in your `composer.json`:

   ```json
   "extra": {
     "monorepo-require": [
       "bulk-image-importer",
       "media-sync",
       "code-snippets"
     ]
   }
   ```

2. **Run Composer install/update**:

   ```bash
   composer install
   # or
   composer update
   ```

   The plugin will:

   - Clone or update the monorepo in your cache directory.
   - Symlink/copy only the listed plugin folders into your configured target
     directory (e.g. `web/app/plugins/`).
   - No Composer dependency management or autoloading is performed for these
     plugins.

## CLI Commands

(Planned for future releases)

- `composer monorepo:refresh` — Force update the monorepo cache.
- `composer monorepo:prune` — Remove unused packages from the cache.

## Troubleshooting

- **Missing plugin error:** If a required plugin is not found, you’ll get a
  clear error listing the missing package and the search path.
- **Symlink issues:** If symlinks are not supported on your platform, the plugin
  will fall back to copying.
- **Cache issues:** Delete the cache directory (`~/.cache/monorepo-installer`)
  to force a fresh clone.

## Development

- Conventional commits enforced via commitlint and husky.
- Automated releases via release-please.

## FAQ

**Q: Can I use this with any Composer project?**  
A: Yes, but it’s optimized for Bedrock and similar WordPress setups.

**Q: How do I add a new plugin to the monorepo?**  
A: Add it as a subfolder under `wp-plugins/plugins/` with its own
`composer.json`.

---

## Future Improvements / TODO

- Support for environment variables instead of hardcoding tokens.
- Secure token management and credential helpers.
- Option to use SSH authentication.
- Improved error handling and logging.
- CLI commands for refresh/prune.
- Optional: support for plugin versioning and rollback.

For more details, see the source code and configuration in this repository.

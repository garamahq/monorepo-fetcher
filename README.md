<div align="center">
  <h1>Composer Monorepo Fetcher 🚀</h1>
  <p>A Composer plugin to selectively install only the plugins and themes you need from a remote monorepo, designed for Bedrock-based WordPress projects.</p>
  <img src="https://img.icons8.com/color/96/wordpress.png" alt="WordPress Logo"/>
</div>

<div align="center">

[![Build Status](https://img.shields.io/github/actions/workflow/status/satusdev/monorepo-fetcher/ci.yml?branch=main)](https://github.com/satusdev/monorepo-fetcher/actions)
[![License](https://img.shields.io/github/license/satusdev/monorepo-fetcher.svg)](https://opensource.org/licenses/MIT)
[![Conventional Commits](https://img.shields.io/badge/Conventional%20Commits-1.0.0-%23FE5196?logo=conventionalcommits&logoColor=white)](https://conventionalcommits.org)
[![Release Please](https://img.shields.io/badge/release-please-blue.svg)](https://github.com/googleapis/release-please)

</div>

## Overview ⏩️

Composer Monorepo Fetcher helps you install only the plugins and themes you need
from a shared monorepo, with caching, symlinking/copying, and easy configuration
for Bedrock-based WordPress projects.

## Table of Contents 📄

- [Overview ⏩️](#overview-️)
- [Features ✨](#features-)
- [Installation 🛠️](#installation-️)
- [Configuration ⚙️](#configuration-️)
- [SSH Deploy Key Setup 🔑](#ssh-deploy-key-setup-)
- [Usage 🚦](#usage-)
- [CLI Commands 🖥️](#cli-commands-)
- [Troubleshooting 🐞](#troubleshooting-)
- [Development 🧑‍💻](#development-)
- [Contributing 🤝](#contributing-)
- [Contributors ✨](#contributors-)
- [Future Enhancements 🔮](#future-enhancements-)
- [Getting Help 🆘](#getting-help-)
- [License 📜](#license-)

## Features ✨

- **Selective install:** Only the plugins/themes you require.
- **Symlinking or copying:** Choose your preferred method.
- **Local cache:** Fast repeated installs.
- **Composer integration:** Autoloading and dependency resolution.
- **Planned CLI commands:** Refresh and prune cache.

## Installation 🛠️

1. **Add repository to `composer.json`:**
   ```json
   "repositories": [
     {
       "type": "vcs",
       "url": "https://github.com/satusdev/monorepo-fetcher"
     }
   ]
   ```
2. **Require the plugin:**
   ```bash
   composer require satusdev/monorepo-fetcher:dev-main
   ```
3. **Configure GitHub token (for private repo):**
   ```json
   {
   	"github-oauth": {
   		"github.com": "YOUR_TOKEN_HERE"
   	}
   }
   ```
   > **Note:** Composer fetches directly from GitHub, no need for Packagist.

## Configuration ⚙️

Add to your root `composer.json`:

```json
"extra": {
  "monorepo-sources": [
    {
      "type": "plugin",
      "url": "git@github.com:your-org/wp-monorepo.git",
      "path": "wp-plugins/plugins",
      "target": "web/app/plugins",
      "require": [
        "bulk-image-importer",
        "media-sync",
        "code-snippets"
      ]
    },
    {
      "type": "theme",
      "url": "git@github.com:other-org/wp-themes.git",
      "path": "themes",
      "target": "web/app/themes",
      "require": [
        "custom-theme",
        "another-theme"
      ]
    },
    {
      "type": "script",
      "url": "git@github.com:other-org/wp-scripts.git",
      "path": "scripts",
      "target": "web/app/scripts",
      "require": [
        "custom-script"
      ]
    }
  ]
}
```

## SSH Deploy Key Setup 🔑

1. Retrieve the private key from Bitwarden and save as
   `~/.ssh/id_rsa_wp_plugins`.
2. Set permissions:
   ```bash
   chmod 600 ~/.ssh/id_rsa_wp_plugins
   ```
3. Add to `~/.ssh/config`:
   ```
   Host github.com
     IdentityFile ~/.ssh/id_rsa_wp_plugins
     IdentitiesOnly yes
   ```
4. Test access:
   ```bash
   ssh -T git@github.com
   ```
5. Use SSH URL in config:
   ```
   "monorepo-url": "git@github.com:lamah-co/wp-plugins.git"
   ```

## Secure Token Management (.env Support) 🔒

If you use HTTPS URLs for private repositories, you can securely manage tokens
using a `.env` file and [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv):

1. **Install Dotenv:**

   ```bash
   composer require vlucas/phpdotenv
   ```

2. **Create a `.env` file in your project root:**

   ```
   MONOREPO_FETCHER_TOKEN=your_token_here
   ```

3. **Configure your repo URL in composer.json:**

   ```
   "url": "https://github.com/your-org/wp-monorepo.git"
   ```

4. **Run Composer:**
   ```bash
   composer install
   ```

The token will be injected automatically for HTTPS URLs. For CI/CD, set
`MONOREPO_FETCHER_TOKEN` in your pipeline secrets.

**Troubleshooting:**

- If cloning fails for HTTPS URLs, ensure your token is valid and Dotenv is
  installed.
- For SSH URLs, token management is not required; use SSH keys as described
  above.

## Usage 🚦

1. List plugins/themes in `monorepo-require` and `monorepo-theme-require`.
2. Run Composer:
   ```bash
   composer install
   # or
   composer update
   ```
   - Monorepo is cloned/updated in cache.
   - Only listed plugins/themes are symlinked/copied to target directories.

## CLI Commands 🖥️

_(Planned for future releases)_

- `composer monorepo:refresh` — Force update the monorepo cache.
- `composer monorepo:prune` — Remove unused packages from the cache.

## Troubleshooting 🐞

- **Missing plugin error:** Clear error with missing package and search path.
- **Symlink issues:** Falls back to copying if unsupported.
- **Cache issues:** Delete cache dir to force fresh clone.

## Development 🧑‍💻

- Conventional commits enforced via commitlint and husky.
- Automated releases via release-please.

## Contributing 🤝

Contributions welcome! Please fork, create a branch, commit with conventional
messages, and open a pull request.

## Contributors ✨

<a href="https://github.com/satusdev/graphs/contributors">
  <img src="https://contrib.rocks/image?repo=satusdev/monorepo-fetcher" />
</a>

Made with [contrib.rocks](https://contrib.rocks).

## Future Enhancements 🔮

- [ ] Support for environment variables.
- [ ] Secure token management.
- [ ] Option to use SSH authentication.
- [ ] Improved error handling and logging.
- [ ] CLI commands for refresh/prune.
- [ ] Plugin versioning and rollback.

## Getting Help 🆘

Open an [issue](https://github.com/satusdev/monorepo-fetcher/issues) if you need
help.

## License 📜

MIT License - see [LICENSE](LICENSE) for details.

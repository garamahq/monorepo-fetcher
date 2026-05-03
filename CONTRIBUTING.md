# Contributing to Repo Fetcher

Thank you for your interest in improving Repo Fetcher! We welcome all contributions, from bug reports to new features.

## How to Contribute

1. **Fork the repository** on GitHub.
2. **Clone your fork** locally:
   ```bash
   git clone git@github.com:your-username/repo-fetcher.git
   ```
3. **Create a new branch** for your feature or bugfix:
   ```bash
   git checkout -b feature/my-new-feature
   ```
4. **Implement your changes**:
    - Follow PSR-12 coding standards.
    - Keep indentation at 4 spaces.
    - Add type hints and docblocks where appropriate.
5. **Commit your changes** using [Conventional Commits](https://www.conventionalcommits.org/):
   ```bash
   git commit -m "feat: add support for parallel cloning"
   ```
6. **Push your branch** to your fork:
   ```bash
   git push origin feature/my-new-feature
   ```
7. **Open a Pull Request** against the `main` branch.

## Coding Standards

- **Style**: PSR-12.
- **Indentation**: 4 spaces.
- **Naming**: CamelCase for classes, camelCase for methods and variables.
- **PHP Version**: 7.4 or higher.

## Testing

Before submitting a PR, please verify your changes manually or by creating a test script in the `scratch/` directory (ignored by git).

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

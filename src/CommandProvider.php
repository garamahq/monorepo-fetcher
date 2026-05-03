<?php

namespace Satusdev\RepoFetcher;

use Composer\Plugin\Capability\CommandProvider as CommandProviderCapability;

class CommandProvider implements CommandProviderCapability
{
    public function getCommands()
    {
        return [
            new Command\RefreshCommand(),
            new Command\PruneCommand(),
        ];
    }
}

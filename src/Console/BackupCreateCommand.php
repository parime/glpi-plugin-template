<?php

/**
 * -------------------------------------------------------------------------
 * Mon plugin for GLPI
 * Copyright (C) 2026 Vincent GUILLOTTE
 * https://github.com/parime/glpi-plugin-template
 * -------------------------------------------------------------------------
 * LICENSE
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version. See LICENSE for the full text.
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Monplugin\Console;

use GlpiPlugin\Monplugin\Install\Backup;
use GlpiPlugin\Monplugin\Install\BackupException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Sauvegarde à la demande : php bin/console plugins:monplugin:backup:create */
final class BackupCreateCommand extends AbstractBackupCommand
{
    protected function configure(): void
    {
        parent::configure();
        $this->setName('plugins:monplugin:backup:create');
        $this->setDescription(__('Back up the plugin data', 'monplugin'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $name = $this->backup()->create(Backup::REASON_MANUAL);
        } catch (BackupException $e) {
            $this->error(__('Backup failed: %s', 'monplugin'), $e);

            return Command::FAILURE;
        }
        $output->writeln('<info>' . sprintf(
            __('Backup written: %s', 'monplugin'),
            self::escape($this->backup()->directory . '/' . $name),
        ) . '</info>');

        return Command::SUCCESS;
    }
}

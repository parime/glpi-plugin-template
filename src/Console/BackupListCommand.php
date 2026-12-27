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

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Liste des sauvegardes : php bin/console plugins:monplugin:backup:list */
final class BackupListCommand extends AbstractBackupCommand
{
    protected function configure(): void
    {
        parent::configure();
        $this->setName('plugins:monplugin:backup:list');
        $this->setDescription(__('List the plugin data backups', 'monplugin'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $backups = $this->backup()->list();
        $output->writeln(sprintf(__('Backup directory: %s', 'monplugin'), self::escape($this->backup()->directory)));
        if ($backups === []) {
            $output->writeln(__('No backup yet.', 'monplugin'));

            return Command::SUCCESS;
        }
        $table = new Table($output);
        // Version des données contenues, et version cible pour une copie d'avant migration.
        $table->setHeaders([
            __('File'),
            __('Data version', 'monplugin'),
            __('Before update to', 'monplugin'),
            __('Date'),
            __('Size'),
        ]);
        foreach ($backups as $backup) {
            $table->addRow([
                self::escape($backup['name']),
                self::escape($backup['version'] !== '' ? $backup['version'] : __('Unknown')),
                self::escape($backup['target']),
                self::escape($backup['created']),
                (string) $backup['size'],
            ]);
        }
        $table->render();

        return Command::SUCCESS;
    }
}

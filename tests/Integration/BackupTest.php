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

namespace GlpiPlugin\Monplugin\Tests\Integration;

use Config;
use Glpi\Plugin\Hooks;
use GLPIKey;
use GlpiPlugin\Monplugin\Console\BackupCreateCommand;
use GlpiPlugin\Monplugin\Console\BackupListCommand;
use GlpiPlugin\Monplugin\Console\BackupRestoreCommand;
use GlpiPlugin\Monplugin\Console\BackupRollbackCommand;
use GlpiPlugin\Monplugin\Install\Backup;
use GlpiPlugin\Monplugin\Install\BackupException;
use GlpiPlugin\Monplugin\Install\BackupFile;
use GlpiPlugin\Monplugin\Install\BackupRestore;
use GlpiPlugin\Monplugin\Menu;
use PHPUnit\Framework\TestCase;
use Plugin;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Common "Backup" component (#37) in a real GLPI: export of a plugin table, of the plugin settings
 * and rights, secrets never in clear, copy before migration never overwritten, restore with its
 * simulation, refusals, console commands.
 *
 * No transaction (CREATE and DROP TABLE commit it): the test table, the settings and the files
 * written are removed after each test. Assertions on data and exit codes, never on labels.
 */
final class BackupTest extends TestCase
{
    private const TABLE   = 'glpi_plugin_monplugin_backuptests';
    private const CONTEXT = 'plugin:monplugin';
    private const KEY     = 'integration-test-signing-key';

    private string $dir;

    /** @var array<string, string> */
    private array $config = [];

    /** @var array<string, mixed> */
    private array $hooks = [];

    protected function setUp(): void
    {
        parent::setUp();
        global $DB, $PLUGIN_HOOKS;

        $this->dir = sys_get_temp_dir() . '/monplugin-backup-' . bin2hex(random_bytes(4));
        $this->config = Config::getConfigurationValues(self::CONTEXT);
        $this->hooks = $PLUGIN_HOOKS;
        $PLUGIN_HOOKS[Hooks::SECURED_FIELDS]['monplugin'] = [self::TABLE . '.password'];
        $PLUGIN_HOOKS[Hooks::SECURED_CONFIGS]['monplugin'] = ['smtp_password'];

        $DB->dropTable(self::TABLE, true);
        $DB->doQuery('CREATE TABLE `' . self::TABLE . '` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(255) DEFAULT NULL,
            `password` text,
            `api_token` varchar(255) DEFAULT NULL,
            `payload` blob,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $DB->clearSchemaCache();
        Config::deleteConfigurationValues(self::CONTEXT, array_keys($this->config));
    }

    protected function tearDown(): void
    {
        global $DB, $PLUGIN_HOOKS;

        $DB->dropTable(self::TABLE, true);
        $DB->clearSchemaCache();
        Config::deleteConfigurationValues(self::CONTEXT, array_keys(Config::getConfigurationValues(self::CONTEXT)));
        if ($this->config !== []) {
            Config::setConfigurationValues(self::CONTEXT, $this->config);
        }
        $PLUGIN_HOOKS = $this->hooks;
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
        parent::tearDown();
    }

    private function backup(string $version = PLUGIN_MONPLUGIN_VERSION): Backup
    {
        return new Backup('monplugin', $version, [self::TABLE], [self::CONTEXT], Backup::RIGHTS, $this->dir, self::KEY);
    }

    private function seed(): void
    {
        global $DB;

        $glpikey = new GLPIKey();
        $DB->insert(self::TABLE, ['name' => 'Ada Example', 'password' => $glpikey->encrypt('S3cret-pass'), 'api_token' => 'valeur-en-clair', 'payload' => "\xff\x00bin"]);
        $DB->insert(self::TABLE, ['name' => 'Eve Example', 'password' => null, 'api_token' => null, 'payload' => null]);
        Config::setConfigurationValues(self::CONTEXT, [
            'example_label' => 'Atelier fictif',
            'smtp_password' => 'Smtp-S3cret',
            'webhook_token' => 'clear-webhook-token',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(): array
    {
        global $DB;

        return array_values(iterator_to_array($DB->request(['FROM' => self::TABLE, 'ORDER' => 'id'])));
    }

    private function content(string $name): string
    {
        return (string) gzdecode((string) file_get_contents($this->dir . '/' . $name));
    }

    public function testComponentDeclaresTheRightsOfThePlugin(): void
    {
        $this->assertContains(Menu::RIGHTNAME, Backup::RIGHTS);
        $this->assertSame(['plugin:monplugin'], Backup::CONFIG_CONTEXTS);
        $this->assertStringEndsWith('/_plugins/monplugin/backups', Backup::forPlugin()->directory);
        $this->assertSame(PLUGIN_MONPLUGIN_VERSION, Backup::forPlugin()->version);
    }

    public function testBackupContainsDataButNoSecretInClear(): void
    {
        $this->seed();
        $backup = $this->backup();
        $this->assertTrue($backup->hasData());

        $name = $backup->create(Backup::REASON_MANUAL);
        $content = $this->content($name);
        $plan = (new BackupRestore($backup))->plan($name);

        $this->assertStringContainsString('Ada Example', $content);
        $this->assertStringContainsString('Atelier fictif', $content);
        // Encrypted by the GLPI key: kept, still encrypted.
        $this->assertStringNotContainsString('S3cret-pass', $content);
        $this->assertStringNotContainsString('Smtp-S3cret', $content);
        $this->assertStringContainsString((string) self::rows()[0]['password'], $content);
        // Secret names not declared as encrypted: never copied.
        $this->assertStringNotContainsString('valeur-en-clair', $content);
        $this->assertStringNotContainsString('clear-webhook-token', $content);
        $this->assertStringNotContainsString('webhook_token', $content);

        $this->assertSame(['backup' => 2, 'current' => 2], $plan['tables'][self::TABLE]);
        $this->assertSame(2, $plan['config']);
        $this->assertGreaterThan(0, $plan['rights']);
        $this->assertSame(Backup::STATE_KEEP, $plan['state']);
        $this->assertSame($name, $backup->list()[0]['name']);
    }

    public function testRestorePutsBackStructureDataAndSettings(): void
    {
        global $DB;

        $this->seed();
        $backup = $this->backup();
        $name = $backup->create(Backup::REASON_MANUAL);
        $before = self::rows();

        $DB->delete(self::TABLE, ['name' => 'Eve Example']);
        $DB->doQuery('ALTER TABLE `' . self::TABLE . '` DROP COLUMN `payload`');
        $DB->clearSchemaCache();
        Config::setConfigurationValues(self::CONTEXT, ['example_label' => 'Changed', 'extra' => '1']);

        $result = (new BackupRestore($backup))->restore($name);

        $after = self::rows();
        $this->assertNotNull($result['safety']);
        $this->assertFileExists($this->dir . '/' . $result['safety']);
        $this->assertCount(2, $after);
        $this->assertSame($before[0]['name'], $after[0]['name']);
        $this->assertSame($before[0]['password'], $after[0]['password']);
        $this->assertSame("\xff\x00bin", $after[0]['payload']);
        // The clear secret was not saved: it is not restored either.
        $this->assertNull($after[0]['api_token']);
        $config = Config::getConfigurationValues(self::CONTEXT);
        $this->assertSame('Atelier fictif', $config['example_label']);
        // Stored encrypted again (not twice): the GLPI key gives the original value back.
        $this->assertSame('Smtp-S3cret', (new GLPIKey())->decrypt($config['smtp_password']));
        $this->assertArrayNotHasKey('extra', $config);
        $this->assertArrayNotHasKey('webhook_token', $config);
        $this->assertTrue(Plugin::isPluginActive('monplugin'));
    }

    public function testCopyBeforeMigrationIsMadeOnceAndNeverOverwritten(): void
    {
        global $DB;

        $backup = $this->backup('9.9.9');
        $DB->doQuery('TRUNCATE TABLE `' . self::TABLE . '`');
        $this->assertFalse($backup->hasData());
        $this->assertNull($backup->beforeMigration());

        $this->seed();
        $name = $backup->beforeMigration();
        $this->assertSame('pre-update-9.9.9.jsonl.gz', $name);
        $first = $this->content($name);

        // Failed migration, data changed, installation run again: the first copy stays.
        $DB->update(self::TABLE, ['name' => 'Half migrated'], ['name' => 'Ada Example']);
        $this->assertSame($name, $backup->beforeMigration());
        $this->assertSame($first, $this->content($name));
        $this->assertSame($name, $backup->latestPreUpdate());
    }

    public function testRestoreOfOlderDataMarksThePluginToBeUpdated(): void
    {
        $this->seed();
        $name = $this->backup('0.0.1')->create(Backup::REASON_UNINSTALL);
        $plugin = new Plugin();
        $plugin->getFromDBbyDir('monplugin');
        $state = (int) $plugin->fields['state'];

        try {
            $result = (new BackupRestore($this->backup()))->restore($name);
            $plugin->getFromDBbyDir('monplugin');

            $this->assertSame(Backup::STATE_UPDATE, $result['plan']['state']);
            $this->assertSame(Plugin::NOTUPDATED, (int) $plugin->fields['state']);
        } finally {
            $plugin->update(['id' => $plugin->getID(), 'state' => $state]);
        }
    }

    public function testRestoreRefusesNewerDataForeignTablesAndTamperedFiles(): void
    {
        $this->seed();
        $newer = $this->backup('99.0.0')->create(Backup::REASON_MANUAL);
        $restore = new BackupRestore($this->backup());
        $this->assertSame(Backup::STATE_REFUSE, $restore->plan($newer)['state']);
        $this->assertBackupRefused(fn () => $restore->restore($newer));

        // Correctly signed, but with a table the plugin did not declare or another statement.
        foreach (
            [
                ['type' => 'table', 'table' => 'glpi_users', 'create' => 'CREATE TABLE `glpi_users` (`id` int)'],
                ['type' => 'table', 'table' => self::TABLE, 'create' => 'CREATE TABLE `glpi_users` (`id` int)'],
                ['type' => 'row', 'table' => 'glpi_users', 'values' => ['id' => 1]],
                ['type' => 'unknown'],
            ] as $i => $record
        ) {
            $file = BackupFile::create($this->dir, "manual-forged-$i.jsonl.gz", self::KEY, ['plugin' => 'monplugin', 'version' => PLUGIN_MONPLUGIN_VERSION, 'reason' => 'manual']);
            $file->write($record);
            $file->close();
            $this->assertBackupRefused(fn () => $restore->plan("manual-forged-$i.jsonl.gz"));
        }

        $other = BackupFile::create($this->dir, 'manual-other.jsonl.gz', self::KEY, ['plugin' => 'otherplugin']);
        $other->close();
        $this->assertBackupRefused(fn () => $restore->plan('manual-other.jsonl.gz'));

        $signedElsewhere = new Backup('monplugin', PLUGIN_MONPLUGIN_VERSION, [self::TABLE], [self::CONTEXT], [], $this->dir, 'other-instance-key');
        $this->assertBackupRefused(fn () => (new BackupRestore($signedElsewhere))->plan($newer));
        $this->assertBackupRefused(fn () => $restore->plan('../../config/glpicrypt.key'));
        $this->assertSame('Ada Example', self::rows()[0]['name']);
    }

    public function testCommands(): void
    {
        $this->seed();
        $backup = $this->backup();

        $rollback = new CommandTester(new BackupRollbackCommand($backup));
        $this->assertSame(Command::FAILURE, $rollback->execute([]));

        $create = new CommandTester(new BackupCreateCommand($backup));
        $this->assertSame(Command::SUCCESS, $create->execute([]));
        $name = $backup->list()[0]['name'];
        $this->assertStringContainsString($name, $create->getDisplay());

        $list = new CommandTester(new BackupListCommand($backup));
        $this->assertSame(Command::SUCCESS, $list->execute([]));
        $this->assertStringContainsString($name, $list->getDisplay());

        global $DB;
        $DB->delete(self::TABLE, ['name' => 'Eve Example']);

        $restore = new CommandTester(new BackupRestoreCommand($backup));
        $this->assertSame(Command::SUCCESS, $restore->execute(['file' => $name]));
        $this->assertCount(1, self::rows(), 'Simulation must not write');
        $this->assertSame(Command::SUCCESS, $restore->execute(['file' => $name, '--apply' => true]));
        $this->assertCount(2, self::rows());
        $this->assertSame(Command::FAILURE, $restore->execute(['file' => 'missing.jsonl.gz']));

        $backup->beforeMigration();
        $this->assertSame(Command::SUCCESS, $rollback->execute([]));
        $this->assertStringContainsString('pre-update-', $rollback->getDisplay());

        $empty = new Backup('monplugin', '1.0.0', [], [], [], $this->dir . '/empty', self::KEY);
        $this->assertSame(Command::SUCCESS, (new CommandTester(new BackupListCommand($empty)))->execute([]));
        $unwritable = new Backup('monplugin', '1.0.0', [], [], [], '/proc/monplugin/backups', self::KEY);
        $this->assertSame(Command::FAILURE, (new CommandTester(new BackupCreateCommand($unwritable)))->execute([]));
    }

    /**
     * Hooks of hook.php with the real backup directory: copy before migration on install, and
     * refusal of the install and of the uninstall, before any deletion, when the backup fails.
     */
    public function testHooksSaveBeforeMigrationAndRefuseWithoutBackup(): void
    {
        if (function_exists('posix_getuid') && posix_getuid() === 0) {
            $this->markTestSkipped('root ignores directory permissions');
        }
        require_once dirname(__DIR__, 2) . '/hook.php';
        Config::setConfigurationValues(self::CONTEXT, ['example_label' => 'Atelier fictif']);
        $backup = Backup::forPlugin();
        $copy = $backup->directory . '/' . Backup::fileName(Backup::REASON_PRE_UPDATE, $backup->version, time());
        $existed = is_file($copy);

        try {
            $this->assertTrue(plugin_monplugin_install());
            $this->assertFileExists($copy);

            if (!$existed) {
                rename($copy, $this->dir . '.moved');
            }
            chmod($backup->directory, 0500);
            if (!$existed) {
                // Without the copy, the install must refuse to migrate.
                $this->assertFalse(plugin_monplugin_install());
            }
            try {
                plugin_monplugin_uninstall();
                $this->fail('Uninstall went on without backup');
            } catch (BackupException) {
                $this->assertSame('Atelier fictif', Config::getConfigurationValues(self::CONTEXT)['example_label']);
                $this->assertGreaterThan(0, countElementsInTable('glpi_profilerights', ['name' => Menu::RIGHTNAME]));
            }
        } finally {
            chmod($backup->directory, 0700);
            if (!$existed) {
                @unlink($copy);
                @unlink($this->dir . '.moved');
            }
            unset($_SESSION['MESSAGE_AFTER_REDIRECT']);
        }
    }

    private function assertBackupRefused(callable $action): void
    {
        try {
            $action();
            $this->fail('Backup accepted');
        } catch (BackupException) {
            $this->addToAssertionCount(1);
        }
    }
}

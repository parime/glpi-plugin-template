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

namespace GlpiPlugin\Monplugin\Install;

use CronTask;
use InvalidArgumentException;

/**
 * Tâches automatiques du plugin, déclarées une seule fois (#46).
 *
 * register() les enregistre à chaque installation ou mise à jour : CronTask::register() du cœur
 * ignore une tâche déjà présente, les réglages de l'administrateur sont donc gardés.
 *
 * restoreAfterRefusedUninstall() : le cœur retire les tâches automatiques du plugin AVANT
 * d'appeler plugin_<clé>_uninstall(). Quand la sauvegarde échoue et que la désinstallation est
 * refusée, le plugin reste installé : ses tâches sont réenregistrées (réglages par défaut), sans
 * que ce réenregistrement puisse masquer le refus (aucune exception).
 *
 * Dans un nouveau plugin : compléter TASKS, par exemple
 *   ['itemtype' => Item::class, 'name' => 'monpluginpurge', 'frequency' => DAY_TIMESTAMP,
 *    'options' => ['state' => CronTask::STATE_WAITING, 'mode' => CronTask::MODE_EXTERNAL]]
 * (la classe doit fournir cronInfo() et cron<Nom>()).
 */
final class CronTasks
{
    /**
     * @var list<array{itemtype: string, name: string, frequency: int, options?: array<string, mixed>}>
     */
    public const TASKS = [];

    /**
     * Enregistre les tâches ; renvoie le nombre de tâches créées (une tâche présente n'est pas
     * recréée).
     *
     * @param list<array{itemtype: string, name: string, frequency: int, options?: array<string, mixed>}> $tasks
     * @param (callable(string, string, int, array<string, mixed>): mixed)|null $registrar tests :
     *        CronTask::register() par défaut
     */
    public static function register(array $tasks = self::TASKS, ?callable $registrar = null): int
    {
        $registrar ??= static fn (string $itemtype, string $name, int $frequency, array $options): mixed
            => CronTask::register($itemtype, $name, $frequency, $options);
        $created = 0;
        foreach ($tasks as $task) {
            self::check($task);
            if ($registrar($task['itemtype'], $task['name'], $task['frequency'], $task['options'] ?? []) !== false) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Après une désinstallation refusée : tâches réenregistrées, jamais d'exception (le refus reste
     * l'erreur affichée ; à défaut, les tâches reviennent à la prochaine mise à jour).
     *
     * @param list<array{itemtype: string, name: string, frequency: int, options?: array<string, mixed>}> $tasks
     * @param (callable(string, string, int, array<string, mixed>): mixed)|null $registrar
     */
    public static function restoreAfterRefusedUninstall(array $tasks = self::TASKS, ?callable $registrar = null): int
    {
        try {
            return self::register($tasks, $registrar);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Déclaration valide : classe du plugin, nom de tâche simple, fréquence positive.
     *
     * @param array<string, mixed> $task
     */
    public static function check(array $task): void
    {
        $itemtype = $task['itemtype'] ?? null;
        $name = $task['name'] ?? null;
        $frequency = $task['frequency'] ?? null;
        if (
            !is_string($itemtype) || !str_starts_with($itemtype, 'GlpiPlugin\\Monplugin\\')
            || !is_string($name) || preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1
            || !is_int($frequency) || $frequency <= 0
            || !is_array($task['options'] ?? [])
        ) {
            throw new InvalidArgumentException('Invalid automatic action declaration.');
        }
    }
}

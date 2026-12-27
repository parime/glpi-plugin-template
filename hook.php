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

use GlpiPlugin\Monplugin\Config;
use GlpiPlugin\Monplugin\Install\Backup;
use GlpiPlugin\Monplugin\Install\BackupException;
use GlpiPlugin\Monplugin\Install\CronTasks;
use GlpiPlugin\Monplugin\Install\InitialRights;
use GlpiPlugin\Monplugin\PluginVersion;
use GlpiPlugin\Monplugin\SetupWizard;

/**
 * Installation et désinstallation. Règles communes (vérifiées par le contrôle de sécurité) :
 * - DDL via $DB->doQuery() seul (jamais « or die() ») ou via Migration ; pas de SQL brut ailleurs ;
 * - la désinstallation retire tout ce que le plugin a écrit dans les tables du cœur (droits,
 *   configuration, notifications, liens de documents, suivis, notes, journaux, règles…), par la
 *   classe du cœur quand elle existe ;
 * - sauvegarde des données avant toute migration et avant la désinstallation (composant commun
 *   « Sauvegarde », src/Install/Backup.php, #37) : si elle échoue, rien n'est modifié.
 */

function plugin_monplugin_install(): bool
{
    // Copie des données avant migration (mise à jour seulement : rien à copier à la première
    // installation). Une copie déjà prise pour cette version, avant une migration en échec, est gardée.
    // Son en-tête porte la version des données (enregistrée ci-dessous à la fin de l'installation)
    // et la version cible.
    $backup = Backup::forPlugin();
    try {
        $backup->beforeMigration();
    } catch (BackupException $e) {
        Session::addMessageAfterRedirect(htmlescape(sprintf(
            __('The backup before the update failed, so the update was not run: %s', 'monplugin'),
            $e->getMessage(),
        )), false, ERROR);

        return false;
    }

    // Migrations versionnées ici (Migration du cœur), après la copie.

    // Droits créés à la première installation seulement, et accordés au Super-Admin et au profil
    // de la personne qui installe (#33) ; une mise à jour garde les réglages des profils.
    InitialRights::install();

    // Tâches automatiques (déclarées dans src/Install/CronTasks.php ; une tâche présente est gardée).
    CronTasks::register();

    // Données désormais dans la version du code : la prochaine copie d'avant migration la portera.
    $backup->recordDataVersion();

    return true;
}

function plugin_monplugin_uninstall(): bool
{
    // Export complet avant suppression, restaurable par plugins:monplugin:backup:restore. Le cœur
    // ignore la valeur renvoyée par cette fonction : en cas d'échec, l'exception interrompt la
    // désinstallation avant toute suppression (le plugin reste installé).
    $backup = Backup::forPlugin();
    try {
        $name = $backup->create(Backup::REASON_UNINSTALL);
    } catch (BackupException $e) {
        $message = sprintf(
            __('The data backup failed, so nothing was deleted: %s', 'monplugin'),
            $e->getMessage(),
        );
        Session::addMessageAfterRedirect(htmlescape($message), false, ERROR);
        // Le cœur a déjà retiré les tâches automatiques du plugin avant de l'appeler : elles sont
        // réenregistrées (réglages par défaut), le plugin restant installé.
        CronTasks::restoreAfterRefusedUninstall();

        throw new BackupException($message, 0, $e);
    }
    Session::addMessageAfterRedirect(htmlescape(sprintf(
        __('Plugin data saved in %s before uninstallation.', 'monplugin'),
        $backup->directory . '/' . $name,
    )), false, INFO);

    $backup->forgetDataVersion();
    ProfileRight::deleteProfileRights(['plugin_monplugin']);
    Config::uninstall();
    PluginVersion::uninstall('monplugin');
    SetupWizard::uninstall();

    return true;
}

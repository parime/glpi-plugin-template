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

use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Monplugin\Menu;
use GlpiPlugin\Monplugin\SetupWizard;

// Assistant de première configuration (Configuration > Plugins > Mon plugin > Assistant de
// configuration, composant commun #37) : il guide vers les réglages sans en modifier aucun.
// Réservé, comme la page de configuration, au droit de configuration de GLPI.
Session::checkRight('config', UPDATE);

$wizard = SetupWizard::forPlugin();
if (isset($_POST['action'])) {
    // Jeton CSRF vérifié par GLPI (csrf_compliant) ; action et étape validées par handle().
    try {
        $wizard->handle((string) $_POST['action'], (string) ($_POST['step'] ?? ''));
    } catch (InvalidArgumentException) {
        Session::addMessageAfterRedirect(__s('Unknown action.', 'monplugin'), false, ERROR);
    }
    Html::back();
}

$steps = $wizard->steps();
Html::header(Menu::getTypeName(), '', 'config', 'plugin');
TemplateRenderer::getInstance()->display('@monplugin/setup.html.twig', [
    'steps'      => $steps,
    'progress'   => $wizard->progress($steps),
    'finished'   => $wizard->isFinished(),
    'config_url' => SetupWizard::rootDoc() . '/plugins/monplugin/front/config.php',
]);
Html::footer();

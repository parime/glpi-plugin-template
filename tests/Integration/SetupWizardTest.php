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

use GlpiPlugin\Monplugin\Config;
use GlpiPlugin\Monplugin\Install\InitialRights;
use GlpiPlugin\Monplugin\Menu;
use GlpiPlugin\Monplugin\SetupWizard;

/**
 * Common "First configuration assistant" component (#37) in a real GLPI: steps of the template,
 * states computed from the settings and the profile rights, step hidden without its right, state
 * kept in the core configuration and removed on uninstall, settings never changed.
 */
final class SetupWizardTest extends IntegrationTestCase
{
    /** @return array<string, string> key => state */
    private static function states(): array
    {
        $steps = SetupWizard::forPlugin()->steps();

        return array_combine(array_column($steps, 'key'), array_column($steps, 'state'));
    }

    public function testStatesFollowTheSettingsAndTheRights(): void
    {
        global $DB;

        Config::save(['example_enabled' => '0', 'example_label' => '', 'version_check' => '1']);
        $DB->update('glpi_profilerights', ['rights' => 0], [
            'name' => Menu::RIGHTNAME,
            'NOT'  => ['profiles_id' => InitialRights::SUPER_ADMIN_PROFILE],
        ]);
        $this->assertSame(['example' => 'todo', 'label' => 'optional', 'rights' => 'todo'], self::states());

        Config::save(['example_enabled' => '1', 'example_label' => 'Atelier fictif', 'version_check' => '1']);
        $DB->update('glpi_profilerights', ['rights' => READ], ['name' => Menu::RIGHTNAME, 'profiles_id' => 3]);
        $this->assertSame(['example' => 'done', 'label' => 'done', 'rights' => 'done'], self::states());
    }

    public function testStepWithoutItsRightIsHidden(): void
    {
        $_SESSION['glpiactiveprofile']['profile'] = 0;

        $this->assertSame(['example', 'label'], array_keys(self::states()));
    }

    public function testStepsLinkToTheSettingsWithTheReturnToTheAssistant(): void
    {
        $steps = SetupWizard::forPlugin()->steps();

        $this->assertStringEndsWith('/plugins/monplugin/front/config.php?tab=general&wizard=1', $steps[0]['url']);
        $this->assertStringEndsWith('/front/profile.php', $steps[2]['url']);
    }

    public function testActionsKeepTheirStateButNeverChangeASetting(): void
    {
        Config::save(['example_enabled' => '0', 'example_label' => '', 'version_check' => '1']);
        $settings = Config::load();
        $wizard = SetupWizard::forPlugin();

        $wizard->handle('skip', 'example');
        $wizard->handle('finish');

        $this->assertTrue(SetupWizard::forPlugin()->isFinished());
        $this->assertTrue(SetupWizard::forPlugin()->steps()[0]['skipped']);
        $this->assertSame($settings, Config::load());

        SetupWizard::uninstall();
        $this->assertFalse(SetupWizard::forPlugin()->isFinished());
        $this->assertSame([], \Config::getConfigurationValues('plugin:monplugin', [SetupWizard::KEY_FINISHED, SetupWizard::KEY_SKIPPED]));
    }
}

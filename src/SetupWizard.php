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

namespace GlpiPlugin\Monplugin;

use InvalidArgumentException;
use Session;

/**
 * Composant commun « Assistant de première configuration » (#37).
 *
 * Le plugin déclare ses étapes (steps() de forPlugin()) : clé, titre, explication, calcul de
 * l'état (Fait, À faire, Facultatif), lien vers le réglage, chemin complet du menu et droit
 * éventuel pour voir l'étape. Le composant gère l'affichage (front/setup.php,
 * templates/setup.html.twig), « Passer » et « Terminer », et le retour depuis la page de
 * configuration (paramètre wizard=1). Il ne modifie **aucun réglage** du plugin : il ne garde que
 * son propre état (étapes passées, assistant terminé) dans la configuration du cœur.
 */
final class SetupWizard
{
    public const STATE_DONE     = 'done';
    public const STATE_TODO     = 'todo';
    public const STATE_OPTIONAL = 'optional';

    /** État de l'assistant dans le contexte de configuration du plugin (retiré à la désinstallation). */
    public const KEY_FINISHED = 'setup_wizard_finished';
    public const KEY_SKIPPED  = 'setup_wizard_skipped';

    /**
     * @var array<string, array{
     *     title: string, description: string, state: \Closure(): string, url: string, path: string,
     *     right: array{0: string, 1: int}|null,
     * }>
     */
    private array $steps = [];

    /**
     * @param \Closure(string): array<string, string> $load   lecture de la configuration (contexte)
     * @param \Closure(string, array<string, string>): void $save   écriture de la configuration
     */
    public function __construct(
        private readonly string $context,
        private readonly \Closure $load,
        private readonly \Closure $save,
    ) {
    }

    /** Assistant du plugin, branché sur la configuration du cœur. */
    public static function forPlugin(): self
    {
        $wizard = new self(
            'plugin:monplugin',
            static fn (string $context): array => \Config::getConfigurationValues(
                $context,
                [self::KEY_FINISHED, self::KEY_SKIPPED],
            ),
            static function (string $context, array $values): void {
                \Config::setConfigurationValues($context, $values);
            },
        );
        $config = self::rootDoc() . '/plugins/monplugin/front/config.php';

        // Étapes du plugin : à remplacer par les siennes. Chaque lien ouvre l'écran du réglage
        // (charte, section 9 : bouton direct et chemin complet du menu).
        return $wizard
            ->addStep(
                'example',
                __('Enable the example', 'monplugin'),
                __('Turns on the example feature of the plugin.', 'monplugin'),
                static fn (): string => Config::load()['example_enabled'] === '1'
                    ? self::STATE_DONE
                    : self::STATE_TODO,
                $config . '?tab=general&wizard=1',
                __('Setup > Plugins > My plugin > General', 'monplugin'),
            )
            ->addStep(
                'label',
                __('Name the example', 'monplugin'),
                __('Label shown on the overview page. Optional: a default text is shown without it.', 'monplugin'),
                static fn (): string => Config::load()['example_label'] !== ''
                    ? self::STATE_DONE
                    : self::STATE_OPTIONAL,
                $config . '?tab=general&wizard=1',
                __('Setup > Plugins > My plugin > General', 'monplugin'),
            )
            ->addStep(
                'rights',
                __('Give the plugin rights to the profiles', 'monplugin'),
                __('Only Super-Admin and the profile that installed the plugin have its rights at first.', 'monplugin'),
                static fn (): string => self::otherProfilesHaveRights() ? self::STATE_DONE : self::STATE_TODO,
                \Profile::getSearchURL(),
                __('Administration > Profiles > (profile) > My plugin', 'monplugin'),
                ['profile', READ],
            );
    }

    /** Racine des adresses de GLPI (vide quand GLPI est servi à la racine du site). */
    public static function rootDoc(): string
    {
        global $CFG_GLPI;

        return (string) ($CFG_GLPI['root_doc'] ?? '');
    }

    /**
     * Déclare une étape. Le lien est un chemin de GLPI (« /… »), jamais une adresse extérieure.
     *
     * @param \Closure(): string        $state STATE_DONE, STATE_TODO ou STATE_OPTIONAL
     * @param array{0: string, 1: int}|null $right droit nécessaire pour voir l'étape
     */
    public function addStep(
        string $key,
        string $title,
        string $description,
        \Closure $state,
        string $url,
        string $path,
        ?array $right = null,
    ): self {
        if (preg_match('/^[a-z0-9_]+$/', $key) !== 1 || isset($this->steps[$key])) {
            throw new InvalidArgumentException(sprintf('Invalid or duplicate step key "%s".', $key));
        }
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            throw new InvalidArgumentException(sprintf('Step "%s" must link to a GLPI page.', $key));
        }
        $this->steps[$key] = [
            'title'       => $title,
            'description' => $description,
            'state'       => $state,
            'url'         => $url,
            'path'        => $path,
            'right'       => $right,
        ];

        return $this;
    }

    /**
     * Étapes visibles avec le profil actif, leur état calculé et le choix « Passer ».
     *
     * @return list<array{
     *     key: string, title: string, description: string, state: string, skipped: bool, url: string,
     *     path: string,
     * }>
     */
    public function steps(): array
    {
        $skipped = $this->skipped();
        $steps = [];
        foreach ($this->steps as $key => $step) {
            if ($step['right'] !== null && !Session::haveRight($step['right'][0], $step['right'][1])) {
                continue;
            }
            $state = ($step['state'])();
            if (!in_array($state, [self::STATE_DONE, self::STATE_TODO, self::STATE_OPTIONAL], true)) {
                throw new InvalidArgumentException(sprintf('Invalid state "%s" for step "%s".', $state, $key));
            }
            $steps[] = [
                'key'         => $key,
                'title'       => $step['title'],
                'description' => $step['description'],
                'state'       => $state,
                'skipped'     => $state !== self::STATE_DONE && in_array($key, $skipped, true),
                'url'         => $step['url'],
                'path'        => $step['path'],
            ];
        }

        return $steps;
    }

    /**
     * Avancement : étapes faites, et étapes encore à faire (ni faites, ni passées, ni facultatives).
     *
     * @param list<array{state: string, skipped: bool}>|null $steps
     * @return array{done: int, total: int, remaining: int}
     */
    public function progress(?array $steps = null): array
    {
        $steps ??= $this->steps();
        $done = 0;
        $remaining = 0;
        foreach ($steps as $step) {
            if ($step['state'] === self::STATE_DONE) {
                $done++;
            } elseif ($step['state'] === self::STATE_TODO && !$step['skipped']) {
                $remaining++;
            }
        }

        return ['done' => $done, 'total' => count($steps), 'remaining' => $remaining];
    }

    public function isFinished(): bool
    {
        return ($this->values()[self::KEY_FINISHED] ?? '0') === '1';
    }

    /**
     * Action de l'utilisateur (formulaire POST de front/setup.php) : skip, unskip, finish, reopen.
     * Une clé d'étape inconnue ou une action inconnue est refusée.
     */
    public function handle(string $action, string $step = ''): void
    {
        if (in_array($action, ['skip', 'unskip'], true) && !isset($this->steps[$step])) {
            throw new InvalidArgumentException(sprintf('Unknown step "%s".', $step));
        }
        $skipped = $this->skipped();
        match ($action) {
            'skip'   => $this->writeSkipped([...$skipped, $step]),
            'unskip' => $this->writeSkipped(array_diff($skipped, [$step])),
            'finish' => $this->write(self::KEY_FINISHED, '1'),
            'reopen' => $this->write(self::KEY_FINISHED, '0'),
            default  => throw new InvalidArgumentException(sprintf('Unknown action "%s".', $action)),
        };
    }

    /** État de l'assistant retiré à la désinstallation. */
    public static function uninstall(): void
    {
        \Config::deleteConfigurationValues('plugin:monplugin', [self::KEY_FINISHED, self::KEY_SKIPPED]);
    }

    /** @return list<string> */
    private function skipped(): array
    {
        $decoded = json_decode($this->values()[self::KEY_SKIPPED] ?? '[]', true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }

    /** @return array<string, string> */
    private function values(): array
    {
        return ($this->load)($this->context);
    }

    private function write(string $key, string $value): void
    {
        ($this->save)($this->context, [$key => $value]);
    }

    /** @param array<string> $skipped */
    private function writeSkipped(array $skipped): void
    {
        $this->write(self::KEY_SKIPPED, (string) json_encode(array_values(array_unique($skipped))));
    }

    /** Un profil autre que Super-Admin a-t-il un droit du plugin ? */
    private static function otherProfilesHaveRights(): bool
    {
        return countElementsInTable('glpi_profilerights', [
            'name'        => Menu::RIGHTNAME,
            'rights'      => ['>', 0],
            'NOT'         => ['profiles_id' => Install\InitialRights::SUPER_ADMIN_PROFILE],
        ]) > 0;
    }
}

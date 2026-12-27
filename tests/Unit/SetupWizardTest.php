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

namespace GlpiPlugin\Monplugin\Tests\Unit;

use GlpiPlugin\Monplugin\SetupWizard;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/SetupWizard.php';

/**
 * Common "First configuration assistant" component (#37) without GLPI: steps declared by the
 * plugin, computed states, Skip and Finish, refused keys and actions. The storage is injected; the
 * assistant never writes anything but its own two keys. Assertions on keys and states only.
 */
final class SetupWizardTest extends TestCase
{
    /** @var array<string, array<string, string>> */
    private array $stored = [];

    private string $exampleState = SetupWizard::STATE_TODO;

    private function wizard(): SetupWizard
    {
        return (new SetupWizard(
            'plugin:monplugin',
            fn (string $context): array => $this->stored[$context] ?? [],
            function (string $context, array $values): void {
                $this->stored[$context] = $values + ($this->stored[$context] ?? []);
            },
        ))
            ->addStep('example', 'Example', 'Turns it on.', fn (): string => $this->exampleState, '/plugins/monplugin/front/config.php?tab=general&wizard=1', 'Setup > Plugins > My plugin > General')
            ->addStep('label', 'Label', 'Optional text.', fn (): string => SetupWizard::STATE_OPTIONAL, '/plugins/monplugin/front/config.php', 'Setup > Plugins > My plugin > General')
            ->addStep('mail', 'Mail', 'Sender.', fn (): string => SetupWizard::STATE_TODO, '/front/config.form.php', 'Setup > General');
    }

    public function testStepsKeepTheirDeclarationOrderAndComputedState(): void
    {
        $steps = $this->wizard()->steps();

        $this->assertSame(['example', 'label', 'mail'], array_column($steps, 'key'));
        $this->assertSame(['todo', 'optional', 'todo'], array_column($steps, 'state'));
        $this->assertSame([false, false, false], array_column($steps, 'skipped'));
        $this->assertSame('/plugins/monplugin/front/config.php?tab=general&wizard=1', $steps[0]['url']);
        $this->assertSame(['done' => 0, 'total' => 3, 'remaining' => 2], $this->wizard()->progress());
    }

    public function testSkipFinishAndReopenOnlyChangeTheAssistantState(): void
    {
        $wizard = $this->wizard();

        $wizard->handle('skip', 'mail');
        $wizard->handle('skip', 'mail');
        $this->assertSame([false, false, true], array_column($wizard->steps(), 'skipped'));
        $this->assertSame(['done' => 0, 'total' => 3, 'remaining' => 1], $wizard->progress());

        $wizard->handle('unskip', 'mail');
        $this->assertSame(['done' => 0, 'total' => 3, 'remaining' => 2], $wizard->progress());

        $this->assertFalse($wizard->isFinished());
        $wizard->handle('finish');
        $this->assertTrue($wizard->isFinished());
        $wizard->handle('reopen');
        $this->assertFalse($wizard->isFinished());

        $this->assertEqualsCanonicalizing(
            [SetupWizard::KEY_SKIPPED, SetupWizard::KEY_FINISHED],
            array_keys($this->stored['plugin:monplugin']),
        );
    }

    public function testADoneStepIsNeverShownAsSkipped(): void
    {
        $wizard = $this->wizard();
        $wizard->handle('skip', 'example');
        $this->exampleState = SetupWizard::STATE_DONE;

        $this->assertFalse($wizard->steps()[0]['skipped']);
        $this->assertSame(['done' => 1, 'total' => 3, 'remaining' => 1], $wizard->progress());
    }

    public function testUnreadableStoredStateIsIgnored(): void
    {
        $this->stored['plugin:monplugin'] = [SetupWizard::KEY_SKIPPED => '{not json', SetupWizard::KEY_FINISHED => 'x'];

        $this->assertSame([false, false, false], array_column($this->wizard()->steps(), 'skipped'));
        $this->assertFalse($this->wizard()->isFinished());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedActions(): iterable
    {
        yield 'unknown step' => ['skip', 'nope'];
        yield 'unknown step on unskip' => ['unskip', '../x'];
        yield 'unknown action' => ['delete', 'example'];
        yield 'empty action' => ['', ''];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedActions')]
    public function testRefusedActions(string $action, string $step): void
    {
        $this->expectException(\InvalidArgumentException::class);
        try {
            $this->wizard()->handle($action, $step);
        } finally {
            $this->assertSame([], $this->stored);
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedDeclarations(): iterable
    {
        yield 'key with a dash' => ['bad-key', '/front/x.php'];
        yield 'duplicate key' => ['example', '/front/x.php'];
        yield 'external link' => ['ext', 'https://example.org/'];
        yield 'protocol-relative link' => ['ext', '//example.org/x'];
        yield 'javascript' => ['js', 'javascript:alert(1)'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedDeclarations')]
    public function testRefusedDeclarations(string $key, string $url): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->wizard()->addStep($key, 'T', 'D', fn (): string => SetupWizard::STATE_TODO, $url, 'P');
    }

    public function testInvalidComputedStateIsRefused(): void
    {
        $wizard = $this->wizard()->addStep('broken', 'T', 'D', fn (): string => 'maybe', '/front/x.php', 'P');

        $this->expectException(\InvalidArgumentException::class);
        $wizard->steps();
    }
}

<?php

namespace RkLabs\Installer\Tests\Feature;

use RkLabs\Installer\Tests\TestCase;

class UiModeTest extends TestCase
{
    /**
     * Ask Inertia for JSON (the X-Inertia header) so it returns the page object
     * directly instead of rendering a root view the bare test app doesn't have.
     *
     * @return array{component: string, props: array<string, mixed>}
     */
    private function inertia(string $uri): array
    {
        $response = $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => ''])->get($uri);
        $response->assertOk()->assertHeader('X-Inertia', 'true');

        return $response->json();
    }

    public function test_inertia_mode_returns_the_apps_component_with_step_data(): void
    {
        config(['installer.ui' => 'inertia', 'installer.inertia.component' => 'Install/Wizard']);

        $page = $this->inertia('/install/requirements');

        $this->assertSame('Install/Wizard', $page['component']);
        $this->assertSame('requirements', $page['props']['current']);
        $this->assertArrayHasKey('steps', $page['props']);
        $this->assertArrayHasKey('done', $page['props']);
        $this->assertArrayHasKey('phpVersion', $page['props']);
    }

    public function test_inertia_per_step_component_map_wins(): void
    {
        config([
            'installer.ui' => 'inertia',
            'installer.inertia.component' => 'Install/Wizard',
            'installer.inertia.components' => ['welcome' => 'Install/Welcome'],
        ]);

        $this->assertSame('Install/Welcome', $this->inertia('/install')['component']);
    }
}

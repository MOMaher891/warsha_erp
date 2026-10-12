<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;

class RoutesValidationTest extends TestCase
{
    /**
     * Test all named routes referenced in blade files exist in route collection.
     */
    public function test_all_blade_route_calls_exist(): void
    {
        $finder = new Finder();
        $finder->files()->in(resource_path('views'))->name('*.blade.php');

        $missingRoutes = [];

        foreach ($finder as $file) {
            $content = $file->getContents();
            // Match route('some.name'...)
            if (preg_match_all("/route\(\s*['\"]([^'\"]+)['\"]/i", $content, $matches)) {
                foreach ($matches[1] as $routeName) {
                    if (!Route::has($routeName)) {
                        $missingRoutes[] = [
                            'file' => $file->getRelativePathname(),
                            'route' => $routeName,
                        ];
                    }
                }
            }
        }

        $this->assertEmpty($missingRoutes, 'Found missing route references: ' . json_encode($missingRoutes, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Test all registered route controller action methods exist.
     */
    public function test_all_route_controller_methods_exist(): void
    {
        $missingMethods = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (str_contains($action, '@')) {
                [$controller, $method] = explode('@', $action);
                if (class_exists($controller) && !method_exists($controller, $method)) {
                    $missingMethods[] = "{$controller}::{$method}()";
                }
            }
        }

        $this->assertEmpty($missingMethods, 'Found undefined controller methods in routes: ' . implode(', ', $missingMethods));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** FR-ARCH-008: enforced in CI. Self-contained (no framework boot). */
final class ModuleBoundaryTest extends TestCase
{
    private const ROOT = __DIR__.'/../../src';

    public function test_domain_and_kernel_import_no_framework(): void
    {
        $bad = [];
        foreach ($this->files() as $file) {
            $isPure = str_contains($file, '/Domain/') || str_contains($file, '/Shared/Kernel/');
            if (! $isPure) {
                continue;
            }
            foreach ($this->uses($file) as $use) {
                if (preg_match('/^(Illuminate|Laravel|Symfony|Predis|Aws|Alta\\\\Shared\\\\(Application|Infrastructure|Presentation)|Alta\\\\Modules\\\\\w+\\\\(Infrastructure|Presentation|Application))\\\\/', $use)) {
                    $bad[] = "{$file} imports {$use}";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_modules_import_only_other_modules_contracts(): void
    {
        $bad = [];
        foreach ($this->files() as $file) {
            if (! preg_match('#/Modules/(\w+)/#', $file, $m)) {
                continue;
            }
            foreach ($this->uses($file) as $use) {
                if (preg_match('/^Alta\\\\Modules\\\\(\w+)\\\\(\w+)/', $use, $u) && $u[1] !== $m[1] && $u[2] !== 'Contracts') {
                    $bad[] = "{$file} imports {$use}";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_shared_does_not_import_modules(): void
    {
        $bad = [];
        foreach ($this->files() as $file) {
            if (! str_contains($file, '/Shared/')) {
                continue;
            }
            foreach ($this->uses($file) as $use) {
                if (str_starts_with($use, 'Alta\\Modules\\')) {
                    $bad[] = "{$file} imports {$use}";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_elevated_connection_only_used_from_application_layer(): void
    {
        $bad = [];
        foreach ($this->files() as $file) {
            if (str_contains($file, '/Shared/') || ! str_contains($file, '/Modules/')) {
                continue;
            }
            foreach ($this->uses($file) as $use) {
                if ($use === 'Alta\\Shared\\Application\\Ports\\ElevatedConnection' && ! str_contains($file, '/Application/')) {
                    $bad[] = "{$file} uses ElevatedConnection outside Application";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_module_dependency_graph_is_acyclic(): void
    {
        $graph = [];
        foreach ($this->files() as $file) {
            if (! preg_match('#/Modules/(\w+)/#', $file, $m)) {
                continue;
            }
            $graph[$m[1]] ??= [];
            foreach ($this->uses($file) as $use) {
                if (preg_match('/^Alta\\\\Modules\\\\(\w+)\\\\Contracts/', $use, $u) && $u[1] !== $m[1]) {
                    $graph[$m[1]][$u[1]] = true;
                }
            }
        }

        $state = [];
        $visit = function (string $n, array $path) use (&$visit, &$state, $graph): void {
            if (($state[$n] ?? 0) === 2) {
                return;
            }
            $this->assertNotSame(1, $state[$n] ?? 0, 'Dependency cycle: '.implode(' -> ', [...$path, $n]));
            $state[$n] = 1;
            foreach (array_keys($graph[$n] ?? []) as $d) {
                $visit($d, [...$path, $n]);
            }
            $state[$n] = 2;
        };
        foreach (array_keys($graph) as $n) {
            $visit($n, []);
        }
        $this->addToAssertionCount(1);
    }

    /** @return iterable<string> */
    private function files(): iterable
    {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ROOT, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() === 'php') {
                yield str_replace('\\', '/', $f->getPathname());
            }
        }
    }

    /** @return list<string> */
    private function uses(string $file): array
    {
        preg_match_all('/^use\s+([^;{\s]+)/m', (string) file_get_contents($file), $m);

        return $m[1];
    }
}

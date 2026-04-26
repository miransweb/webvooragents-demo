<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array{0: string, 1: string}}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    public function delete(string $pattern, callable|array $handler): self
    {
        return $this->add('DELETE', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable|array $handler): self
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
        ];
        return $this;
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }

            $params = $this->match($route['pattern'], $request->path);
            if ($params === null) {
                continue;
            }

            if (!$this->validateSlugParams($params)) {
                Response::error('Ongeldige route-parameters', 400);
                return;
            }

            $this->invoke($route['handler'], $request, $params);
            return;
        }

        Response::notFound();
    }

    /**
     * @return array<string, string>|null
     */
    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace_callback(
            '/\{([a-z_]+)\}/',
            // params ending in "_path" mogen slashes bevatten (assets/foo.jpg);
            // alle andere blijven één segment voor strakke route-matching.
            fn(array $m): string => str_ends_with($m[1], '_path')
                ? '(?<' . $m[1] . '>[a-z0-9._/-]+)'
                : '(?<' . $m[1] . '>[^/]+)',
            $pattern
        );

        if (!preg_match('#^' . $regex . '$#', $path, $matches)) {
            return null;
        }

        return array_filter(
            $matches,
            fn($key): bool => !is_int($key),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Slug-parameters mogen alleen [a-z0-9-] bevatten.
     * Dit is de eerste verdedigingslaag tegen path-traversal.
     */
    private function validateSlugParams(array $params): bool
    {
        foreach ($params as $key => $value) {
            if (str_contains($key, 'slug') || $key === 'id') {
                if (!preg_match('/^[a-z0-9-]+$/', $value)) {
                    return false;
                }
            }
        }
        return true;
    }

    private function invoke(callable|array $handler, Request $request, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $instance = new $class();
            $instance->$method($request, $params);
            return;
        }

        $handler($request, $params);
    }
}

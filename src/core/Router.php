<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Router.php
 */

namespace App\Core;

/**
 * Lightweight Regex Router supporting dynamic path params like /services/{id} and /bookings/{code}.
 */
class Router
{
    /** @var array<int, array{method:string, regex:string, params:string[], handler:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): self
    {
        $method = strtoupper($method);
        $pattern = '/' . trim($pattern, '/');
        if ($pattern === '//') {
            $pattern = '/';
        }

        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $pattern);

        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'params'  => $params,
            'handler' => $handler,
        ];

        return $this;
    }

    public function get(string $pattern, callable $handler): self    { return $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, callable $handler): self   { return $this->add('POST', $pattern, $handler); }
    public function put(string $pattern, callable $handler): self    { return $this->add('PUT', $pattern, $handler); }
    public function patch(string $pattern, callable $handler): self  { return $this->add('PATCH', $pattern, $handler); }
    public function delete(string $pattern, callable $handler): self { return $this->add('DELETE', $pattern, $handler); }

    /**
     * Matches request against registered routes.
     * Returns ['handler' => callable, 'params' => array] or null if unmatched.
     */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $matchMethod = ($method === 'HEAD') ? 'GET' : $method;
        foreach ($this->routes as $route) {
            if ($route['method'] !== $matchMethod) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                array_shift($matches);
                $params = [];
                foreach ($route['params'] as $i => $name) {
                    $params[$name] = urldecode($matches[$i] ?? '');
                }
                return ['handler' => $route['handler'], 'params' => $params];
            }
        }
        return null;
    }

    public function dispatch(Request $req): void
    {
        $match = $this->match($req->method, $req->path);
        if ($match === null) {
            Response::error($req, sprintf('Endpoint %s %s not found', $req->method, $req->path), 404, 'ROUTE_NOT_FOUND');
        }
        ($match['handler'])($req, $match['params']);
    }
}

<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Tiny router: maps "METHOD /path/{param}" patterns to handlers.
 *
 * Parameter patterns: {date} = YYYY-MM-DD, {id} = digits, {name} = safe file name.
 */
final class Router
{
    /** @var list<array{0:string,1:string,2:callable}> */
    private array $routes = [];

    private const PATTERNS = [
        'date' => '\d{4}-\d{2}-\d{2}',
        'id' => '\d{1,10}',
        'name' => '[A-Za-z0-9][A-Za-z0-9._-]{0,120}',
        'kind' => '[a-z-]{1,20}',
    ];

    public function get(string $path, callable $handler): void
    {
        $this->routes[] = ['GET', $path, $handler];
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes[] = ['POST', $path, $handler];
    }

    /** Dispatch the request; returns false when nothing matched. */
    public function dispatch(Request $req): bool
    {
        foreach ($this->routes as [$method, $pattern, $handler]) {
            if ($method !== $req->method && !($method === 'GET' && $req->method === 'HEAD')) {
                continue;
            }
            $regex = '#^' . preg_replace_callback('/\{(\w+)\}/', static function ($m) {
                $p = self::PATTERNS[$m[1]] ?? '[^/]+';
                return '(?P<' . $m[1] . '>' . $p . ')';
            }, $pattern) . '/?$#';
            if (preg_match($regex, $req->path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler($req, $params);
                return true;
            }
        }
        return false;
    }
}

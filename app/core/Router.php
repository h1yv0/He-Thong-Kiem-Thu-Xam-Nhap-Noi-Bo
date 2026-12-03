<?php
/**
 * app/core/Router.php
 *
 * Đọc URL theo dạng controller/action/param1/param2,
 * chạy middleware và gọi action tương ứng.
 *
 * Ví dụ: /index.php?url=user/edit/5 gọi UserController::edit(5).
 */

class Router
{
    private array $middlewares = [];

    /** Đăng ký middleware áp dụng cho mọi request. */
    public function useGlobalMiddleware(callable $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    public function dispatch(string $url): void
    {
        foreach ($this->middlewares as $middleware) {
            $middleware();
        }

        $url = trim($url, '/');
        $parts = $url === '' ? ['dashboard', 'index'] : explode('/', $url);

        if (in_array(strtolower($parts[0]), ['pentestresult', 'discoveryimport'], true)) {
            $this->abort(404, 'Chức năng nhập kết quả công cụ đã được gỡ.');
        }

        $controllerName = ucfirst($parts[0] ?? 'dashboard') . 'Controller';
        $action = $parts[1] ?? 'index';
        $params = array_slice($parts, 2);

        $controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {
            $this->abort(404, 'Không tìm thấy trang (Controller không tồn tại).');
        }

        require_once $controllerFile;

        if (!class_exists($controllerName)) {
            $this->abort(404, 'Controller không hợp lệ.');
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $action)) {
            $this->abort(404, 'Không tìm thấy hành động (Action không tồn tại).');
        }

        $method = new ReflectionMethod($controller, $action);

        if (!$method->isPublic() || $method->isConstructor() || $method->isStatic()) {
            $this->abort(404, 'Action không hợp lệ.');
        }

        $mutations = [
            'store',
            'update',
            'destroy',
            'togglestatus',
            'submitforapproval',
            'approve',
            'reject',
            'dologin',
            'upload',
            'updatestatus',
            'close',
            'reopen',
            'transfer',
            'assignretest',
            'previewimport',
            'confirmimport',
            'submitscopeaddition',
            'decidescopeaddition',
            'withdrawscopeaddition',
            'updatescopeevidence',
            'updatesummary',
            'updateimpact',
        ];

        if (in_array(strtolower($action), $mutations, true)) {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                header('Allow: POST');
                $this->abort(405, 'Hành động này yêu cầu POST.');
            }

            $token = $_POST['csrf_token'] ?? '';
            Csrf::verify(is_string($token) ? $token : '');
        }

        call_user_func_array([$controller, $action], $params);
    }

    private function abort(int $code, string $message): void
    {
        http_response_code($code);
        echo "<h2>Lỗi {$code}</h2><p>{$message}</p>";
        exit;
    }
}

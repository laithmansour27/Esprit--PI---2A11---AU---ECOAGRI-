<?php
declare(strict_types=1);

abstract class Controller
{
    /** Render one template inside the Front Office or the shared private layout. */
    protected function render(string $view, array $data = [], string $area = 'front'): void
    {
        if (!in_array($area, ['front', 'private'], true)) {
            throw new InvalidArgumentException('Zone de rendu inconnue.');
        }

        $currentUser = Auth::user();
        $data += [
            'currentUser' => $currentUser,
            'isAuthenticated' => $currentUser !== null,
            'csrfToken' => Session::csrfToken(),
        ];

        extract($data, EXTR_SKIP);
        $viewsDirectory = dirname(__DIR__) . '/Views/' . $area;
        $viewFile = $viewsDirectory . '/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        $flashes = Session::pullFlash();
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();
        require $viewsDirectory . '/layout.php';
    }
}

<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if ($user === null) {
            Session::flash('error', 'Connectez-vous pour accéder à votre espace.');
            redirect('/connexion');
        }
        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['nom_role'] ?? '', $roles, true)) {
            http_response_code(403);
            exit('Accès interdit : vous ne disposez pas des droits nécessaires.');
        }
        return $user;
    }

    public static function csrf(): void
    {
        $token = $_POST['csrf'] ?? null;
        if (!Session::checkCsrf(is_string($token) ? $token : null)) {
            http_response_code(419);
            exit('Votre session a expiré. Rechargez la page puis réessayez.');
        }
    }
}

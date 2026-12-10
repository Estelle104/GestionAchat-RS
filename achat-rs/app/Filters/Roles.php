<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Roles implements FilterInterface
{
    /**
     * Correspondance des rôles (1 à 4)
     */
    private array $rolesMap = [
        1 => 'DG',
        2 => 'Finance',
        3 => 'Stock',
        4 => 'Manager',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Le filtre doit utiliser la même clé de session que AuthFilter.
        if (! $session->has('user_id')) {
            return redirect()->to(site_url('login'))->with('error', 'Veuillez vous connecter.');
        }

        // Si aucun rôle spécifique n'est exigé sur la route, on laisse passer
        if (empty($arguments)) {
            return;
        }

        $userRoleId    = (int) $session->get('role_id');
        $userRoleLabel = (string) ($session->get('user_role') ?? $this->rolesMap[$userRoleId] ?? '');

        // 2. Normaliser les arguments passés au filtre (accepte ID "1" ou libellé "DG")
        $allowed = false;
        foreach ($arguments as $arg) {
            $arg = trim((string) $arg);

            if (is_numeric($arg) && (int) $arg === $userRoleId) {
                $allowed = true;
                break;
            }

            if (strcasecmp($arg, $userRoleLabel) === 0) {
                $allowed = true;
                break;
            }
        }

        // 3. Refuser l'accès si le rôle ne correspond pas
        if (! $allowed) {
            return service('response')
                ->setStatusCode(403)
                ->setBody('Accès refusé : votre rôle ne permet pas d’ouvrir cette page.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Rien à exécuter après la réponse
    }
}

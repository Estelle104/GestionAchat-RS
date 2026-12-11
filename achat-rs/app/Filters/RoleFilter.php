<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $allowedRoles = array_map(
            static fn (string $role): string => strtolower(trim($role)),
            $arguments ?? [],
        );
        $userRole = strtolower(trim((string) session()->get('user_role')));
        $userType = strtolower(trim((string) session()->get('user_type')));

        if ($userType !== 'entreprise' || ! in_array($userRole, $allowedRoles, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody('Vous n’êtes pas autorisé à accéder à cette action.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

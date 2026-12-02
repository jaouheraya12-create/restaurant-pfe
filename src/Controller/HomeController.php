<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->isGranted('ROLE_GERANT')) {
            return $this->redirectToRoute('app_manager_dashboard');
        }
        if ($this->isGranted('ROLE_CUISINE')) {
            return $this->redirectToRoute('app_kitchen');
        }
        if ($this->isGranted('ROLE_SERVEUR')) {
            return $this->redirectToRoute('app_waiter');
        }

        return $this->redirectToRoute('app_login');
    }
}

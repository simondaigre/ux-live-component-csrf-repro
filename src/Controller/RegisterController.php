<?php

namespace App\Controller;

use App\Form\Registration;
use App\Form\RegistrationType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegisterController extends AbstractController
{
    #[Route('/', name: 'register', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        // A real app has a started session (login, flash, cart...): the CSRF strategy is only persisted then
        $request->getSession()->set('started', true);

        $form = $this->createForm(RegistrationType::class, new Registration());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return new Response('registered');
        }

        // render() turns an invalid submitted form into a 422
        return $this->render('register.html.twig', ['form' => $form, 'component' => $request->query->get('c', 'RegistrationForm')]);
    }
}

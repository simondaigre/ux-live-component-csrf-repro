<?php

namespace App\Twig\Components;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent(template: 'components/RegistrationForm.html.twig', method: 'get')]
class RegistrationFormGet extends RegistrationForm
{
}

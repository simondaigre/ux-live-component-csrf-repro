<?php

namespace App\Form;

use Symfony\Component\Validator\Constraints as Assert;

class Registration
{
    #[Assert\NotBlank]
    public ?string $name = null;

    #[Assert\NotBlank]
    public ?string $plan = null;
}

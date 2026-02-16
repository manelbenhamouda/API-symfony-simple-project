<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CommentaireDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 3)]
        public readonly string $content,
    ) {
    }
}

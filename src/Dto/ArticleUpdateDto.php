<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class ArticleUpdateDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 5, max: 255)]
        public readonly string $titre,

        #[Assert\NotBlank]
        #[Assert\Length(min: 10)]
        public readonly string $content,

        #[Assert\NotBlank]
        public readonly int $categorieId,
    ) {
    }
}

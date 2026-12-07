<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\AlergiasRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiFilter(SearchFilter::class, properties: ['alumno' => 'exact'])]
#[ORM\Entity(repositoryClass: AlergiasRepository::class)]
#[ApiResource]
class Alergias
{
    public const TIPO_ALERGIA = 'alergia';
    public const TIPO_INTOLERANCIA = 'intolerancia';
    public const TIPO_MEDICACION = 'medicacion';
    public const TIPO_OBSERVACION = 'observacion';

    public const TIPOS = [
        self::TIPO_ALERGIA,
        self::TIPO_INTOLERANCIA,
        self::TIPO_MEDICACION,
        self::TIPO_OBSERVACION,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $alergia = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'El tipo es obligatorio.')]
    #[Assert\Choice(choices: self::TIPOS, message: 'El tipo debe ser uno de: alergia, intolerancia, medicacion u observacion.')]
    private string $tipo = self::TIPO_ALERGIA;

    #[ORM\ManyToOne(inversedBy: 'alergias')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Alumnos $alumno = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAlergia(): ?string
    {
        return $this->alergia;
    }

    public function setAlergia(?string $alergia): static
    {
        $this->alergia = $alergia;
        return $this;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;
        return $this;
    }

    public function getAlumno(): ?Alumnos
    {
        return $this->alumno;
    }

    public function setAlumno(?Alumnos $alumno): static
    {
        $this->alumno = $alumno;
        return $this;
    }
}
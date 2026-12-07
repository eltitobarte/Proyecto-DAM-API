<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\RegistroDiarioRepository;
use App\State\RegistroDiarioProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiFilter(SearchFilter::class, properties: ['alumno' => 'exact'])]
#[ORM\Entity(repositoryClass: RegistroDiarioRepository::class)]
#[ApiResource(operations: [
    new GetCollection(),
    new Get(),
    new Post(processor: RegistroDiarioProcessor::class),
    new Put(processor: RegistroDiarioProcessor::class),
    new Patch(processor: RegistroDiarioProcessor::class),
    new Delete(),
])]
#[ApiFilter(SearchFilter::class, properties: ['alumno' => 'exact', 'animo' => 'exact'])]
class RegistroDiario
{
    public const ANIMO_FELIZ = 'feliz';
    public const ANIMO_CONTENTO = 'contento';
    public const ANIMO_TRISTE = 'triste';
    public const ANIMO_IRRITABLE = 'irritable';

    public const ANIMOS = [
        self::ANIMO_FELIZ,
        self::ANIMO_CONTENTO,
        self::ANIMO_TRISTE,
        self::ANIMO_IRRITABLE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $fecha = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $comida = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $siesta = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'El estado de ánimo es obligatorio.')]
    #[Assert\Choice(choices: self::ANIMOS, message: 'El estado de ánimo debe ser uno de: feliz, contento, triste o irritable.')]
    private ?string $animo = self::ANIMO_CONTENTO;

    #[ORM\ManyToOne(inversedBy: 'registrosDiarios')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Alumnos $alumno = null;

    /**
     * @var Collection<int, Incidencias>
     */
    #[ORM\OneToMany(targetEntity: Incidencias::class, mappedBy: 'registroDiario', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $incidencias;

    public function __construct()
    {
        $this->incidencias = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFecha(): ?\DateTime
    {
        return $this->fecha;
    }

    public function setFecha(\DateTime $fecha): static
    {
        $this->fecha = $fecha;
        return $this;
    }

    public function getComida(): ?string
    {
        return $this->comida;
    }

    public function setComida(?string $comida): static
    {
        $this->comida = $comida;
        return $this;
    }

    public function getSiesta(): ?string
    {
        return $this->siesta;
    }

    public function setSiesta(?string $siesta): static
    {
        $this->siesta = $siesta;
        return $this;
    }

    public function getAnimo(): ?string
    {
        return $this->animo;
    }

    public function setAnimo(?string $animo): static
    {
        $this->animo = $animo;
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

    /** @return Collection<int, Incidencias> */
    public function getIncidencias(): Collection
    {
        return $this->incidencias;
    }

    public function addIncidencia(Incidencias $incidencia): static
    {
        if (!$this->incidencias->contains($incidencia)) {
            $this->incidencias->add($incidencia);
            $incidencia->setRegistroDiario($this);
        }
        return $this;
    }

    public function removeIncidencia(Incidencias $incidencia): static
    {
        if ($this->incidencias->removeElement($incidencia)) {
            if ($incidencia->getRegistroDiario() === $this) {
                $incidencia->setRegistroDiario(null);
            }
        }
        return $this;
    }
}
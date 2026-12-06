<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\ChatRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ChatRepository::class)]
#[ApiResource]
class Chat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'El remitente del mensaje es obligatorio.')]
    private ?Usuarios $remitente = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'El destinatario del mensaje es obligatorio.')]
    private ?Usuarios $destinatario = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'El mensaje es obligatorio.', normalizer: 'trim')]
    #[Assert\Length(max: 2000, maxMessage: 'El mensaje no puede superar los {{ limit }} caracteres.')]
    private ?string $mensaje = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $fechaEnvio = null;

    #[ORM\Column]
    private bool $leida = false;

    public function __construct()
    {
        $this->fechaEnvio = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRemitente(): ?Usuarios
    {
        return $this->remitente;
    }

    public function setRemitente(?Usuarios $remitente): static
    {
        $this->remitente = $remitente;
        return $this;
    }

    public function getDestinatario(): ?Usuarios
    {
        return $this->destinatario;
    }

    public function setDestinatario(?Usuarios $destinatario): static
    {
        $this->destinatario = $destinatario;
        return $this;
    }

    public function getMensaje(): ?string
    {
        return $this->mensaje;
    }

    public function setMensaje(string $mensaje): static
    {
        $this->mensaje = $mensaje;
        return $this;
    }

    public function getFechaEnvio(): ?\DateTimeImmutable
    {
        return $this->fechaEnvio;
    }

    public function setFechaEnvio(\DateTimeImmutable $fechaEnvio): static
    {
        $this->fechaEnvio = $fechaEnvio;
        return $this;
    }

    public function isLeida(): bool
    {
        return $this->leida;
    }

    public function setLeida(bool $leida): static
    {
        $this->leida = $leida;
        return $this;
    }
}
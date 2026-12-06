<?php

namespace App\Entity;

use App\Repository\NotificacionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: NotificacionRepository::class)]
#[ORM\Table(name: 'notificacion')]
class Notificacion
{
    public const TIPO_CHAT = 'chat';
    public const TIPO_MENU = 'menu';
    public const TIPO_EVENTO = 'evento';
    public const TIPO_REGISTRO = 'registro';
    public const TIPO_SISTEMA = 'sistema';

    public const TIPOS = [
        self::TIPO_CHAT,
        self::TIPO_MENU,
        self::TIPO_EVENTO,
        self::TIPO_REGISTRO,
        self::TIPO_SISTEMA,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Usuarios::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'El destinatario de la notificación es obligatorio.')]
    private ?Usuarios $destinatario = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'El tipo de notificación es obligatorio.')]
    #[Assert\Choice(choices: self::TIPOS, message: 'El tipo de notificación no es válido.')]
    private string $tipo = self::TIPO_SISTEMA;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'El título de la notificación es obligatorio.', normalizer: 'trim')]
    #[Assert\Length(max: 255, maxMessage: 'El título no puede superar los {{ limit }} caracteres.')]
    private ?string $titulo = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'El mensaje de la notificación es obligatorio.', normalizer: 'trim')]
    #[Assert\Length(max: 2000, maxMessage: 'El mensaje no puede superar los {{ limit }} caracteres.')]
    private ?string $mensaje = null;

    #[ORM\Column]
    private bool $leida = false;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'La referencia no puede superar los {{ limit }} caracteres.')]
    private ?string $referencia = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $fechaCreacion = null;

    public function __construct()
    {
        $this->fechaCreacion = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;
        return $this;
    }

    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    public function setTitulo(string $titulo): static
    {
        $this->titulo = $titulo;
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

    public function isLeida(): bool
    {
        return $this->leida;
    }

    public function setLeida(bool $leida): static
    {
        $this->leida = $leida;
        return $this;
    }

    public function getReferencia(): ?string
    {
        return $this->referencia;
    }

    public function setReferencia(?string $referencia): static
    {
        $this->referencia = $referencia;
        return $this;
    }

    public function getFechaCreacion(): ?\DateTimeImmutable
    {
        return $this->fechaCreacion;
    }

    public function setFechaCreacion(\DateTimeImmutable $fechaCreacion): static
    {
        $this->fechaCreacion = $fechaCreacion;
        return $this;
    }
}

<?php

namespace App\Service;

use App\Entity\Notificacion;
use App\Entity\Usuarios;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Servicio encargado de generar las notificaciones internas del panel de usuario.
 */
final class NotificacionService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Crea y guarda una notificación para el usuario indicado.
     */
    public function notificar(Usuarios $destinatario, string $tipo, string $titulo, string $mensaje, ?string $referencia = null): Notificacion
    {
        $notificacion = (new Notificacion())
            ->setDestinatario($destinatario)
            ->setTipo($tipo)
            ->setTitulo($titulo)
            ->setMensaje($mensaje)
            ->setReferencia($referencia);

        $this->entityManager->persist($notificacion);
        $this->entityManager->flush();

        return $notificacion;
    }

    /**
     * Notifica un mensaje de chat nuevo al destinatario.
     */
    public function notificarMensaje(Usuarios $destinatario, string $nombreRemitente, string $mensaje, ?int $chatId = null): Notificacion
    {
        $resumen = mb_strlen($mensaje) > 120 ? mb_substr($mensaje, 0, 117) . '...' : $mensaje;

        return $this->notificar(
            $destinatario,
            Notificacion::TIPO_CHAT,
            sprintf('Nuevo mensaje de %s', $nombreRemitente),
            $resumen,
            $chatId !== null ? 'chat:' . $chatId : null
        );
    }
}

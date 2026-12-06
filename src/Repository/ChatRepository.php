<?php

namespace App\Repository;

use App\Entity\Chat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Chat>
 */
class ChatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Chat::class);
    }

    /**
     * Conversación completa entre dos usuarios (en ambos sentidos).
     *
     * @return Chat[]
     */
    public function findConversacionEntre(int $usuarioA, int $usuarioB, ?\DateTimeImmutable $desde = null, ?int $limite = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('(IDENTITY(c.remitente) = :usuarioA AND IDENTITY(c.destinatario) = :usuarioB) OR (IDENTITY(c.remitente) = :usuarioB AND IDENTITY(c.destinatario) = :usuarioA)')
            ->setParameter('usuarioA', $usuarioA)
            ->setParameter('usuarioB', $usuarioB)
            ->orderBy('c.fechaEnvio', 'ASC')
            ->addOrderBy('c.id', 'ASC');

        if ($desde !== null) {
            $qb->andWhere('c.fechaEnvio >= :desde')->setParameter('desde', $desde);
        }

        if ($limite !== null && $limite > 0) {
            // Para devolver los últimos mensajes se ordena al revés y se invierte el resultado.
            $mensajes = $qb->orderBy('c.fechaEnvio', 'DESC')
                ->addOrderBy('c.id', 'DESC')
                ->setMaxResults($limite)
                ->getQuery()
                ->getResult();

            return array_reverse($mensajes);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Último mensaje intercambiado entre dos usuarios.
     */
    public function findUltimoMensajeEntre(int $usuarioA, int $usuarioB): ?Chat
    {
        return $this->createQueryBuilder('c')
            ->andWhere('(IDENTITY(c.remitente) = :usuarioA AND IDENTITY(c.destinatario) = :usuarioB) OR (IDENTITY(c.remitente) = :usuarioB AND IDENTITY(c.destinatario) = :usuarioA)')
            ->setParameter('usuarioA', $usuarioA)
            ->setParameter('usuarioB', $usuarioB)
            ->orderBy('c.fechaEnvio', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Identificadores de los usuarios con los que el usuario ha intercambiado mensajes.
     *
     * @return int[]
     */
    public function findInterlocutorIds(int $usuarioId): array
    {
        $enviados = $this->createQueryBuilder('c')
            ->select('IDENTITY(c.destinatario) AS interlocutor')
            ->distinct()
            ->andWhere('IDENTITY(c.remitente) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->getQuery()
            ->getArrayResult();

        $recibidos = $this->createQueryBuilder('c')
            ->select('IDENTITY(c.remitente) AS interlocutor')
            ->distinct()
            ->andWhere('IDENTITY(c.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->getQuery()
            ->getArrayResult();

        $interlocutores = [];

        foreach ([$enviados, $recibidos] as $filas) {
            foreach ($filas as $fila) {
                /** @var array{interlocutor: int|string|null} $fila */
                if ($fila['interlocutor'] !== null) {
                    $interlocutores[(int) $fila['interlocutor']] = (int) $fila['interlocutor'];
                }
            }
        }

        return array_values($interlocutores);
    }

    /**
     * Mensajes que un usuario ha recibido de otro y todavía no ha leído.
     *
     * @return Chat[]
     */
    public function findNoLeidosEntre(int $destinatarioId, int $remitenteId): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('IDENTITY(c.remitente) = :remitenteId')
            ->andWhere('IDENTITY(c.destinatario) = :destinatarioId')
            ->andWhere('c.leida = :leida')
            ->setParameter('remitenteId', $remitenteId)
            ->setParameter('destinatarioId', $destinatarioId)
            ->setParameter('leida', false)
            ->orderBy('c.fechaEnvio', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Número de mensajes pendientes de leer de un remitente concreto.
     */
    public function countNoLeidosEntre(int $destinatarioId, int $remitenteId): int
    {
        return \count($this->findNoLeidosEntre($destinatarioId, $remitenteId));
    }

    /**
     * Marca como leídos todos los mensajes recibidos de un remitente.
     *
     * @return int número de mensajes actualizados
     */
    public function marcarComoLeidos(int $destinatarioId, int $remitenteId): int
    {
        $pendientes = $this->findNoLeidosEntre($destinatarioId, $remitenteId);

        foreach ($pendientes as $mensaje) {
            $mensaje->setLeida(true);
        }

        return \count($pendientes);
    }
}


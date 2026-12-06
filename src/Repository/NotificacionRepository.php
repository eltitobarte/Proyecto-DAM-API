<?php

namespace App\Repository;

use App\Entity\Notificacion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notificacion>
 */
class NotificacionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notificacion::class);
    }

    /**
     * Devuelve el panel de notificaciones de un usuario con filtros opcionales.
     *
     * @return Notificacion[]
     */
    public function findPanelByUsuario(int $usuarioId, ?bool $leida = null, ?string $tipo = null, int $limite = 20, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('IDENTITY(n.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->orderBy('n.fechaCreacion', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults($limite)
            ->setFirstResult($offset);

        $this->aplicarFiltros($qb, $leida, $tipo);

        return $qb->getQuery()->getResult();
    }

    /**
     * Cuenta las notificaciones del panel aplicando los mismos filtros que la listada.
     */
    public function countPanelByUsuario(int $usuarioId, ?bool $leida = null, ?string $tipo = null): int
    {
        $qb = $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('IDENTITY(n.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId);

        $this->aplicarFiltros($qb, $leida, $tipo);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Número de notificaciones pendientes de leer (contador de la campana del panel).
     */
    public function countNoLeidas(int $usuarioId): int
    {
        return $this->countPanelByUsuario($usuarioId, false);
    }

    /**
     * Devuelve las notificaciones sin leer de un usuario, opcionalmente de un tipo concreto.
     *
     * @return Notificacion[]
     */
    public function findNoLeidas(int $usuarioId, ?string $tipo = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('IDENTITY(n.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->andWhere('n.leida = :leida')
            ->setParameter('leida', false)
            ->orderBy('n.fechaCreacion', 'DESC');

        if ($tipo !== null && $tipo !== '') {
            $qb->andWhere('n.tipo = :tipo')->setParameter('tipo', $tipo);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Cuenta las notificaciones agrupadas por tipo.
     *
     * @return array<string, int>
     */
    public function contarPorTipo(int $usuarioId): array
    {
        $filas = $this->createQueryBuilder('n')
            ->select('n.tipo AS tipo', 'COUNT(n.id) AS total')
            ->andWhere('IDENTITY(n.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->groupBy('n.tipo')
            ->getQuery()
            ->getArrayResult();

        $resultado = [];

        foreach ($filas as $fila) {
            /** @var array{tipo: string, total: int|string} $fila */
            $resultado[(string) $fila['tipo']] = (int) $fila['total'];
        }

        return $resultado;
    }

    /**
     * Cuenta las notificaciones de un usuario sin leer agrupadas por tipo.
     *
     * @return array<string, int>
     */
    public function contarNoLeidasPorTipo(int $usuarioId): array
    {
        $filas = $this->createQueryBuilder('n')
            ->select('n.tipo AS tipo', 'COUNT(n.id) AS total')
            ->andWhere('IDENTITY(n.destinatario) = :usuarioId')
            ->setParameter('usuarioId', $usuarioId)
            ->andWhere('n.leida = :leida')
            ->setParameter('leida', false)
            ->groupBy('n.tipo')
            ->getQuery()
            ->getArrayResult();

        $resultado = [];

        foreach ($filas as $fila) {
            /** @var array{tipo: string, total: int|string} $fila */
            $resultado[(string) $fila['tipo']] = (int) $fila['total'];
        }

        return $resultado;
    }

    /**
     * Marca como leídas todas las notificaciones pendientes de un usuario.
     *
     * @return int número de notificaciones actualizadas
     */
    public function marcarComoLeidas(int $usuarioId, ?string $tipo = null): int
    {
        $pendientes = $this->findNoLeidas($usuarioId, $tipo);

        foreach ($pendientes as $notificacion) {
            $notificacion->setLeida(true);
        }

        return \count($pendientes);
    }

    private function aplicarFiltros(QueryBuilder $qb, ?bool $leida, ?string $tipo): void
    {
        if ($leida !== null) {
            $qb->andWhere('n.leida = :leida')->setParameter('leida', $leida);
        }

        if ($tipo !== null && $tipo !== '') {
            $qb->andWhere('n.tipo = :tipo')->setParameter('tipo', $tipo);
        }
    }
}

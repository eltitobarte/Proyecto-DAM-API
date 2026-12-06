<?php

namespace App\Repository;

use App\Entity\Alergenos;
use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    /**
     * Lista los menús con sus alérgenos aplicando filtros opcionales.
     *
     * @return Menu[]
     */
    public function findFiltrado(?string $alergeno = null, ?string $buscar = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.alergenos', 'al')
            ->addSelect('al')
            ->orderBy('m.id', 'ASC');

        if ($alergeno !== null && trim($alergeno) !== '') {
            $qb->andWhere('LOWER(al.alergeno) = :alergeno')
                ->setParameter('alergeno', mb_strtolower(trim($alergeno)));
        }

        if ($buscar !== null && trim($buscar) !== '') {
            $qb->andWhere('LOWER(m.menu) LIKE :buscar')
                ->setParameter('buscar', '%' . mb_strtolower(trim($buscar)) . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Catálogo de nombres de alérgenos distintos y en cuántos menús aparece cada uno.
     *
     * @return array<int, array{alergeno: string, total: int}>
     */
    public function findNombresAlergenos(?string $buscar = null): array
    {
        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('al.alergeno AS alergeno', 'COUNT(al.id) AS total')
            ->from(Alergenos::class, 'al')
            ->groupBy('al.alergeno')
            ->orderBy('al.alergeno', 'ASC');

        if ($buscar !== null && trim($buscar) !== '') {
            $qb->andWhere('LOWER(al.alergeno) LIKE :buscar')
                ->setParameter('buscar', '%' . mb_strtolower(trim($buscar)) . '%');
        }

        $filas = $qb->getQuery()->getArrayResult();
        $catalogo = [];

        foreach ($filas as $fila) {
            /** @var array{alergeno: string, total: int|string} $fila */
            $catalogo[] = [
                'alergeno' => (string) $fila['alergeno'],
                'total' => (int) $fila['total'],
            ];
        }

        return $catalogo;
    }
}


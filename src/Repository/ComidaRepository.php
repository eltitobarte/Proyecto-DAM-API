<?php

namespace App\Repository;

use App\Entity\Alumnos;
use App\Entity\Aula;
use App\Entity\Comida;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comida>
 */
class ComidaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comida::class);
    }

    /**
     * Comidas registradas en un rango de fechas con su menú, alérgenos y alumno precargados.
     *
     * @return Comida[]
     */
    public function findEnRango(\DateTimeImmutable $desde, \DateTimeImmutable $hasta, ?Alumnos $alumno = null, ?Aula $aula = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.menu', 'm')
            ->addSelect('m')
            ->leftJoin('m.alergenos', 'al')
            ->addSelect('al')
            ->leftJoin('c.alumno', 'a')
            ->addSelect('a')
            ->andWhere('c.fecha BETWEEN :desde AND :hasta')
            ->setParameter('desde', $desde->format('Y-m-d'))
            ->setParameter('hasta', $hasta->format('Y-m-d'))
            ->orderBy('c.fecha', 'ASC')
            ->addOrderBy('m.id', 'ASC');

        if ($alumno !== null) {
            $qb->andWhere('c.alumno = :alumno')->setParameter('alumno', $alumno);
        }

        if ($aula !== null) {
            $qb->andWhere('IDENTITY(a.aulaCodigo) = :aulaId')->setParameter('aulaId', $aula->getId());
        }

        return $qb->getQuery()->getResult();
    }
}

